<?php

namespace Tests\Support;

use App\Models\Conversation;
use App\Models\MlPrediction;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Shared builders for the feature tests: accounts of each role, tickets with
 * an ML prediction routed to a department, and chats with messages.
 * Every account's password is "password" (UserFactory).
 */
trait HelpdeskFactory
{
    protected function admin(array $attributes = []): User
    {
        return User::factory()->create(['role' => 'admin', ...$attributes]);
    }

    protected function villager(array $attributes = []): User
    {
        return User::factory()->create([
            'role' => 'villager',
            'phone' => '08' . fake()->unique()->numerify('##########'),
            ...$attributes,
        ]);
    }

    protected function pic(string $department = 'Kasi Pelayanan', array $attributes = []): User
    {
        return User::factory()->create(['role' => 'pic', 'department' => $department, ...$attributes]);
    }

    protected function kepalaDesa(array $attributes = []): User
    {
        return User::factory()->create(['role' => 'kepala_desa', 'department' => 'Kepala Desa', ...$attributes]);
    }

    /**
     * A ticket with an ML prediction. $prediction overrides the default
     * "sedang, Kasi Pelayanan, pending" suggestion; pass null for none.
     */
    protected function ticket(array $attributes = [], ?array $prediction = []): Ticket
    {
        $ticket = new Ticket();
        $ticket->forceFill([
            'subject' => 'Lampu jalan mati',
            'description' => 'Lampu jalan di banjar mati sejak kemarin.',
            'user_name' => 'Wayan Sudana',
            'user_phone' => '081234567890',
            'status' => 'open',
            'language' => 'id',
            ...$attributes,
        ])->save();

        if ($prediction !== null) {
            MlPrediction::create([
                'ticket_id' => $ticket->id,
                'predicted_category' => 'Infrastruktur dan Inovasi Desa',
                'predicted_priority' => 'sedang',
                'predicted_pic' => 'Kasi Pelayanan',
                'confidence_category' => 0.9,
                'confidence_priority' => 0.8,
                'status' => 'pending',
                ...$prediction,
            ]);
        }

        return $ticket->fresh();
    }

    /** A chat with alternating villager / Sari messages. */
    protected function conversation(?User $owner = null, array $messages = [], array $attributes = []): Conversation
    {
        $conversation = Conversation::create([
            'session_id' => (string) Str::uuid(),
            'user_id' => $owner?->id,
            'status' => 'active',
            ...$attributes,
        ]);

        foreach ($messages as $i => $content) {
            $conversation->messages()->create([
                'role' => $i % 2 === 0 ? 'user' : 'assistant',
                'content' => $content,
            ]);
        }

        return $conversation;
    }
}
