<?php

namespace App\Http\Resources;

use App\Support\LearningReference;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LearningActivityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'occurred_at' => $this->occurred_at?->toISOString(),
            'course' => LearningReference::course($this->enrollment->course),
            'lesson' => $this->lesson ? LearningReference::lesson($this->lesson) : null,
        ];
    }
}
