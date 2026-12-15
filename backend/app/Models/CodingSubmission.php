<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CodingSubmission extends Model
{
    protected $fillable = ['challenge_id', 'code', 'result', 'passed_cases', 'total_cases', 'public_results'];

    protected function casts(): array
    {
        return ['public_results' => 'array'];
    }

    public function scopeSummary(Builder $query): Builder
    {
        return $query->select(['id', 'challenge_id', 'result', 'passed_cases', 'total_cases', 'created_at']);
    }
}
