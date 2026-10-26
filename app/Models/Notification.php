<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** In-system notification — created via App\Services\NotificationService. */
class Notification extends Model
{
    // Not `notifications` — that name belongs to Laravel's database notifications
    protected $table = 'app_notifications';

    protected $fillable = [
        'user_id', 'type', 'title',
        'message', 'link', 'priority',
        'is_read', 'ticket_id',
    ];

    protected $casts = [
        'is_read' => 'boolean',
    ];

    // Icon per notification type (bell list + /notifications)
    public const ICONS = [
        'ticket.new'       => '📋',
        'ticket.escalated' => '🚨',
        'ticket.assigned'  => '✅',
        'ticket.resolved'  => '✅',
        'ticket.received'  => '📬',
        'sla.at_risk'      => '🟡',
        'sla.overdue'      => '🔴',
        'ml.retrain'       => '🤖',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function getIconAttribute(): string
    {
        return self::ICONS[$this->type] ?? '🔔';
    }

    /**
     * Title without a leading emoji — the pages draw their own icon per
     * type. Older rows were stored as e.g. "✅ Pengaduan Diselesaikan".
     */
    public function getDisplayTitleAttribute(): string
    {
        return preg_replace('/^[\p{So}\p{Sk}\x{FE0F}\x{200D}\s]+/u', '', (string) $this->title);
    }

    // Scopes
    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }
}
