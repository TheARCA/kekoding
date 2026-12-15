<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('attachments')->whereNull('media_asset_id')->chunkById(100, function ($attachments) {
            DB::transaction(function () use ($attachments) {
                foreach ($attachments as $attachment) {
                    $mediaId = DB::table('media_assets')->where('disk', $attachment->disk)
                        ->where('path', $attachment->path)->value('id');

                    $mediaId ??= DB::table('media_assets')->insertGetId([
                        'label' => $attachment->label,
                        'original_name' => $attachment->original_name,
                        'disk' => $attachment->disk,
                        'path' => $attachment->path,
                        'mime_type' => $attachment->mime_type,
                        'size_bytes' => $attachment->size_bytes,
                        'created_at' => $attachment->created_at,
                        'updated_at' => $attachment->updated_at,
                    ]);

                    DB::table('attachments')->where('id', $attachment->id)->update(['media_asset_id' => $mediaId]);
                }
            });
        });

        Schema::table('attachments', function (Blueprint $table) {
            $table->unsignedBigInteger('media_asset_id')->nullable(false)->change();
            $table->dropColumn(['original_name', 'disk', 'path', 'mime_type', 'size_bytes']);
        });
    }

    public function down(): void
    {
        Schema::table('attachments', function (Blueprint $table) {
            $table->string('original_name')->nullable();
            $table->string('disk')->nullable();
            $table->string('path')->nullable();
            $table->string('mime_type', 127)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
        });

        DB::table('attachments')->join('media_assets', 'media_assets.id', '=', 'attachments.media_asset_id')
            ->select('attachments.id', 'media_assets.original_name', 'media_assets.disk', 'media_assets.path',
                'media_assets.mime_type', 'media_assets.size_bytes')
            ->chunkById(100, function ($attachments) {
                foreach ($attachments as $attachment) {
                    $data = (array) $attachment;
                    unset($data['id']);
                    DB::table('attachments')->where('id', $attachment->id)->update($data);
                }
            }, 'attachments.id', 'id');

        Schema::table('attachments', function (Blueprint $table) {
            $table->string('original_name')->nullable(false)->change();
            $table->string('disk')->nullable(false)->change();
            $table->string('path')->nullable(false)->change();
            $table->string('mime_type', 127)->nullable(false)->change();
            $table->unsignedBigInteger('size_bytes')->nullable(false)->change();
            $table->unsignedBigInteger('media_asset_id')->nullable()->change();
        });
    }
};
