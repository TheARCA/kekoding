<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chapters', function (Blueprint $table) {
            $table->timestamp('slug_locked_at')->nullable();
        });

        DB::table('chapters')->whereExists(function ($lessons) {
            $lessons->selectRaw('1')->from('lessons')->whereColumn('lessons.chapter_id', 'chapters.id')
                ->whereNotNull('lessons.published_at');
        })->update(['slug_locked_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('chapters', function (Blueprint $table) {
            $table->dropColumn('slug_locked_at');
        });
    }
};
