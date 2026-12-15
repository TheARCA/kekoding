<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoadmapStep extends Model
{
    protected $fillable = ['title', 'description', 'course_id', 'position'];

    protected $attributes = ['position' => 1];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    protected function casts(): array
    {
        return ['course_id' => 'integer', 'position' => 'integer'];
    }
}
