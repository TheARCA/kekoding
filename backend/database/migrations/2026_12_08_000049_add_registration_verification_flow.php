<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Existing accounts never receive an OTP exemption implicitly.
            $table->boolean('first_login_without_otp')->default(false);
            $table->timestamp('first_login_at')->nullable();
        });
        Schema::create('email_verification_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->index()->constrained()->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_verification_requests');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['first_login_without_otp', 'first_login_at']));
    }
};
