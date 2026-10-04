<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Forgot password tokens for the phone-OR-email login. Custom name so it
     * doesn't clash with Laravel's built-in password_reset_tokens (email only).
     * One active token per identifier; the token itself is stored hashed.
     */
    public function up(): void
    {
        Schema::create('password_reset_tokens_custom', function (Blueprint $table) {
            $table->string('identifier');
            $table->string('token');
            $table->string('type');
            $table->timestamp('expires_at');
            $table->timestamp('created_at')->useCurrent();
            $table->primary('identifier');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens_custom');
    }
};
