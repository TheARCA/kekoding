<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MediaAsset extends Model
{
    public const IMAGE_TYPES = ['image/png', 'image/jpeg'];

    protected $fillable = [
        'label', 'alt_text', 'original_name', 'disk', 'path', 'mime_type', 'size_bytes', 'width', 'height', 'upload_id',
    ];

    protected $attributes = ['purge_pending' => false];

    protected function casts(): array
    {
        return ['size_bytes' => 'integer', 'width' => 'integer', 'height' => 'integer', 'purge_pending' => 'boolean'];
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    public function isImage(): bool
    {
        return in_array($this->mime_type, self::IMAGE_TYPES, true);
    }
}
