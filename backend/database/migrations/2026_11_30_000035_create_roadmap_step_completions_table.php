<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roadmap_step_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('roadmap_step_id')->constrained()->restrictOnDelete();
            $table->timestamp('completed_at');
            $table->unique(['user_id', 'roadmap_step_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roadmap_step_completions');
    }
};
