<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('challenge_test_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('challenge_id')->constrained('coding_challenges')->cascadeOnDelete();
            $table->string('label');
            $table->json('arguments');
            $table->json('expected')->nullable();
            $table->boolean('is_public')->default(false);
            $table->unsignedInteger('position')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('challenge_test_cases');
    }
};
