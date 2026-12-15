<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $fillable = ['site_name', 'tagline', 'description', 'canonical_base_url', 'default_og_image_url', 'indexing_enabled'];

    public const DEFAULTS = [
        'site_name' => 'Kekoding',
        'tagline' => 'Belajar. Ngoding. Berkembang.',
        'description' => 'Platform belajar pemrograman untuk pelajar dan pengembang pemula.',
        'canonical_base_url' => null,
        'default_og_image_url' => null,
        'indexing_enabled' => true,
    ];

    protected function casts(): array
    {
        return ['indexing_enabled' => 'boolean'];
    }

    public static function current(): self
    {
        return self::find(1) ?? new self(self::DEFAULTS);
    }

    public function canonicalBase(): string
    {
        return rtrim($this->canonical_base_url ?? config('app.frontend_url'), '/');
    }
}
