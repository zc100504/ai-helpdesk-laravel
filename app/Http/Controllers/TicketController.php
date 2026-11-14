<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\MlPrediction;
use App\Models\Ticket;
use App\Services\NotificationService;
use App\Services\SlaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TicketController extends Controller
{
    /**
     * The conversation a ticket form belongs to, from ?chat= (form) or the
     * hidden conversation_id field (submit). Each form is tied to the chat
     * it was opened from — not the session's current chat — so forms from
     * different chats, or a manual "New report" (no id → blank form), never
     * share prefilled content. Same ownership rule as ChatController::open
     * (Conversation::isAccessible) — a guest chat was already claimed by
     * the account on sign-in, since ticket routes need login.
     */
    private function ownedConversation($id): ?Conversation
    {
        if (blank($id)) {
            return null;
        }

        $conversation = Conversation::find((int) $id);

        abort_unless($conversation && $conversation->isAccessible(), 404);

        return $conversation;
    }

    /**
     * DEF-1 (UAT 2026-11-14): one chat = one report. Going back to the chat
     * and pressing its "Kirim Laporan" banner again (or an old form) leads to
     * the report already sent instead of creating a second one.
     */
    private function alreadyReported(?Conversation $conversation)
    {
        $existing = $conversation
            ? Ticket::where('conversation_id', $conversation->id)->orderBy('id')->first()
            : null;

        if (! $existing) {
            return null;
        }

        $no = '#' . str_pad($existing->id, 3, '0', STR_PAD_LEFT);

        return redirect()->route('my.reports.show', $existing)->with('success', [
            'en' => "This chat was already sent as report {$no}. You can follow it here.",
            'id' => "Chat ini sudah dikirim sebagai laporan {$no}. Anda bisa memantaunya di sini.",
        ]);
    }

    public function create(Request $request)
    {
        $conversation = $this->ownedConversation($request->query('chat'));

        if ($sent = $this->alreadyReported($conversation)) {
            return $sent;
        }

        $messages = $conversation
            ? $conversation->messages()->orderBy('created_at')->get()
            : collect();

        $descriptionPrefill = $messages->map(function ($msg) {
            $speaker = $msg->role === 'user' ? 'Warga' : 'Sari';
            return "{$speaker}: {$msg->content}";
        })->implode("\n\n");

        // Ask the RAG service to condense the conversation into a concise
        // ticket description. $descriptionPrefill (the raw transcript above)
        // stays as the fallback the view uses when this is unavailable —
        // the form must still work without the AI service running.
        $aiSummary = null;
        $aiSubject = null;

        if ($messages->count() > 0) {
            try {
                $ragUrl = config('services.rag.url');

                $msgData = $messages->map(fn ($m) => [
                    'role'    => $m->role,
                    'content' => $m->content,
                ])->toArray();

                $response = Http::timeout(15)
                    ->post($ragUrl . '/summarise', [
                        'messages' => $msgData,
                        // Always Indonesian, whatever the UI language: the
                        // summary becomes the ticket description, read by
                        // village staff and classified by IndoBERT.
                        'language' => 'id',
                    ]);

                if ($response->successful()) {
                    $result = $response->json();
                    if (($result['status'] ?? null) === 'success' && !empty($result['summary'])) {
                        $aiSummary = $result['summary'];
                        $aiSubject = $result['subject'] ?? null;
                    }
                }
            } catch (\Exception $e) {
                // Silently fail — form still works without the AI summary,
                // falling back to the raw transcript prefill above.
                Log::warning('AI summarise failed: ' . $e->getMessage());
            }
        }

        // Use AI-generated subject if available, fall back to truncated last message
        $lastUserMessage = $messages->where('role', 'user')->last();
        $subjectPrefill  = !empty($aiSubject)
            ? Str::limit($aiSubject, 255)
            : ($lastUserMessage ? Str::limit($lastUserMessage->content, 80) : '');

        $conversationId = $conversation?->id;

        return view('ticket.create', compact('subjectPrefill', 'descriptionPrefill', 'aiSummary', 'aiSubject', 'conversationId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'subject'     => 'required|string|max:255',
            'description'     => 'required|string',
            'conversation_id' => 'nullable|integer',
        ]);

        // Manual reports (no chat) are saved with no conversation, like walk-ins
        $conversation = $this->ownedConversation($validated['conversation_id'] ?? null);

        if ($sent = $this->alreadyReported($conversation)) {
            return $sent;
        }

        $chatHistory = $conversation?->messages()
            ->orderBy('created_at')
            ->get(['role', 'content', 'created_at'])
            ->map(fn ($m) => [
                'role'       => $m->role,
                'content'    => $m->content,
                'created_at' => $m->created_at->toIso8601String(),
            ])
            ->toArray();

        // Contact details come from the account (the form has no contact
        // fields) — a snapshot staff can still edit; ownership is user_id
        $user = auth()->user();

        $ticket = Ticket::create([
            'conversation_id' => $conversation?->id,
            'user_id'         => $user->id, // owner; user_phone below is contact only
            'user_name'       => $user->name,
            'user_email'      => $user->email,
            'user_phone'      => $user->phone,
            'subject'         => $validated['subject'],
            'description'     => $validated['description'],
            'status'          => 'open',
            'language'        => app()->getLocale(), // villager's UI language (SetLocale)
            'chat_history'    => $chatHistory,
        ]);

        MlPrediction::create([
            'ticket_id'           => $ticket->id,
            'predicted_category'  => null,
            'predicted_priority'  => null,
            'predicted_pic'       => null,
            'confidence_category' => null,
            'confidence_priority' => null,
            'status'              => 'pending',
        ]);

        // Call the Python ML service to classify the ticket. The ticket is
        // already saved either way — if this fails, the prediction just
        // stays null and an admin sets it manually via override.
        $ticketText = $ticket->subject . ' ' . $ticket->description;

        try {
            $response = Http::timeout(30)
                ->post(config('services.rag.url') . '/predict', [
                    'text'      => $ticketText,
                    'ticket_id' => $ticket->id,
                ]);

            // /predict answers HTTP 200 with status "error" when a model fails
            if ($response->successful() && $response->json('status') === 'success') {
                $prediction = $response->json();

                $ticket->mlPrediction->update([
                    'predicted_category'  => $prediction['predicted_category'],
                    'predicted_priority'  => $prediction['predicted_priority'],
                    'predicted_pic'       => $prediction['predicted_pic'],
                    'confidence_category' => $prediction['confidence_category'],
                    'confidence_priority' => $prediction['confidence_priority'],
                    'status'              => 'pending',
                ]);
            } else {
                Log::warning('ML prediction failed for ticket ' . $ticket->id . ': '
                    . ($response->json('error') ?? 'HTTP ' . $response->status()));
            }
        } catch (\Exception $e) {
            // ML service unavailable — ticket still saved, prediction stays null.
            // Admin will manually set via override.
            Log::warning('ML prediction failed for ticket ' . $ticket->id . ': ' . $e->getMessage());
        }

        // Start the SLA clock from the predicted priority (sedang if ML
        // was unavailable). An admin override recalculates it.
        $ticket->update(['sla_deadline' => SlaService::deadlineFor($ticket)]);

        // PIC department (from the ML prediction) + admins
        NotificationService::onTicketCreated($ticket);

        // Redirect after POST (DEF-1): refreshing the confirmation page must
        // not send the report again
        return redirect()->route('ticket.sent', $ticket);
    }

    /** Confirmation page after sending a report (owner only). */
    public function sent(Ticket $ticket)
    {
        abort_unless($ticket->isOwnedBy(auth()->user()), 404);

        return view('ticket.confirmation', compact('ticket'));
    }
}
