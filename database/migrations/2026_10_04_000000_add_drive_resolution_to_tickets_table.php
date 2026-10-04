<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Resolution knowledge base: link to the Drive resolution document
     * (Python /resolve-sync) and when it was ingested into the chatbot KB.
     * Postgres ignores ->after(), so the columns are simply appended.
     */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->string('drive_resolution_link')->nullable();
            $table->string('drive_resolution_file_id')->nullable();
            $table->timestamp('kb_synced_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn([
                'drive_resolution_link',
                'drive_resolution_file_id',
                'kb_synced_at',
            ]);
        });
    }
};
