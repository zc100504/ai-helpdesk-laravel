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
    public function create()
    {
        $sessionId = session()->get('chat_session_id', Str::uuid());
        session()->put('chat_session_id', $sessionId);

        $conversation = Conversation::firstOrCreate(
            ['session_id' => $sessionId],
            ['status' => 'active']
        );

        $messages = $conversation->messages()->orderBy('created_at')->get();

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
                $ragUrl = env('RAG_SERVICE_URL', 'http://127.0.0.1:8001');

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

        return view('ticket.create', compact('subjectPrefill', 'descriptionPrefill', 'aiSummary'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_name'   => 'required|string|max:255',
            'user_email'  => 'nullable|email|max:255',
            'user_phone'  => 'nullable|string|max:30',
            'subject'     => 'required|string|max:255',
            'description' => 'required|string',
        ]);

        $sessionId = session()->get('chat_session_id', Str::uuid());
        session()->put('chat_session_id', $sessionId);

        $conversation = Conversation::firstOrCreate(
            ['session_id' => $sessionId],
            ['status' => 'active']
        );

        $chatHistory = $conversation->messages()
            ->orderBy('created_at')
            ->get(['role', 'content', 'created_at'])
            ->map(fn ($m) => [
                'role'       => $m->role,
                'content'    => $m->content,
                'created_at' => $m->created_at->toIso8601String(),
            ])
            ->toArray();

        $ticket = Ticket::create([
            'conversation_id' => $conversation->id,
            'user_name'       => $validated['user_name'],
            'user_email'      => $validated['user_email'] ?? null,
            'user_phone'      => $validated['user_phone'] ?? null,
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
            $ragUrl = env('RAG_SERVICE_URL', 'http://127.0.0.1:8000');
            $response = Http::timeout(30)
                ->post($ragUrl . '/predict', [
                    'text'      => $ticketText,
                    'ticket_id' => $ticket->id,
                ]);

            if ($response->successful()) {
                $prediction = $response->json();

                $ticket->mlPrediction->update([
                    'predicted_category'  => $prediction['predicted_category'],
                    'predicted_priority'  => $prediction['predicted_priority'],
                    'predicted_pic'       => $prediction['predicted_pic'],
                    'confidence_category' => $prediction['confidence_category'],
                    'confidence_priority' => $prediction['confidence_priority'],
                    'status'              => 'pending',
                ]);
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

        return view('ticket.confirmation', compact('ticket'));
    }
}
