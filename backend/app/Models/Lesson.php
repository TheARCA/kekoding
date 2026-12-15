<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lesson extends Model
{
    protected $fillable = ['title', 'slug', 'content', 'position', 'seo_title', 'seo_description',
        'og_title', 'og_description', 'og_image_url', 'seo_noindex'];

    protected $attributes = ['position' => 1, 'status' => 'draft'];

    protected function casts(): array
    {
        return ['position' => 'integer', 'published_at' => 'datetime', 'activity' => 'array', 'activity_draft' => 'array', 'activity_revision' => 'integer'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('status'), 'published');
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    public function codeExamples(): HasMany
    {
        return $this->hasMany(CodeExample::class)->orderBy('position')->orderBy('id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class)->orderBy('id');
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class)->orderBy('position')->orderBy('id');
    }
}
