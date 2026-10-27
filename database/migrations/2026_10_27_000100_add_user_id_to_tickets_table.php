<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tickets are owned by account (user_id), not by phone. user_phone stays
     * as the contact number only. NULL = no account yet (walk-in / old guest
     * ticket) — linked later by an admin or claimed on registration.
     */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->after('conversation_id')
                ->constrained()
                ->nullOnDelete();
        });

        // One-time backfill of the old phone link: existing tickets go to
        // the villager whose account phone matches
        DB::statement("
            UPDATE tickets t
            SET user_id = u.id
            FROM users u
            WHERE t.user_id IS NULL
              AND t.user_phone IS NOT NULL AND t.user_phone <> ''
              AND u.role = 'villager'
              AND u.phone = t.user_phone
        ");

        // Chats that became a ticket belong to that ticket's owner
        DB::statement("
            UPDATE conversations c
            SET user_id = t.user_id
            FROM tickets t
            WHERE t.conversation_id = c.id
              AND t.user_id IS NOT NULL
              AND c.user_id IS NULL
        ");
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
