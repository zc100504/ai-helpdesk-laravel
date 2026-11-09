<?php
namespace App\Models;
use App\Services\SlaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Ticket extends Model
{
    protected $fillable = [
        'conversation_id', 'user_id', 'user_name',
        'user_phone', 'user_email', 'subject',
        'description', 'status', 'language',
        'chat_history',
        'resolved_by', 'resolved_at',
        'resolution_notes', 'escalated_to',
        'sla_deadline', 'sla_breached',
        'rating', 'rating_comment', 'rated_at',
        'drive_resolution_link', 'drive_resolution_file_id',
        'kb_synced_at',
        'source', 'created_by_admin',
    ];

    protected $casts = [
        'chat_history' => 'array',
        'resolved_at'  => 'datetime',
        'sla_deadline' => 'datetime',
        'sla_breached' => 'boolean',
        'rating'       => 'integer',
        'rated_at'     => 'datetime',
        'kb_synced_at' => 'datetime',
    ];

    /** Resolved/closed and not yet rated by the villager. */
    public function canBeRated(): bool
    {
        return in_array($this->status, SlaService::CLOSED_STATUSES, true)
            && $this->rated_at === null;
    }

    /**
     * A PIC can only act on a ticket (status, resolve, AI reply) once the
     * admin has approved or overridden the AI's suggestion — before that
     * the department may still change — and not after it is finished.
     */
    public const PIC_WORKABLE_STATUSES = ['in_progress', 'Ditangguhkan'];

    public function canBeWorkedOnByPic(): bool
    {
        return in_array($this->status, self::PIC_WORKABLE_STATUSES, true);
    }

    protected static function booted(): void
    {
        // Keep sla_breached in sync wherever a ticket is resolved or
        // reopened (PIC resolve, PIC status update, future paths).
        static::saving(function (Ticket $ticket) {
            if (!$ticket->isDirty(['status', 'resolved_at', 'sla_deadline'])) {
                return;
            }
            $ticket->sla_breached =
                in_array($ticket->status, SlaService::CLOSED_STATUSES, true)
                && $ticket->resolved_at
                && $ticket->sla_deadline
                && $ticket->resolved_at->gt($ticket->sla_deadline);
        });
    }

    // ── SLA ──────────────────────────────────

    public function getSlaStatusAttribute(): string
    {
        return SlaService::getStatus($this);
    }

    public function getSlaLabelAttribute(): string
    {
        return SlaService::getTimeLabel($this);
    }

    /** Open tickets past their SLA deadline. */
    public function scopeSlaOverdue(Builder $query): Builder
    {
        return $query->whereNotIn('status', SlaService::CLOSED_STATUSES)
            ->where('sla_deadline', '<', now());
    }

    /**
     * Open tickets not yet overdue but with less than
     * SlaService::AT_RISK_FRACTION of their SLA window left —
     * same rule as SlaService::getStatus().
     */
    public function scopeSlaAtRisk(Builder $query): Builder
    {
        return $query->whereNotIn('status', SlaService::CLOSED_STATUSES)
            ->where('sla_deadline', '>=', now())
            ->whereRaw(
                'now() >= created_at + (sla_deadline - created_at) * ?',
                [1 - SlaService::AT_RISK_FRACTION]
            );
    }

    // ── Ownership ────────────────────────────
    // A ticket belongs to an account by user_id (never changes with the
    // account's phone/email). user_phone is only the contact number staff
    // call. NULL user_id = no account yet: a walk-in or an old guest ticket.

    /** Villager account that owns the ticket (null = not linked yet). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && $this->user_id !== null && (int) $this->user_id === (int) $user->id;
    }

    /**
     * Unlinked tickets whose contact phone is this villager's become theirs.
     * Runs on registration — so a walk-in made before they had an account
     * shows up in My Reports. Must only run for a phone the user has proven
     * they own: TODO gate on phone OTP verification once that exists.
     */
    public static function claimByPhone(User $user): int
    {
        if ($user->role !== 'villager' || blank($user->phone)) {
            return 0;
        }

        return static::whereNull('user_id')
            ->where('user_phone', $user->phone)
            ->update(['user_id' => $user->id]);
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function mlPrediction(): HasOne
    {
        return $this->hasOne(MlPrediction::class);
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function getEscalationLevel(): ?string
    {
        $priority = $this->mlPrediction?->admin_priority
                  ?? $this->mlPrediction?->predicted_priority;

        return match ($priority) {
            'darurat' => 'kepala_desa',
            'tinggi'  => 'sekretaris_desa',
            default   => null,
        };
    }
}
