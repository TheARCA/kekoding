<?php

namespace App\Models;

use App\Enums\AiTask;
use Illuminate\Database\Eloquent\Model;

class AiDraft extends Model
{
    protected $fillable = ['task', 'target_type', 'target_id', 'language_id', 'content', 'created_by'];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return ['task' => AiTask::class, 'content' => 'object', 'reviewed_at' => 'datetime'];
    }
}
