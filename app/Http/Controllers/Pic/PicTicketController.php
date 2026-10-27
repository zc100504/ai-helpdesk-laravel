<?php
namespace App\Http\Controllers\Pic;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PicTicketController extends Controller
{
    private function getDepartment(): string
    {
        return auth()->user()->department;
    }

    private function baseQuery()
    {
        $dept = $this->getDepartment();

        // Kepala Desa sees ALL escalated tickets
        if (auth()->user()->role === 'kepala_desa') {
            return Ticket::with([
                'mlPrediction',
                'resolvedBy'
            ])->where('escalated_to', 'kepala_desa');
        }

        // Sekretaris Desa sees their tickets
        // + tinggi escalations
        if ($dept === 'Sekretaris Desa') {
            return Ticket::with([
                'mlPrediction',
                'resolvedBy'
            ])->where(function($q) use ($dept) {
                $q->whereHas('mlPrediction',
                    function($q2) use ($dept) {
                        $q2->where(
                            'admin_pic', $dept)
                           ->orWhere(function($q3)
                             use ($dept) {
                                $q3->whereNull('admin_pic')
                                   ->where('predicted_pic',
                                           $dept);
                            });
                    })
                  ->orWhere('escalated_to',
                            'sekretaris_desa');
            });
        }

        // Regular PIC — sees their department tickets
        return Ticket::with([
            'mlPrediction',
            'resolvedBy'
        ])->whereHas('mlPrediction',
            function($q) use ($dept) {
                $q->where('admin_pic', $dept)
                   ->orWhere(function($q2)
                     use ($dept) {
                        $q2->whereNull('admin_pic')
                           ->where('predicted_pic',
                                   $dept);
                    });
            });
    }

    public function index(Request $request)
    {
        $query = $this->baseQuery()->latest();

        if ($request->filled('status')) {
            $query->where('status',
                           $request->status);
        }

        // SLA filter — applied in SQL (before pagination)
        if ($request->query('sla_filter') === 'overdue') {
            $query->slaOverdue();
        } elseif ($request->query('sla_filter') === 'at_risk') {
            $query->slaAtRisk();
        }

        $tickets = $query->paginate(20)
                          ->withQueryString();

        $counts = [
            'all'         => $this->baseQuery()
                                   ->count(),
            'open'        => $this->baseQuery()
                                   ->where('status','open')
                                   ->count(),
            'in_progress' => $this->baseQuery()
                                   ->where('status',
                                           'in_progress')
                                   ->count(),
            'resolved'    => $this->baseQuery()
                                   ->where('status',
                                           'resolved')
                                   ->count(),
        ];

        // Average villager rating across the tickets this PIC sees.
        // (No assigned_pic column — department comes from the prediction,
        // so reuse baseQuery's visibility rules.)
        $rating = $this->baseQuery()
            ->whereNotNull('rating')
            ->toBase()
            ->selectRaw('ROUND(AVG(rating)::numeric, 1) AS avg, COUNT(*) AS total')
            ->first();

        return view('pic.tickets.index',
                    compact('tickets', 'counts', 'rating'));
    }

    public function show(Ticket $ticket)
    {
        // Security: PIC can only view
        // their department tickets
        $this->authorizeTicket($ticket);

        $ticket->load([
            'mlPrediction',
            'conversation.messages',
            'resolvedBy',
        ]);
        return view('pic.tickets.show',
                    compact('ticket'));
    }

    public function resolve(Request $request,
                            Ticket $ticket)
    {
        $this->authorizeTicket($ticket);

        $validated = $request->validate([
            'resolution_notes' => 'required|string|min:10',
        ]);

        $oldStatus = $ticket->status;

        $ticket->update([
            'status'           => 'resolved',
            'resolved_by'      => auth()->id(),
            'resolved_at'      => now(),
            'resolution_notes' => $validated['resolution_notes'],
        ]);

        \App\Models\AuditLog::log(
            'ticket.resolved',
            $ticket,
            ['status' => $oldStatus],
            ['status' => 'resolved', 'resolution_notes' => $validated['resolution_notes']]
        );

        $this->syncResolution($ticket);
        NotificationService::onTicketResolved($ticket);

        return back()->with('success',
            'Laporan ditandai selesai.');
    }

    public function updateStatus(Request $request,
                                  Ticket $ticket)
    {
        $this->authorizeTicket($ticket);

        $validated = $request->validate([
            'status' => 'required|in:in_progress,resolved,Ditangguhkan',
        ]);

        $update = ['status' => $validated['status']];

        if ($validated['status'] === 'resolved') {
            $request->validate([
                'resolution_notes' => 'required|string|min:10'
            ]);
            $update['resolved_by']      = auth()->id();
            $update['resolved_at']      = now();
            $update['resolution_notes'] =
                $request->resolution_notes;
        }

        $ticket->update($update);

        if ($validated['status'] === 'resolved') {
            $this->syncResolution($ticket);
            NotificationService::onTicketResolved($ticket);
        }

        return back()->with('success',
            'Status diperbarui.');
    }

    /**
     * AI reply draft + sentiment for a ticket (Python POST /ai-reply).
     * Returns JSON for the AI Reply Generator on the PIC detail page;
     * nothing is saved — the PIC copies the draft into the resolve form.
     */
    public function generateReply(Request $request,
                                  Ticket $ticket)
    {
        // Only the assigned PIC department can reply
        $this->authorizeTicket($ticket);

        $request->validate([
            'resolution_note' => 'nullable|string|max:2000',
        ]);

        $prediction = $ticket->mlPrediction;

        try {
            $ragUrl = rtrim(env('RAG_SERVICE_URL', 'http://127.0.0.1:8001'), '/');

            $response = Http::timeout(30)
                ->post($ragUrl . '/ai-reply', [
                    'ticket_description' => trim(
                        $ticket->subject . "\n\n" . $ticket->description),
                    'category' => $prediction?->admin_category
                               ?? $prediction?->predicted_category
                               ?? 'Umum',
                    'priority' => $prediction?->admin_priority
                               ?? $prediction?->predicted_priority
                               ?? 'sedang',
                    'resolution_note' => $request->input('resolution_note') ?? '',
                    'language' => $ticket->language ?? 'id',
                ]);

            if ($response->successful()) {
                return response()->json($response->json());
            }

            Log::warning('AI reply failed', [
                'ticket_id' => $ticket->id,
                'status'    => $response->status(),
                'body'      => $response->json('error'),
            ]);

            return response()->json([
                'error' => 'Layanan AI sedang tidak tersedia'
            ], 503);

        } catch (\Exception $e) {
            Log::error('AI reply exception', [
                'ticket_id' => $ticket->id,
                'error'     => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'Layanan AI sedang tidak tersedia'
            ], 503);
        }
    }

    /**
     * Resolution knowledge base (Python POST /resolve-sync): Gemini writes an
     * anonymised resolution summary, uploads it to Drive Resolutions/{YYYY-MM}/
     * and ingests it into the chatbot KB. Runs after the response is sent so
     * the PIC isn't kept waiting; failures only log — the ticket is resolved.
     */
    private function syncResolution(Ticket $ticket): void
    {
        $ticketId   = $ticket->id;
        $department = auth()->user()->department;

        dispatch(function () use ($ticketId, $department) {
            // Gemini + Drive + embeddings can take a while; Windows counts
            // wall-clock time towards max_execution_time.
            @set_time_limit(150);

            $ticket = Ticket::with('mlPrediction')->find($ticketId);
            if (!$ticket || $ticket->status !== 'resolved') {
                return;
            }
            $prediction = $ticket->mlPrediction;

            try {
                $ragUrl = rtrim(env('RAG_SERVICE_URL', 'http://127.0.0.1:8001'), '/');

                $response = Http::timeout(120)
                    ->post($ragUrl . '/resolve-sync', [
                        'ticket_id'        => (string) $ticket->id,
                        'subject'          => $ticket->subject ?: 'Pengaduan Warga',
                        'description'      => $ticket->description ?? '',
                        'category'         => $prediction?->admin_category
                                           ?? $prediction?->predicted_category
                                           ?? 'Umum',
                        'priority'         => $prediction?->admin_priority
                                           ?? $prediction?->predicted_priority
                                           ?? 'sedang',
                        // Department only — the document is public KB content
                        'pic'              => $department ?? 'Perangkat Desa',
                        'resolution_notes' => $ticket->resolution_notes ?? '',
                        'resolved_at'      => ($ticket->resolved_at ?? now())->toDateTimeString(),
                        'created_at'       => $ticket->created_at?->toDateTimeString() ?? '',
                        'language'         => $ticket->language ?? 'id',
                        'auto_sync'        => true,
                        'existing_file_id' => $ticket->drive_resolution_file_id,
                    ]);

                if (!$response->successful()) {
                    Log::warning('Resolution sync failed', [
                        'ticket_id' => $ticket->id,
                        'status'    => $response->status(),
                        'error'     => $response->json('error'),
                    ]);
                    return;
                }

                $update = [];
                if ($response->json('file_id')) {
                    $update['drive_resolution_file_id'] = $response->json('file_id');
                    $update['drive_resolution_link']    = $response->json('web_link');
                }
                if ($response->json('synced')) {
                    $update['kb_synced_at'] = now();
                }
                // saveQuietly: metadata only — skip the SLA saving hook
                if ($update) {
                    $ticket->forceFill($update)->saveQuietly();
                }

                if ($response->json('drive') !== 'uploaded') {
                    Log::info('Resolution saved to KB without Drive upload', [
                        'ticket_id' => $ticket->id,
                        'drive'     => $response->json('drive'),
                        'error'     => $response->json('drive_error'),
                    ]);
                }

            } catch (\Exception $e) {
                // Non-fatal — ticket is already resolved
                Log::warning('Resolution sync failed: ' . $e->getMessage(), [
                    'ticket_id' => $ticketId,
                ]);
            }
        })->afterResponse();
    }

    private function authorizeTicket(Ticket $ticket)
    {
        $dept = $this->getDepartment();

        if (auth()->user()->role === 'kepala_desa') {
            if ($ticket->escalated_to !==
                'kepala_desa') {
                abort(403);
            }
            return;
        }

        $pic = $ticket->mlPrediction?->admin_pic
              ?? $ticket->mlPrediction?->predicted_pic;

        $canAccess = $pic === $dept ||
            ($dept === 'Sekretaris Desa' &&
             $ticket->escalated_to === 'sekretaris_desa');

        if (!$canAccess) abort(403);
    }
}

