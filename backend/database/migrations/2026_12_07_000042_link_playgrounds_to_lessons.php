<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('playgrounds', function (Blueprint $table) {
            $table->foreignId('lesson_id')->nullable()->constrained()->nullOnDelete();
            $table->unique(['user_id', 'lesson_id']);
        });
    }

    public function down(): void
    {
        Schema::table('playgrounds', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'lesson_id']);
            $table->dropConstrainedForeignId('lesson_id');
        });
    }
};
