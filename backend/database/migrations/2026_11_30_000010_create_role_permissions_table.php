<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_permissions', function (Blueprint $table) {
            $table->string('role', 16);
            $table->string('permission', 64);
            $table->primary(['role', 'permission']);
        });

        DB::table('role_permissions')->insert([
            ['role' => 'student', 'permission' => 'learning.access'],
            ['role' => 'admin', 'permission' => 'content.manage'],
            ['role' => 'admin', 'permission' => 'ai.generate'],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
    }
};
