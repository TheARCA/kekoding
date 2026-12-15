<?php

namespace App\Http\Resources;

use App\Support\LearningReference;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookmarkResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->course_id ? 'course' : 'lesson',
            'course' => $this->course ? LearningReference::course($this->course) : null,
            'lesson' => $this->lesson ? LearningReference::lesson($this->lesson) : null,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
