<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgrammingLanguage extends Model
{
    protected $fillable = ['name', 'slug', 'description'];

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_languages');
    }

    public function codeExamples(): HasMany
    {
        return $this->hasMany(CodeExample::class);
    }
}
