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

        // ── Queue KPIs ──────────────────────────
        // Only what the admin acts on today; the full analysis lives on
        // the Dasbor page (AdminDashboardController / DashboardService)

        // Status counts (tabs + cards)
        $statusCounts = [
            'all'         => Ticket::count(),
            'open'        => Ticket::where('status', 'open')->count(),
            'in_progress' => Ticket::where('status', 'in_progress')->count(),
            'resolved'    => Ticket::where('status', 'resolved')->count(),
            'on_hold'     => Ticket::where('status', 'Ditangguhkan')->count(),
        ];

        // Tickets this month vs last month (calendar months, WITA)
        $monthStart     = now(self::LOCAL_TZ)->startOfMonth();
        $thisMonthCount = Ticket::where('created_at', '>=', $monthStart->copy()->utc())->count();
        $lastMonthCount = Ticket::whereBetween('created_at', [
            $monthStart->copy()->subMonth()->utc(), $monthStart->copy()->utc()->subSecond(),
        ])->count();

        // Currently overdue / at risk
        $slaMetrics = SlaService::getMetrics();

        // Pending review count (for sidebar badge)
        $openCount = $statusCounts['open'];

        return view('admin.tickets.index', compact(
            'tickets',
            'statusCounts',
            'thisMonthCount',
            'lastMonthCount',
            'slaMetrics',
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

        $filename = 'laporan_' . now()->format('Y-m-d_His') . '.csv';
        // Bali time (WITA), like the SLA form — the database stores UTC
        $date = fn ($value) => $value ? $value->copy()->setTimezone(self::LOCAL_TZ)->format('Y-m-d H:i') : '';

        // DEF-3: the same Indonesian words the admin pages show
        // (partials/staff-badge, the queue's SLA filter labels), not raw keys
        $label = fn (array $map, $value) => $map[$value] ?? ($value ?? '');
        $statusLabels = ['open' => 'Belum ditangani', 'in_progress' => 'Sedang ditangani',
            'Ditangguhkan' => 'Ditangguhkan', 'resolved' => 'Selesai', 'closed' => 'Ditutup'];
        $priorityLabels = ['darurat' => 'Darurat', 'tinggi' => 'Tinggi', 'sedang' => 'Sedang', 'rendah' => 'Rendah'];
        $mlLabels = ['pending' => 'Menunggu tinjauan', 'approved' => 'Disetujui', 'overridden' => 'Diubah admin'];
        $sourceLabels = ['online' => 'Online', 'walkin' => 'Datang langsung'];
        $slaLabels = ['on_track' => 'Masih dalam waktu', 'at_risk' => 'Hampir terlambat',
            'overdue' => 'Terlambat', 'resolved' => 'Selesai', 'none' => '-'];

        return response()->streamDownload(function () use ($query, $date, $label, $statusLabels, $priorityLabels, $mlLabels, $sourceLabels, $slaLabels) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM so Excel shows Indonesian characters correctly
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'ID', 'Judul', 'Detail',
                'Nama Warga', 'No. HP', 'Email',
                'Status', 'Prioritas', 'Kategori', 'Bagian (PIC)',
                'Saran AI', 'Sumber',
                'Batas Waktu (WITA)', 'Status Batas Waktu', 'Melewati Batas Waktu',
                'Rating', 'Dibuat (WITA)', 'Diselesaikan (WITA)',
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
                    $label($statusLabels, $ticket->status),
                    $label($priorityLabels, SlaService::priorityOf($ticket)),
                    $pred?->admin_category ?? $pred?->predicted_category ?? '',
                    $pred?->admin_pic ?? $pred?->predicted_pic ?? '',
                    $label($mlLabels, $pred?->status),
                    $label($sourceLabels, $ticket->source ?? 'online'),
                    $date($ticket->sla_deadline),
                    $label($slaLabels, SlaService::getStatus($ticket)),
                    $ticket->sla_breached ? 'Ya' : 'Tidak',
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

    /**
     * O7: the admin decides once, while the report is still waiting ("open").
     * The page hides the buttons afterwards, but a stale second tab or a
     * resubmitted form would otherwise re-approve it (duplicate notifications
     * and audit entries) or even pull a resolved report back to in_progress.
     */
    private function alreadyDecided(Ticket $ticket)
    {
        if ($ticket->status === 'open') {
            return null;
        }

        return back()->with('error',
            'Laporan ini sudah diputuskan sebelumnya, jadi keputusan ini tidak disimpan. ' .
            'Muat ulang halaman untuk melihat status terbarunya.');
    }

    public function approve(Ticket $ticket)
    {
        if ($refused = $this->alreadyDecided($ticket)) {
            return $refused;
        }

        $prediction = $ticket->mlPrediction;
        if (!$prediction) {
            return back()->with('error',
                'Saran AI untuk laporan ini tidak ditemukan.');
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
            'Saran AI disetujui.' .
            ($escalation === 'kepala_desa'
                ? ' ⚠️ Diteruskan ke Kepala Desa.'
                : '') .
            ($escalation === 'sekretaris_desa'
                ? ' Sekretaris Desa sudah diberi tahu.'
                : '')
        );
    }

    public function override(Request $request,
                             Ticket $ticket)
    {
        if ($refused = $this->alreadyDecided($ticket)) {
            return $refused;
        }

        $validated = $request->validate([
            'admin_category' => 'required|string',
            'admin_priority' => 'required|in:darurat,tinggi,sedang,rendah',
            'admin_pic'      => 'required|string',
        ]);

        // A ticket with no prediction row (e.g. older data) gets one here, so
        // the admin can still route it by hand instead of hitting an error
        $prediction = $ticket->mlPrediction
            ?? $ticket->mlPrediction()->create(['status' => 'pending']);

        $oldPrediction = [
            'predicted_category' => $prediction->predicted_category,
            'predicted_priority' => $prediction->predicted_priority,
        ];

        $prediction->update(array_merge(
            $validated,
            ['status' => 'overridden']
        ));
        $ticket->setRelation('mlPrediction', $prediction);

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
            'Perubahan saran AI disimpan.' .
            ($escalation === 'kepala_desa'
                ? ' ⚠️ Diteruskan ke Kepala Desa.'
                : '') .
            ($escalation === 'sekretaris_desa'
                ? ' Sekretaris Desa sudah diberi tahu.'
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
            return back()->with('error', 'Batas waktu tidak bisa diubah setelah laporan selesai atau ditutup.');
        }

        $validated = $request->validate([
            'sla_deadline' => 'required|date_format:Y-m-d\TH:i',
            'sla_reason'   => 'required|string|max:255',
        ]);

        $newDeadline = Carbon::createFromFormat('Y-m-d\TH:i', $validated['sla_deadline'], self::LOCAL_TZ)
            ->utc();

        if ($newDeadline->lte(now())) {
            return back()->withInput()
                ->withErrors(['sla_deadline' => 'Batas waktu baru harus di masa mendatang.']);
        }
        if ($newDeadline->gt($ticket->created_at->copy()->addYear())) {
            return back()->withInput()
                ->withErrors(['sla_deadline' => 'Batas waktu tidak boleh lebih dari satu tahun setelah laporan dikirim.']);
        }

        $oldDeadline = $ticket->sla_deadline;
        if ($oldDeadline && $oldDeadline->equalTo($newDeadline)) {
            return back()->with('success', 'Batas waktu tidak berubah.');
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
            'Batas waktu diubah menjadi ' .
            $newDeadline->copy()->setTimezone(self::LOCAL_TZ)->locale('id')->translatedFormat('d M Y, H:i') . ' WITA.');
    }

    /**
     * Result of a "Perbarui Referensi Sari" run, in words an admin
     * understands: {done: bool, ok: bool, message: string}. The page polls
     * it until done (UAT G09: the result used to be invisible).
     */
    public function syncDriveStatus(Request $request)
    {
        $jobId = $request->query('job_id');
        if (!is_string($jobId) || !preg_match('/^[a-zA-Z0-9-]{1,36}$/', $jobId)) {
            return response()->json(['error' => 'ID proses tidak valid'], 400);
        }

        try {
            $job = Http::timeout(10)
                ->get(config('services.rag.url') . '/sync-drive/job/' . $jobId)
                ->throw()
                ->json();
        } catch (\Exception $e) {
            return response()->json(['done' => false, 'ok' => false,
                'message' => 'Status belum bisa dibaca — layanan AI tidak menjawab. Coba muat ulang halaman nanti.']);
        }

        return response()->json(match ($job['status'] ?? null) {
            'complete' => ['done' => true, 'ok' => true, 'message' => $this->syncSummary($job['drive_sync'] ?? [])],
            'error'    => ['done' => true, 'ok' => false,
                           'message' => 'Pembaruan Referensi Sari gagal: ' . ($job['error'] ?? 'kesalahan tidak diketahui') . '. Tidak ada dokumen yang dihapus.'],
            'not_found'=> ['done' => true, 'ok' => false,
                           'message' => 'Proses ini tidak ditemukan lagi (layanan AI mungkin dimulai ulang). Tekan tombolnya sekali lagi.'],
            default    => ['done' => false, 'ok' => true, 'message' => 'Sedang memperbarui Referensi Sari…'],
        });
    }

    /** "Referensi Sari sudah sama dengan Google Drive: 2 baru, 1 diperbarui, …" */
    private function syncSummary(array $sync): string
    {
        $parts = array_filter([
            ($sync['downloaded'] ?? 0) ? "{$sync['downloaded']} dokumen baru" : null,
            ($sync['updated'] ?? 0)    ? "{$sync['updated']} dokumen diperbarui" : null,
            ($sync['removed'] ?? 0)    ? "{$sync['removed']} dokumen dihapus (tidak ada lagi di Drive)" : null,
        ]);

        $message = 'Referensi Sari sudah sama dengan Google Drive ('
            . ($sync['total_files'] ?? 0) . ' dokumen). '
            . ($parts ? 'Perubahan: ' . implode(', ', $parts) . '.' : 'Tidak ada perubahan.');

        if ($sync['errors'] ?? 0) {
            $message .= " {$sync['errors']} dokumen gagal diunduh — coba lagi nanti.";
        }

        return $message;
    }

    public function syncDrive()
    {
        try {
            $ragUrl = config('services.rag.url');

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

                return back()
                    ->with('success',
                        'Pembaruan Referensi Sari dimulai — hasilnya muncul di bawah ini setelah selesai (biasanya 1–3 menit).')
                    // Laporan Masuk polls syncDriveStatus with it (UAT G09)
                    ->with('sync_job', $jobId);
            }
            return back()->with('error',
                'Gagal memulai pembaruan Referensi Sari: ' .
                $response->body()
            );
        } catch (\Exception $e) {
            return back()->with('error',
                'Pembaruan Referensi Sari gagal: ' . $e->getMessage());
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

            $ragUrl = config('services.rag.url');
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
