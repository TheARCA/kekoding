<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CodingChallenge extends Model
{
    protected $fillable = ['category_id', 'title', 'slug', 'description', 'starter_code', 'difficulty', 'seo_title',
        'seo_description', 'og_title', 'og_description', 'og_image_url', 'seo_noindex'];

    protected $attributes = ['difficulty' => 'beginner', 'status' => 'draft'];

    protected function casts(): array
    {
        return ['category_id' => 'integer', 'published_at' => 'datetime'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function testCases(): HasMany
    {
        return $this->hasMany(ChallengeTestCase::class, 'challenge_id')->orderBy('position')->orderBy('id');
    }
}
