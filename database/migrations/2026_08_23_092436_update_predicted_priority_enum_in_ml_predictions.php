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
        DB::statement("ALTER TABLE ml_predictions
            DROP COLUMN IF EXISTS predicted_priority");
        DB::statement("ALTER TABLE ml_predictions
            ADD COLUMN predicted_priority
            VARCHAR(10) CHECK (predicted_priority IN
            ('darurat','tinggi','sedang','rendah'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE ml_predictions
            DROP COLUMN IF EXISTS predicted_priority");
        DB::statement("ALTER TABLE ml_predictions
            ADD COLUMN predicted_priority
            VARCHAR(10) CHECK (predicted_priority IN
            ('low','medium','high'))");
    }
};
