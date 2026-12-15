<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChallengeTestCase extends Model
{
    protected $fillable = ['label', 'arguments', 'expected', 'is_public', 'position'];

    protected $attributes = ['is_public' => false, 'position' => 1];

    protected function casts(): array
    {
        return ['arguments' => 'object', 'expected' => 'object', 'is_public' => 'boolean', 'position' => 'integer'];
    }

    public function challenge(): BelongsTo
    {
        return $this->belongsTo(CodingChallenge::class, 'challenge_id');
    }
}
