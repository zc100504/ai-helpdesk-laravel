<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\MlPrediction;
use App\Models\Ticket;
use App\Models\User;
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

    /**
     * Walk-in form: is there a villager account with this phone? The admin
     * sees the name and confirms it's the person at the counter before the
     * ticket is linked (store() looks the account up again itself).
     */
    public function lookupVillager(Request $request)
    {
        $villager = self::villagerByPhone((string) $request->query('phone', ''));

        return response()->json($villager
            ? ['found' => true, 'name' => $villager->name]
            : ['found' => false]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'villager_name'     => 'required|string|max:255',
            'villager_phone'    => 'nullable|string|max:20',
            'link_account'      => 'nullable|boolean',
            'subject'           => 'required|string|max:255',
            'description'       => 'required|string|min:10',
            'priority_override' => 'nullable|in:darurat,tinggi,sedang,rendah',
        ]);

        // Linked only when the admin confirmed the account the lookup showed.
        // Otherwise it stays unlinked until the villager registers with this
        // phone (Ticket::claimByPhone) or an admin links it on the ticket page.
        $villager = $request->boolean('link_account')
            ? self::villagerByPhone($validated['villager_phone'] ?? '')
            : null;

        $ticket = Ticket::create([
            'user_id'          => $villager?->id,
            'user_name'        => $validated['villager_name'],
            // Contact number for staff — ownership is user_id above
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
            $response = Http::timeout(30)->post(config('services.rag.url') . '/predict', [
                'text'      => $ticket->subject . ' ' . $ticket->description,
                'ticket_id' => $ticket->id,
            ]);

            // /predict answers HTTP 200 with status "error" when a model fails.
            // $mlResult stays null then, so the admin is told to fill it in.
            if ($response->successful() && $response->json('status') === 'success') {
                $mlResult = $response->json();

                $prediction->update([
                    'predicted_category'  => $mlResult['predicted_category'] ?? null,
                    'predicted_priority'  => $mlResult['predicted_priority'] ?? null,
                    'predicted_pic'       => $mlResult['predicted_pic'] ?? null,
                    'confidence_category' => $mlResult['confidence_category'] ?? null,
                    'confidence_priority' => $mlResult['confidence_priority'] ?? null,
                ]);
            } else {
                Log::warning('ML triage failed for walk-in ticket ' . $ticket->id . ': '
                    . ($response->json('error') ?? 'HTTP ' . $response->status()));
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
                'linked_user_id'    => $villager?->id,
                'created_by'        => Auth::user()->name,
                'ml_category'       => $mlResult['predicted_category'] ?? 'unavailable',
                'priority_override' => $validated['priority_override'] ?? null,
            ]
        );

        return redirect()
            ->route('admin.tickets.show', $ticket)
            ->with('success', $mlResult
                ? 'Laporan langsung dibuat dan sudah diisi saran AI. Silakan tinjau dan setujui.'
                : 'Laporan langsung dibuat, tetapi layanan AI sedang tidak tersedia — '
                    . 'silakan isi kategori, prioritas, dan bagian lewat Simpan Perubahan Saran.');
    }

    /** Villager account whose login phone is exactly this number (null if none / blank). */
    public static function villagerByPhone(string $phone): ?User
    {
        $phone = trim($phone);
        if ($phone === '') {
            return null;
        }

        return User::where('role', 'villager')->where('phone', $phone)->first();
    }
}
