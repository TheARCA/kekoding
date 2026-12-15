<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->restrictOnDelete();
            $table->foreignId('lesson_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('type', 32);
            $table->timestamp('occurred_at');
            $table->index(['enrollment_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_activities');
    }
};
