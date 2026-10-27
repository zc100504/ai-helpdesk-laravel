<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Conversation extends Model
{
    protected $fillable = ['session_id', 'user_id', 'status'];

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Chat session ids this browser session has used: the current chat plus
     * the ones kept by ChatController::reset/open (session 'chat_history').
     */
    public static function sessionIds(): array
    {
        return collect(session('chat_history', []))
            ->push((string) session('chat_session_id'))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Whether the current visitor may open this chat: a claimed chat only by
     * its owner; a guest chat (no user yet) only by the browser session
     * that used it. Used by chat.open and the ticket form's ?chat=.
     */
    public function isAccessible(): bool
    {
        if ($this->user_id !== null) {
            return (int) $this->user_id === (int) auth()->id();
        }

        return in_array($this->session_id, static::sessionIds(), true);
    }

    /**
     * On sign-in, the guest chats from this browser session become the
     * user's (e.g. chatted as a guest → Sari suggested a report → logged in).
     * Runs from the Login event (AppServiceProvider).
     */
    public static function claimSessionChats(User $user): void
    {
        static::whereIn('session_id', static::sessionIds())
            ->whereNull('user_id')
            ->update(['user_id' => $user->id]);
    }
}
