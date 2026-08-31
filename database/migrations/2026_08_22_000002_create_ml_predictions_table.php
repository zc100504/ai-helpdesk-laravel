<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ml_predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->onDelete('cascade');
            $table->string('predicted_category')->nullable();
            $table->enum('predicted_priority', ['low', 'medium', 'high'])->nullable();
            $table->string('predicted_pic')->nullable();
            $table->float('confidence_category')->nullable();
            $table->float('confidence_priority')->nullable();
            $table->string('admin_category')->nullable();
            $table->string('admin_priority')->nullable();
            $table->string('admin_pic')->nullable();
            $table->enum('status', ['pending', 'approved', 'overridden'])->default('pending');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ml_predictions');
    }
};
