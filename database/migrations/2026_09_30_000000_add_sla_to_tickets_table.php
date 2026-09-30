<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * SLA tracking. Resolution time reuses the existing tickets.resolved_at
     * (set by both PIC resolve paths), so only the deadline and the
     * breach flag are new.
     */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->timestamp('sla_deadline')->nullable()->index();
            $table->boolean('sla_breached')->default(false);
        });

        // Backfill existing tickets. Hours are a snapshot of
        // SlaService::SLA_HOURS at the time of this migration; priority
        // is the admin override if any, else the ML prediction, else sedang.
        DB::statement("
            UPDATE tickets t
            SET sla_deadline = t.created_at + INTERVAL '1 hour' * (
                CASE (
                    SELECT COALESCE(mp.admin_priority, mp.predicted_priority::text)
                    FROM ml_predictions mp
                    WHERE mp.ticket_id = t.id
                    LIMIT 1
                )
                    WHEN 'darurat' THEN 24
                    WHEN 'tinggi'  THEN 72
                    WHEN 'rendah'  THEN 336
                    ELSE 168
                END
            )
            WHERE t.sla_deadline IS NULL
        ");

        DB::statement("
            UPDATE tickets
            SET sla_breached = (resolved_at > sla_deadline)
            WHERE status IN ('resolved', 'closed')
              AND resolved_at IS NOT NULL
        ");
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['sla_deadline']);
            $table->dropColumn(['sla_deadline', 'sla_breached']);
        });
    }
};
