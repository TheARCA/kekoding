<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->uuid('submission_id')->nullable();
            $table->unique(['user_id', 'quiz_id', 'submission_id'], 'quiz_attempt_submission_unique');
        });
    }

    public function down(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->dropUnique('quiz_attempt_submission_unique');
            $table->dropColumn('submission_id');
        });
    }
};
