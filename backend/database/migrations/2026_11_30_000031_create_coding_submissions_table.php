<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coding_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('challenge_id')->constrained('coding_challenges')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->longText('code');
            $table->string('result', 24);
            $table->unsignedTinyInteger('passed_cases');
            $table->unsignedTinyInteger('total_cases');
            $table->json('public_results');
            $table->timestamps();
            $table->index(['user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coding_submissions');
    }
};
