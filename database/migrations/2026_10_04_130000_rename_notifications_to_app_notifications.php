<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Free the `notifications` name for Laravel's built-in database
     * notifications. Postgres keeps index/constraint/sequence names on a
     * table rename, so those are renamed too — keeping Laravel's
     * {table}_{column}_{type} convention (e.g. dropForeign(['user_id'])
     * in a later migration looks for app_notifications_user_id_foreign).
     */
    // Object name suffixes after "{table}_" — same suffix on both sides
    private const OBJECTS = [
        'constraint' => ['pkey', 'user_id_foreign', 'ticket_id_foreign'],
        'index'      => ['user_id_is_read_index', 'created_at_index'],
        'sequence'   => ['id_seq'],
    ];

    public function up(): void
    {
        Schema::rename('notifications', 'app_notifications');
        $this->renameObjects('app_notifications', 'notifications', 'app_notifications');
    }

    public function down(): void
    {
        Schema::rename('app_notifications', 'notifications');
        $this->renameObjects('notifications', 'app_notifications', 'notifications');
    }

    private function renameObjects(string $table, string $from, string $to): void
    {
        foreach (self::OBJECTS as $type => $suffixes) {
            foreach ($suffixes as $suffix) {
                $old = "{$from}_{$suffix}";
                $new = "{$to}_{$suffix}";

                // The primary key's index is renamed along with its constraint
                DB::statement(match ($type) {
                    'constraint' => "ALTER TABLE {$table} RENAME CONSTRAINT {$old} TO {$new}",
                    'index'      => "ALTER INDEX {$old} RENAME TO {$new}",
                    'sequence'   => "ALTER SEQUENCE {$old} RENAME TO {$new}",
                });
            }
        }
    }
};
