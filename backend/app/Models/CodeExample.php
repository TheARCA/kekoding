<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CodeExample extends Model
{
    protected $fillable = ['programming_language_id', 'title', 'description', 'code', 'position'];

    protected $attributes = ['position' => 1];

    protected function casts(): array
    {
        return ['programming_language_id' => 'integer', 'position' => 'integer'];
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function language(): BelongsTo
    {
        return $this->belongsTo(ProgrammingLanguage::class, 'programming_language_id');
    }
}
