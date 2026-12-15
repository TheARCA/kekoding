<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Course extends Model
{
    protected $fillable = ['category_id', 'title', 'slug', 'description', 'difficulty', 'seo_title', 'seo_description',
        'og_title', 'og_description', 'og_image_url', 'seo_noindex', 'sequential_learning', 'thumbnail_url', 'thumbnail_alt'];

    protected $attributes = ['difficulty' => 'beginner', 'status' => 'draft'];

    protected function casts(): array
    {
        return ['category_id' => 'integer', 'published_at' => 'datetime', 'sequential_learning' => 'boolean'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('status'), 'published');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class)->orderBy('position')->orderBy('id');
    }

    public function lessons(): HasManyThrough
    {
        return $this->hasManyThrough(Lesson::class, Chapter::class);
    }

    public function languages(): BelongsToMany
    {
        return $this->belongsToMany(ProgrammingLanguage::class, 'course_languages')->orderBy('programming_languages.name')->orderBy('programming_languages.id');
    }

    public function prerequisites(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'course_prerequisites', 'course_id', 'prerequisite_id')->orderBy('courses.title')->orderBy('courses.id');
    }
}
