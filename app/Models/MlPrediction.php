<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MlPrediction extends Model
{
    protected $fillable = [
        'ticket_id', 'predicted_category',
        'predicted_priority', 'predicted_pic',
        'confidence_category', 'confidence_priority',
        'admin_category', 'admin_priority',
        'admin_pic', 'status',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}
