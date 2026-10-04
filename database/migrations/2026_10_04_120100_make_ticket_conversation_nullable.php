<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Walk-in tickets (AdminCreateTicketController) have no chat
     * conversation. Admin/PIC ticket views already handle a null
     * conversation ($ticket->conversation?->messages).
     */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->unsignedBigInteger('conversation_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Fails if walk-in tickets (null conversation_id) exist — delete
        // or attach them to a conversation first.
        Schema::table('tickets', function (Blueprint $table) {
            $table->unsignedBigInteger('conversation_id')->nullable(false)->change();
        });
    }
};
