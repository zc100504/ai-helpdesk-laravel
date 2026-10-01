<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Villager satisfaction rating (1–5) after a ticket is resolved.
     */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->smallInteger('rating')->nullable();
            $table->text('rating_comment')->nullable();
            $table->timestamp('rated_at')->nullable();
        });

        // Postgres has no unsigned ints — enforce the 1–5 range in the DB too
        DB::statement('ALTER TABLE tickets ADD CONSTRAINT tickets_rating_check
                       CHECK (rating IS NULL OR rating BETWEEN 1 AND 5)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE tickets DROP CONSTRAINT IF EXISTS tickets_rating_check');

        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn(['rating', 'rating_comment', 'rated_at']);
        });
    }
};
