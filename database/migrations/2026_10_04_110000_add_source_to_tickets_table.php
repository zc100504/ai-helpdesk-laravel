<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Walk-in tickets: where a ticket came from (online chat form vs an
     * admin entering it for a villager at the office) and which admin
     * created it. Postgres ignores ->after(), so the columns are appended.
     */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->string('source')->default('online');
            $table->foreignId('created_by_admin')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by_admin');
            $table->dropColumn('source');
        });
    }
};
