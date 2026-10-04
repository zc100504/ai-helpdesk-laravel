<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\MlPrediction;
use App\Models\Ticket;
use App\Services\NotificationService;
use App\Services\SlaService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AdminTicketController extends Controller
{
    // Labelled-ticket counts (approved + overridden) that trigger an
    // automatic retrain on the Python service, each at most once.
    private const AUTO_RETRAIN_THRESHOLDS = [50, 100, 200, 500, 1000];
    private const AUTO_RETRAIN_CACHE_KEY  = 'ml.auto_retrain_threshold';

    // Filter dropdown values (keys are what the query string carries)
    public const STATUSES    = ['open', 'in_progress', 'Ditangguhkan', 'resolved', 'closed'];
    public const PRIORITIES  = ['darurat', 'tinggi', 'sedang', 'rendah'];
    public const SLA_FILTERS = ['overdue', 'at_risk', 'on_track'];

    // Admins enter / read SLA deadlines in Bali time (WITA)
    public const LOCAL_TZ = 'Asia/Makassar';

    public function index(Request $request)
    {
        $filters = $this->filtersFrom($request);

        $tickets = $this->filteredQuery($filters)
                        ->paginate(20)
                        ->withQueryString();

        // Effective categories (admin override, else ML) for the dropdown
        $categories = MlPrediction::selectRaw('DISTINCT COALESCE(admin_category, predicted_category) AS cat')
            ->pluck('cat')
            ->filter()
            ->sort()
            ->values();

        // ── Analytics ──────────────────────────

        // Status counts
        $statusCounts = [
            'all'         => Ticket::count(),
            'open'        => Ticket::where('status', 'open')->count(),
            'in_progress' => Ticket::where('status', 'in_progress')->count(),
            'resolved'    => Ticket::where('status', 'resolved')->count(),
            'on_hold'     => Ticket::where('status', 'Ditangguhkan')->count(),
        ];

        // ML agreement rate — how often admin approves without overriding
        $totalDecided = MlPrediction::whereIn('status', ['approved', 'overridden'])->count();
        $totalApproved = MlPrediction::where('status', 'approved')->count();
        $mlAgreementRate = $totalDecided > 0
            ? round(($totalApproved / $totalDecided) * 100)
            : null;

        // Average resolution time in days
        $avgResolutionDays = Ticket::whereNotNull('resolved_at')
            ->whereNotNull('created_at')
            ->selectRaw('AVG(EXTRACT(EPOCH FROM (resolved_at - created_at)) / 86400) as avg_days')
            ->value('avg_days');
        $avgResolutionDays = $avgResolutionDays ? round($avgResolutionDays, 1) : null;

        // Priority distribution
        $priorityDist = MlPrediction::selectRaw(
                'COALESCE(admin_priority, predicted_priority) as priority, COUNT(*) as count'
            )
            ->whereNotNull('predicted_priority')
            ->groupBy('priority')
            ->pluck('count', 'priority')
            ->toArray();

        // Most common category
        $topCategory = MlPrediction::selectRaw(
                'COALESCE(admin_category, predicted_category) as category, COUNT(*) as count'
            )
            ->whereNotNull('predicted_category')
            ->groupBy('category')
            ->orderByDesc('count')
            ->first();

        // Tickets this month
        $thisMonthCount = Ticket::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        // SLA compliance + currently overdue / at risk
        $slaMetrics = SlaService::getMetrics();

        // Villager satisfaction ratings
        $ratingData = Ticket::whereNotNull('rating')
            ->selectRaw('
                COUNT(*) AS total_rated,
                ROUND(AVG(rating)::numeric, 1) AS avg_rating,
                COUNT(*) FILTER (WHERE rating >= 4) AS satisfied,
                COUNT(*) FILTER (WHERE rating <= 2) AS unsatisfied
            ')
            ->first();

        // Pending review count (for sidebar badge)
        $openCount = $statusCounts['open'];

        return view('admin.tickets.index', compact(
            'tickets',
            'statusCounts',
            'mlAgreementRate',
            'avgResolutionDays',
            'priorityDist',
            'topCategory',
            'thisMonthCount',
            'slaMetrics',
            'ratingData',
            'openCount',
            'filters',
            'categories'
        ));
    }

    /**
     * Download the tickets matching the dashboard's current filters as CSV.
     * Streams in chunks of 200 via lazy() (unlike cursor() it still
     * eager-loads mlPrediction), so a large export isn't held in memory.
     */
    public function export(Request $request)
    {
        $filters = $this->filtersFrom($request);
        $query   = $this->filteredQuery($filters);

        AuditLog::log('tickets.exported', null, [], array_filter($filters));

        $filename = 'tickets_' . now()->format('Y-m-d_His') . '.csv';
        $date = fn ($value) => $value ? $value->format('Y-m-d H:i') : '';

        return response()->streamDownload(function () use ($query, $date) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM so Excel shows Indonesian characters correctly
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'ID', 'Subject', 'Description',
                'Villager Name', 'Phone', 'Email',
                'Status', 'Priority', 'Category', 'PIC Department',
                'ML Status', 'Source',
                'SLA Deadline', 'SLA Status', 'SLA Breached',
                'Rating', 'Created At', 'Resolved At',
            ]);

            foreach ($query->lazy(200) as $ticket) {
                $pred = $ticket->mlPrediction;

                fputcsv($handle, array_map([$this, 'csvSafe'], [
                    $ticket->id,
                    $ticket->subject,
                    $ticket->description,
                    $ticket->user_name,
                    $ticket->user_phone,
                    $ticket->user_email,
                    $ticket->status,
                    SlaService::priorityOf($ticket) ?? '',
                    $pred?->admin_category ?? $pred?->predicted_category ?? '',
                    $pred?->admin_pic ?? $pred?->predicted_pic ?? '',
                    $pred?->status ?? '',
                    $ticket->source ?? 'online',
                    $date($ticket->sla_deadline),
                    SlaService::getStatus($ticket),
                    $ticket->sla_breached ? 'yes' : 'no',
                    $ticket->rating ?? '',
                    $date($ticket->created_at),
                    $date($ticket->resolved_at),
                ]));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type'  => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    /** Normalised dashboard filters; unknown dropdown values are dropped. */
    private function filtersFrom(Request $request): array
    {
        $date = fn (string $key) =>
            preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query($key)) ? $request->query($key) : '';
        $oneOf = fn (string $key, array $allowed) =>
            in_array($request->query($key), $allowed, true) ? $request->query($key) : '';

        return [
            'search'    => trim(mb_substr((string) $request->query('search', ''), 0, 100)),
            'status'    => $oneOf('status', self::STATUSES),
            'priority'  => $oneOf('priority', self::PRIORITIES),
            'category'  => trim(mb_substr((string) $request->query('category', ''), 0, 100)),
            'sla'       => $oneOf('sla', self::SLA_FILTERS),
            'date_from' => $date('date_from'),
            'date_to'   => $date('date_to'),
        ];
    }

    /**
     * Ticket query for the given filters — shared by index() and export()
     * so the CSV always matches what the admin sees. Priority/category use
     * the effective value (admin override, else ML prediction) and the SLA
     * filter uses the Ticket SLA scopes, so it all stays in SQL.
     */
    private function filteredQuery(array $f)
    {
        $effective = fn (string $field, string $value) => fn ($q) =>
            $q->whereRaw("COALESCE(admin_{$field}, predicted_{$field}) = ?", [$value]);

        return Ticket::with('mlPrediction')
            ->when($f['search'] !== '', function ($q) use ($f) {
                $like = '%' . addcslashes($f['search'], '%_\\') . '%';
                $id   = ltrim($f['search'], '#');
                $q->where(fn ($q2) => $q2
                    ->where('subject', 'ilike', $like)
                    ->orWhere('description', 'ilike', $like)
                    ->orWhere('user_name', 'ilike', $like)
                    ->orWhere('user_phone', 'ilike', $like)
                    ->orWhere('user_email', 'ilike', $like)
                    ->when(ctype_digit($id) && strlen($id) <= 9, fn ($q3) => $q3->orWhere('id', (int) $id)));
            })
            ->when($f['status'], fn ($q) => $q->where('status', $f['status']))
            ->when($f['priority'], fn ($q) => $q->whereHas('mlPrediction', $effective('priority', $f['priority'])))
            ->when($f['category'], fn ($q) => $q->whereHas('mlPrediction', $effective('category', $f['category'])))
            ->when($f['sla'] === 'overdue', fn ($q) => $q->slaOverdue())
            ->when($f['sla'] === 'at_risk', fn ($q) => $q->slaAtRisk())
            ->when($f['sla'] === 'on_track', fn ($q) => $q
                ->whereNotIn('status', SlaService::CLOSED_STATUSES)
                ->where('sla_deadline', '>=', now())
                ->whereRaw(
                    'now() < created_at + (sla_deadline - created_at) * ?',
                    [1 - SlaService::AT_RISK_FRACTION]
                ))
            ->when($f['date_from'], fn ($q) => $q->whereDate('created_at', '>=', $f['date_from']))
            ->when($f['date_to'], fn ($q) => $q->whereDate('created_at', '<=', $f['date_to']))
            ->latest();
    }

    /**
     * Neutralise CSV/formula injection: a cell starting with = + - @ (or
     * tab/CR) would run as a formula in Excel, and villagers control the
     * subject/description/name text.
     */
    private function csvSafe($value)
    {
        if (is_string($value) && $value !== '' && str_contains("=+-@\t\r", $value[0])) {
            return "'" . $value;
        }
        return $value;
    }

    public function show(Ticket $ticket)
    {
        $ticket->load([
            'conversation.messages',
            'mlPrediction'
        ]);

        $openCount = Ticket::where('status', 'open')->count();

        return view('admin.tickets.show',
                    compact('ticket', 'openCount'));
    }

    public function approve(Ticket $ticket)
    {
        $prediction = $ticket->mlPrediction;
        if (!$prediction) {
            return back()->with('error',
                'No ML prediction found.');
        }

        $oldTicketStatus = $ticket->status;
        $oldPredictionStatus = $prediction->status;

        $prediction->update(['status' => 'approved']);

        // Determine escalation from priority
        $escalation = $ticket->getEscalationLevel();

        $ticket->update([
            'status'       => 'in_progress',
            'escalated_to' => $escalation,
            // Same priority, so normally unchanged — also re-arms a ticket
            // whose deadline is missing or was set from an earlier override.
            'sla_deadline' => SlaService::deadlineFor($ticket),
        ]);

        \App\Models\AuditLog::log(
            'ticket.approved',
            $ticket,
            ['status' => $oldTicketStatus, 'ml_status' => $oldPredictionStatus],
            ['status' => 'in_progress', 'ml_status' => 'approved', 'escalated_to' => $escalation]
        );

        // PIC dept, escalation recipient (Kepala Desa / Sekretaris Desa), villager
        NotificationService::onTicketApproved($ticket);

        $this->checkAutoRetrain();

        return back()->with('success',
            'Recommendation approved.' .
            ($escalation === 'kepala_desa'
                ? ' ⚠️ Escalated to Kepala Desa.'
                : '') .
            ($escalation === 'sekretaris_desa'
                ? ' Notified Sekretaris Desa.'
                : '')
        );
    }

    public function override(Request $request,
                             Ticket $ticket)
    {
        $validated = $request->validate([
            'admin_category' => 'required|string',
            'admin_priority' => 'required|in:darurat,tinggi,sedang,rendah',
            'admin_pic'      => 'required|string',
        ]);

        $oldPrediction = [
            'predicted_category' => $ticket->mlPrediction->predicted_category,
            'predicted_priority' => $ticket->mlPrediction->predicted_priority,
        ];

        $ticket->mlPrediction->update(array_merge(
            $validated,
            ['status' => 'overridden']
        ));

        // Determine escalation and SLA deadline from the (now-overridden) priority
        $escalation = $ticket->getEscalationLevel();

        $ticket->update([
            'status'       => 'in_progress',
            'escalated_to' => $escalation,
            'sla_deadline' => SlaService::deadlineFor($ticket),
        ]);

        \App\Models\AuditLog::log(
            'ticket.overridden',
            $ticket,
            $oldPrediction,
            $validated
        );

        // Same recipients as approve, using the overridden PIC/priority
        NotificationService::onTicketApproved($ticket);

        $this->checkAutoRetrain();

        return back()->with('success',
            'Recommendation overridden successfully.' .
            ($escalation === 'kepala_desa'
                ? ' ⚠️ Escalated to Kepala Desa.'
                : '') .
            ($escalation === 'sekretaris_desa'
                ? ' Notified Sekretaris Desa.'
                : '')
        );
    }

    /**
     * Manually move a ticket's SLA deadline (e.g. public holiday), with a
     * required reason for the audit log. The form sends local Bali time
     * (WITA); the app stores UTC. Closed tickets are locked so their
     * sla_breached outcome can't be rewritten after the fact. Note that a
     * later approve/override recalculates the deadline from priority.
     */
    public function updateSla(Request $request, Ticket $ticket)
    {
        if (in_array($ticket->status, SlaService::CLOSED_STATUSES, true)) {
            return back()->with('error', 'SLA deadline cannot be changed on a resolved or closed ticket.');
        }

        $validated = $request->validate([
            'sla_deadline' => 'required|date_format:Y-m-d\TH:i',
            'sla_reason'   => 'required|string|max:255',
        ]);

        $newDeadline = Carbon::createFromFormat('Y-m-d\TH:i', $validated['sla_deadline'], self::LOCAL_TZ)
            ->utc();

        if ($newDeadline->lte(now())) {
            return back()->withInput()
                ->withErrors(['sla_deadline' => 'The new deadline must be in the future.']);
        }
        if ($newDeadline->gt($ticket->created_at->copy()->addYear())) {
            return back()->withInput()
                ->withErrors(['sla_deadline' => 'The deadline cannot be more than a year after the ticket was submitted.']);
        }

        $oldDeadline = $ticket->sla_deadline;
        if ($oldDeadline && $oldDeadline->equalTo($newDeadline)) {
            return back()->with('success', 'SLA deadline unchanged.');
        }

        $ticket->update(['sla_deadline' => $newDeadline]);

        AuditLog::log(
            'ticket.sla_updated',
            $ticket,
            ['sla_deadline' => $oldDeadline?->toIso8601String()],
            [
                'sla_deadline' => $newDeadline->toIso8601String(),
                'reason'       => strip_tags($validated['sla_reason']),
            ]
        );

        return back()->with('success',
            'SLA deadline updated to ' .
            $newDeadline->copy()->setTimezone(self::LOCAL_TZ)->format('d M Y, H:i') . ' WITA.');
    }

    public function syncDrive()
    {
        try {
            $ragUrl = env('RAG_SERVICE_URL',
                          'http://127.0.0.1:8001');

            // POST triggers async sync,
            // returns immediately with job_id
            $response = Http::timeout(15)
                ->post($ragUrl . '/sync-drive');

            if ($response->successful()) {
                $result = $response->json();
                $jobId = $result['job_id'] ?? 'unknown';

                \App\Models\AuditLog::log(
                    'knowledge.synced',
                    null,
                    [],
                    ['job_id' => $jobId]
                );

                return back()->with('success',
                    'Knowledge base sync started. ' .
                    'Job ID: ' . $jobId . '. ' .
                    'Check status in a few minutes.'
                );
            }
            return back()->with('error',
                'Failed to start sync: ' .
                $response->body()
            );
        } catch (\Exception $e) {
            return back()->with('error',
                'Sync error: ' . $e->getMessage());
        }
    }

    /**
     * Start a background retrain when the labelled-ticket count crosses
     * a threshold. Uses "highest threshold reached" rather than an exact
     * count match, so re-deciding an already-labelled ticket can't fire
     * the same threshold twice and concurrent approvals can't skip one.
     * The threshold is only marked done once Python actually starts a
     * job, so if the service is down or busy the next decision retries.
     * Never throws — an approval must not fail because ML is offline.
     */
    private function checkAutoRetrain(): void
    {
        $total = MlPrediction::whereIn('status', ['approved', 'overridden'])->count();

        $reached = collect(self::AUTO_RETRAIN_THRESHOLDS)
            ->filter(fn ($threshold) => $threshold <= $total)
            ->max();
        if (!$reached || $reached <= Cache::get(self::AUTO_RETRAIN_CACHE_KEY, 0)) {
            return;
        }

        $lock = Cache::lock('ml.auto_retrain', 15);
        if (!$lock->get()) {
            return; // another request is triggering it right now
        }

        try {
            if ($reached <= Cache::get(self::AUTO_RETRAIN_CACHE_KEY, 0)) {
                return;
            }

            $ragUrl = rtrim(env('RAG_SERVICE_URL', 'http://127.0.0.1:8001'), '/');
            $response = Http::connectTimeout(2)->timeout(5)
                ->post($ragUrl . '/retrain');
            $status = $response->json('status');

            if ($status !== 'started') {
                Log::warning('Auto-retrain not started', [
                    'threshold' => $reached,
                    'status'    => $status,
                    'error'     => $response->json('error'),
                ]);
                return;
            }

            Cache::forever(self::AUTO_RETRAIN_CACHE_KEY, $reached);
            NotificationService::onRetrainTriggered($total, 'auto');
            AuditLog::log('ml.retrain_auto', null, [], [
                'threshold'     => $reached,
                'total_tickets' => $total,
                'job_id'        => $response->json('job_id'),
            ]);
            Log::info('Auto-retrain triggered', [
                'threshold'     => $reached,
                'total_tickets' => $total,
                'job_id'        => $response->json('job_id'),
            ]);
        } catch (\Exception $e) {
            Log::warning('Auto-retrain failed: ' . $e->getMessage());
        } finally {
            $lock->release();
        }
    }
}
