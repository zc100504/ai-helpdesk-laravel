<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('resolved_by')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete()
                  ->after('status');
            $table->timestamp('resolved_at')
                  ->nullable()
                  ->after('resolved_by');
            $table->text('resolution_notes')
                  ->nullable()
                  ->after('resolved_at');
            $table->enum('escalated_to', [
                'sekretaris_desa',
                'kepala_desa',
            ])->nullable()->after('resolution_notes');
        });

        // tickets.status is a Postgres CHECK constraint (tickets_status_check),
        // currently open/in_progress/resolved/closed — the PIC controller's
        // updateStatus() also accepts 'Ditangguhkan' (on hold), which would
        // otherwise fail at the DB layer despite passing validation.
        DB::statement('ALTER TABLE tickets DROP CONSTRAINT tickets_status_check');
        DB::statement("ALTER TABLE tickets ADD CONSTRAINT tickets_status_check CHECK (status IN ('open', 'in_progress', 'resolved', 'closed', 'Ditangguhkan'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE tickets DROP CONSTRAINT tickets_status_check');
        DB::statement("ALTER TABLE tickets ADD CONSTRAINT tickets_status_check CHECK (status IN ('open', 'in_progress', 'resolved', 'closed'))");

        Schema::table('tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('resolved_by');
            $table->dropColumn(['resolved_at', 'resolution_notes', 'escalated_to']);
        });
    }
};
