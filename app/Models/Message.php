<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $fillable = ['conversation_id', 'role', 'content', 'confidence', 'suggest_ticket', 'attempt', 'sources'];

    protected $casts = [
        'sources' => 'array',
    ];
}