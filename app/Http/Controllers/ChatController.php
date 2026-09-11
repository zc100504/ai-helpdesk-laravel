<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Services\RagService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    protected RagService $rag;

    public function __construct(RagService $rag)
    {
        $this->rag = $rag;
    }

    public function index()
    {
        $sessionId = session()->get('chat_session_id', Str::uuid());
        session()->put('chat_session_id', $sessionId);

        $conversation = Conversation::firstOrCreate(
            ['session_id' => $sessionId],
            ['status' => 'active']
        );

        $messages = $conversation->messages()->orderBy('created_at')->get();

        return view('chat.index', compact('messages', 'sessionId'));
    }

    public function send(Request $request)
    {
        $message = $request->validate([
            'message' => [
                'required',
                'string',
                'max:1000',
                'not_regex:/(<script|javascript:|on\w+=)/i',
            ],
        ])['message'];

        $message = trim(strip_tags($message));

        if ($message === '') {
            return response()->json(['error' => 'Invalid message'], 422);
        }

        $sessionId    = session()->get('chat_session_id', Str::uuid());
        $conversation = Conversation::firstOrCreate(
            ['session_id' => $sessionId],
            ['status' => 'active']
        );

        // Count consecutive low-confidence assistant messages from the END backwards.
        // Stop as soon as a high-confidence message (>= 0.65) is encountered —
        // that resets the streak. Example: [low, low, HIGH, low, low] → count = 2.
        $recentAssistant = $conversation->messages()
            ->where('role', 'assistant')
            ->whereNotNull('confidence')
            ->orderBy('created_at', 'desc')
            ->get(['confidence', 'suggest_ticket']);

        $streak = 0;
        foreach ($recentAssistant as $msg) {
            if ($msg->confidence >= 0.65) break;
            if ($msg->suggest_ticket) break;
            $streak++;
        }

        $attempt = $streak + 1;

        // Cap at 4 — attempt 4 triggers ticket suggestion
        if ($attempt > 4) $attempt = 4;

        // Enrich short replies (e.g. "ya", "ok", "betul") with the last
        // substantive user question so the RAG embedding has enough context.
        $rawMessage = $message;
        $wordCount  = str_word_count($rawMessage);

        if (\strlen($rawMessage) < 15 || $wordCount < 3) {
            $previousQuestion = $conversation->messages()
                ->where('role', 'user')
                ->whereRaw("LENGTH(content) - LENGTH(REPLACE(content, ' ', '')) >= 2")
                ->latest()
                ->value('content');

            $queryMessage = $previousQuestion
                ? "$previousQuestion $rawMessage"
                : $rawMessage;
        } else {
            $queryMessage = $rawMessage;
        }

        // Save original raw message (not the enriched one)
        $conversation->messages()->create([
            'role'    => 'user',
            'content' => $rawMessage,
            'attempt' => $attempt,
        ]);

        // Build last-3-turns history for coreference resolution in Python.
        // Fetched AFTER saving so the current user message is included.
        $conversationHistory = $conversation->messages()
            ->whereIn('role', ['user', 'assistant'])
            ->orderBy('created_at', 'desc')
            ->limit(6)
            ->get(['role', 'content'])
            ->reverse()
            ->map(fn($m) => ['role' => $m->role, 'content' => $m->content])
            ->values()
            ->toArray();

        // Call Python RAG service with enriched message and conversation history
        $result = $this->rag->query($queryMessage, $sessionId, $attempt, $conversationHistory);

        // Determine assistant response content
        if ($result['clarification']) {
            $content = $result['clarification'];
        } elseif ($result['answer']) {
            $content = $result['answer'];
        } else {
            $content = 'Maaf, saya tidak dapat memproses permintaan anda.';
        }

        // Save assistant message
        $conversation->messages()->create([
            'role'           => 'assistant',
            'content'        => $content,
            'confidence'     => $result['confidence'],
            'suggest_ticket' => $result['suggest_ticket'],
            'attempt'        => $attempt,
            'sources'        => $result['sources'] ?? [],
        ]);

        // Update conversation status if ticket suggested
        if ($result['suggest_ticket']) {
            $conversation->update(['status' => 'escalated']);
        }

        return response()->json([
            'message'        => $content,
            'suggest_ticket' => $result['suggest_ticket'],
            'clarification'  => $result['clarification'],
            'sources'        => $result['sources'] ?? [],
        ]);
    }

    public function reset()
    {
        $newSession = Str::uuid();
        session()->put('chat_session_id', $newSession);
        return redirect()->route('chat.index');
    }
}