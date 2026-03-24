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
        $request->validate(['message' => 'required|string|max:1000']);

        $sessionId    = session()->get('chat_session_id', Str::uuid());
        $conversation = Conversation::firstOrCreate(
            ['session_id' => $sessionId],
            ['status' => 'active']
        );

        // Determine attempt number from conversation history
        $attempt = $conversation->messages()
            ->where('role', 'user')
            ->count() + 1;

        // Cap at 4 — attempt 4 triggers ticket suggestion
        if ($attempt > 4) $attempt = 4;

        // Save user message
        $conversation->messages()->create([
            'role'    => 'user',
            'content' => $request->message,
            'attempt' => $attempt,
        ]);

        // Call Python RAG service
        $result = $this->rag->query($request->message, $sessionId, $attempt);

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
        ]);

        // Update conversation status if ticket suggested
        if ($result['suggest_ticket']) {
            $conversation->update(['status' => 'escalated']);
        }

        return response()->json([
            'message'        => $content,
            'confidence'     => $result['confidence'],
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