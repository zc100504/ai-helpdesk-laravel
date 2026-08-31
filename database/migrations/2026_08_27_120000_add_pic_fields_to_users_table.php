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
        // users.role is a Postgres CHECK constraint (users_role_check),
        // currently limited to villager/admin — must widen it before any
        // 'pic'/'kepala_desa' row can be inserted, or those inserts fail
        // at the DB layer regardless of application-level validation.
        DB::statement('ALTER TABLE users DROP CONSTRAINT users_role_check');
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('villager', 'admin', 'pic', 'kepala_desa'))");

        Schema::table('users', function (Blueprint $table) {
            $table->enum('department', [
                'Kasi Pelayanan',
                'Kasi Pemerintahan',
                'Kasi Kesejahteraan',
                'Sekretaris Desa',
                'Kepala Desa',
            ])->nullable()->after('role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('department');
        });

        DB::statement('ALTER TABLE users DROP CONSTRAINT users_role_check');
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('villager', 'admin'))");
    }
};
