<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Services\RagService;
use Carbon\Carbon;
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
            ['status' => 'active', 'user_id' => auth()->id()]
        );

        $messages = $conversation->messages()->orderBy('created_at')->get();
        $history  = $this->history((string) $sessionId);

        $conversationId = $conversation->id; // ticket links carry it (?chat=)
        // Sari suggested a report → the chat takes no more messages (send() enforces it)
        $chatFrozen = $conversation->status === 'escalated';
        // DEF-1: once this chat became a report, the banner links to it
        // instead of offering a second one
        $chatTicket = \App\Models\Ticket::where('conversation_id', $conversation->id)->orderBy('id')->first();
        if ($chatTicket && ! $chatTicket->isOwnedBy(auth()->user())) {
            $chatTicket = null;
        }

        return view('chat.index', compact('messages', 'sessionId', 'history', 'conversationId', 'chatFrozen', 'chatTicket'));
    }

    /**
     * Sidebar chat history, grouped for display. Signed in: the account's
     * chats (any device, latest 50). Guest: the unclaimed chats this browser
     * session has used (session 'chat_history', kept by reset/open) — they
     * clear when the session ends, or move to the account on sign-in.
     *
     * @return array<string, array<int, array{id:int, title:string, active:bool}>>
     */
    private function history(string $currentSessionId): array
    {
        $query = auth()->check()
            ? Conversation::where('user_id', auth()->id())
            : Conversation::whereIn('session_id', Conversation::sessionIds())->whereNull('user_id');

        $conversations = $query
            ->whereHas('messages', fn ($q) => $q->where('role', 'user'))
            ->select('conversations.*')
            ->addSelect([
                'first_message' => Message::select('content')
                    ->whereColumn('conversation_id', 'conversations.id')
                    ->where('role', 'user')
                    ->orderBy('created_at')
                    ->limit(1),
                'last_at' => Message::selectRaw('max(created_at)')
                    ->whereColumn('conversation_id', 'conversations.id'),
            ])
            ->orderByDesc('last_at')
            ->limit(50)
            ->get();

        $groups = ['today' => [], 'week' => [], 'older' => []];
        foreach ($conversations as $c) {
            $at  = Carbon::parse($c->last_at)->setTimezone('Asia/Makassar');
            $key = $at->isToday() ? 'today' : ($at->gt(now('Asia/Makassar')->subDays(7)) ? 'week' : 'older');
            $groups[$key][] = [
                'id'     => $c->id,
                'title'  => Str::limit($c->first_message, 48),
                'active' => $c->session_id === $currentSessionId,
            ];
        }

        return $groups;
    }

    /** Re-open a past conversation — the account's, or this session's guest chat. */
    public function open(Conversation $conversation)
    {
        abort_unless($conversation->isAccessible(), 404);

        $this->remember((string) session('chat_session_id'));
        session()->put('chat_session_id', $conversation->session_id);

        return redirect()->route('chat.index');
    }

    /** Keep a session id in this browser's history (most recent 30). */
    private function remember(?string $sessionId): void
    {
        if (! $sessionId) {
            return;
        }
        $history   = session('chat_history', []);
        $history[] = $sessionId;
        session()->put('chat_history', array_slice(array_values(array_unique($history)), -30));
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

        $sessionId = session()->get('chat_session_id', Str::uuid());
        session()->put('chat_session_id', $sessionId); // lost session → keep one chat, not one per message

        $conversation = Conversation::firstOrCreate(
            ['session_id' => $sessionId],
            ['status' => 'active', 'user_id' => auth()->id()]
        );

        // Sari already suggested a report for this chat — it's closed for new
        // messages (the page freezes the input; this covers other tabs)
        if ($conversation->status === 'escalated') {
            return response()->json(['error' => 'chat_frozen', 'frozen' => true], 409);
        }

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
        // Keep the finished chat reachable from the sidebar history
        $this->remember((string) session('chat_session_id'));

        $newSession = Str::uuid();
        session()->put('chat_session_id', $newSession);
        return redirect()->route('chat.index');
    }
}