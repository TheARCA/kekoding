<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ai_drafts', function (Blueprint $table) {
            $table->timestamp('applied_at')->nullable();
            $table->string('applied_type', 30)->nullable();
            $table->unsignedBigInteger('applied_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ai_drafts', fn (Blueprint $table) => $table->dropColumn(['applied_at', 'applied_type', 'applied_id']));
    }
};
