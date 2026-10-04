<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\MlPrediction;
use App\Models\Ticket;
use App\Services\NotificationService;
use App\Services\SlaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Tickets entered by an admin for villagers who report in person at the
 * village office. Same pipeline as TicketController::store (ML triage →
 * pending prediction → SLA), then the admin reviews it as usual.
 */
class AdminCreateTicketController extends Controller
{
    public function create()
    {
        return view('admin.tickets.create-walkin', [
            'openCount' => Ticket::where('status', 'open')->count(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'villager_name'     => 'required|string|max:255',
            'villager_phone'    => 'nullable|string|max:20',
            'subject'           => 'required|string|max:255',
            'description'       => 'required|string|min:10',
            'priority_override' => 'nullable|in:darurat,tinggi,sedang,rendah',
        ]);

        $ticket = Ticket::create([
            'user_name'        => $validated['villager_name'],
            // Villager owns a ticket via user_phone (My Reports matches it
            // against their account phone), so store it exactly as typed
            'user_phone'       => $validated['villager_phone'] ?? null,
            'subject'          => $validated['subject'],
            'description'      => $validated['description'],
            'status'           => 'open',
            'language'         => 'id',
            'source'           => 'walkin',
            'created_by_admin' => Auth::id(),
        ]);

        // Always create the prediction row (like TicketController::store) —
        // approve/override expect one even when the ML service is down.
        $prediction = MlPrediction::create([
            'ticket_id'      => $ticket->id,
            'admin_priority' => $validated['priority_override'] ?? null,
            'status'         => 'pending',
        ]);

        $mlResult = null;
        try {
            $ragUrl   = env('RAG_SERVICE_URL', 'http://127.0.0.1:8001');
            $response = Http::timeout(30)->post($ragUrl . '/predict', [
                'text'      => $ticket->subject . ' ' . $ticket->description,
                'ticket_id' => $ticket->id,
            ]);

            if ($response->successful()) {
                $mlResult = $response->json();

                $prediction->update([
                    'predicted_category'  => $mlResult['predicted_category'] ?? null,
                    'predicted_priority'  => $mlResult['predicted_priority'] ?? null,
                    'predicted_pic'       => $mlResult['predicted_pic'] ?? null,
                    'confidence_category' => $mlResult['confidence_category'] ?? null,
                    'confidence_priority' => $mlResult['confidence_priority'] ?? null,
                ]);
            }
        } catch (\Exception $e) {
            Log::warning('ML triage failed for walk-in ticket ' . $ticket->id . ': ' . $e->getMessage());
        }

        // Override, else ML prediction, else sedang (SlaService::priorityOf)
        $ticket->setRelation('mlPrediction', $prediction);
        $ticket->update(['sla_deadline' => SlaService::deadlineFor($ticket)]);

        // PIC department + other admins (the creating admin is skipped)
        NotificationService::onTicketCreated($ticket);

        AuditLog::log(
            'ticket.walkin_created',
            $ticket,
            [],
            [
                'villager_name'     => $validated['villager_name'],
                'created_by'        => Auth::user()->name,
                'ml_category'       => $mlResult['predicted_category'] ?? 'unavailable',
                'priority_override' => $validated['priority_override'] ?? null,
            ]
        );

        return redirect()
            ->route('admin.tickets.show', $ticket)
            ->with('success', $mlResult
                ? 'Walk-in ticket created and ML triage completed. Please review and approve.'
                : 'Walk-in ticket created, but the ML service was unavailable — '
                    . 'please set the category, priority and PIC with Override.');
    }
}
