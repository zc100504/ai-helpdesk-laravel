<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Ticket extends Model
{
    protected $fillable = [
        'conversation_id', 'user_name',
        'user_phone', 'user_email', 'subject',
        'description', 'status', 'language',
        'chat_history',
        'resolved_by', 'resolved_at',
        'resolution_notes', 'escalated_to',
    ];

    protected $casts = [
        'chat_history' => 'array',
        'resolved_at'  => 'datetime',
    ];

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
