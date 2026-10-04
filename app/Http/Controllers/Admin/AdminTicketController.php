<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\MlPrediction;
use App\Models\Ticket;
use App\Services\NotificationService;
use App\Services\SlaService;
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

    public function index(Request $request)
    {
        $query = Ticket::with('mlPrediction')
                       ->latest();

        // Filter by status if provided
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by priority if provided
        if ($request->filled('priority')) {
            $query->whereHas('mlPrediction', function($q) use ($request) {
                $q->where('predicted_priority', $request->priority)
                  ->orWhere('admin_priority', $request->priority);
            });
        }

        $tickets = $query->paginate(20)
                         ->withQueryString();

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
            'openCount'
        ));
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
