<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class QuizAttempt extends Model
{
    protected $fillable = ['quiz_id', 'score', 'max_score', 'percentage', 'passed', 'review', 'submission_id'];

    protected function casts(): array
    {
        return ['passed' => 'boolean', 'review' => 'array'];
    }

    public function scopeSummary(Builder $query): Builder
    {
        return $query->select(['id', 'quiz_id', 'score', 'max_score', 'percentage', 'passed', 'created_at']);
    }
}
