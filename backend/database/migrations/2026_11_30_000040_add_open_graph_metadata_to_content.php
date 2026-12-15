<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['courses', 'lessons', 'roadmaps', 'learning_references', 'coding_challenges'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('og_title')->nullable();
                $table->string('og_description')->nullable();
                $table->string('og_image_url', 2048)->nullable();
                $table->boolean('seo_noindex')->default(false);
            });
        }

        Schema::table('coding_challenges', function (Blueprint $table) {
            $table->string('seo_title')->nullable();
            $table->string('seo_description')->nullable();
            $table->timestamp('published_at')->nullable();
        });

        DB::table('coding_challenges')->where('status', 'published')
            ->update(['published_at' => DB::raw('COALESCE(updated_at, created_at, CURRENT_TIMESTAMP)')]);
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn(['og_title', 'og_description', 'og_image_url', 'seo_noindex']);
            });
        }

        Schema::table('coding_challenges', function (Blueprint $table) {
            $table->dropColumn(['seo_title', 'seo_description', 'published_at']);
        });
    }
};
