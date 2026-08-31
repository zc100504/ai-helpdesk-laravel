<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AdminTicketController extends Controller
{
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

        $statusCounts = [
            'all'        => Ticket::count(),
            'open'       => Ticket::where('status','open')->count(),
            'in_progress'=> Ticket::where('status','in_progress')->count(),
            'resolved'   => Ticket::where('status','resolved')->count(),
        ];

        $openCount = $statusCounts['open'];

        return view('admin.tickets.index',
                    compact('tickets', 'statusCounts', 'openCount'));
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

        $prediction->update(['status' => 'approved']);

        // Determine escalation from priority
        $escalation = $ticket->getEscalationLevel();

        $ticket->update([
            'status'       => 'in_progress',
            'escalated_to' => $escalation,
        ]);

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

        $ticket->mlPrediction->update(array_merge(
            $validated,
            ['status' => 'overridden']
        ));

        // Determine escalation from the (now-overridden) priority
        $escalation = $ticket->getEscalationLevel();

        $ticket->update([
            'status'       => 'in_progress',
            'escalated_to' => $escalation,
        ]);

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
}
