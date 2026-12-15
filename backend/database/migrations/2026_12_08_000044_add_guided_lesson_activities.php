<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', fn (Blueprint $table) => $table->boolean('sequential_learning')->default(false));
        Schema::table('lessons', fn (Blueprint $table) => $table->json('activity')->nullable());
        Schema::create('lesson_activity_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->string('version', 40);
            $table->json('completed_steps');
            $table->timestamps();
            $table->unique(['user_id', 'lesson_id', 'version'], 'lesson_activity_user_version_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_activity_progress');
        Schema::table('lessons', fn (Blueprint $table) => $table->dropColumn('activity'));
        Schema::table('courses', fn (Blueprint $table) => $table->dropColumn('sequential_learning'));
    }
};
