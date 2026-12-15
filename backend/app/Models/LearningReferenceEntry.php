<?php

namespace App\Models;

use App\Enums\ReferenceType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class LearningReferenceEntry extends Model
{
    protected $table = 'learning_references';

    protected $fillable = ['title', 'slug', 'description', 'url', 'content', 'seo_title', 'seo_description',
        'og_title', 'og_description', 'og_image_url', 'seo_noindex'];

    protected $attributes = ['status' => 'draft'];

    protected function casts(): array
    {
        return ['type' => ReferenceType::class, 'published_at' => 'datetime'];
    }

    public function scopeOfType(Builder $query, ReferenceType $type): Builder
    {
        return $query->where('type', $type->value);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }
}
