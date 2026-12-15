<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->json('activity_draft')->nullable();
            $table->unsignedInteger('activity_revision')->default(0);
        });
        Schema::create('lesson_activity_releases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->string('version', 40);
            $table->string('previous_version', 40)->nullable();
            $table->json('definition');
            $table->json('retained_step_ids');
            $table->timestamps();
            $table->unique(['lesson_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_activity_releases');
        Schema::table('lessons', function (Blueprint $table) {
            $table->dropColumn(['activity_draft', 'activity_revision']);
        });
    }
};
