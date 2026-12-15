<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoadmapStepCompletion extends Model
{
    public $timestamps = false;

    protected $fillable = ['roadmap_step_id', 'completed_at'];

    public function step(): BelongsTo
    {
        return $this->belongsTo(RoadmapStep::class, 'roadmap_step_id');
    }

    protected function casts(): array
    {
        return ['roadmap_step_id' => 'integer', 'completed_at' => 'datetime'];
    }
}
