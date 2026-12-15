<?php

namespace App\Http\Resources;

use App\Support\LearningReference;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoadmapStepResource extends JsonResource
{
    public function __construct($resource, private bool $administrative = false)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'position' => $this->position,
            'course_id' => $this->when($this->administrative, $this->course_id),
            'course' => $this->whenLoaded('course', fn () => $this->administrative
                ? $this->course->only(['id', 'title', 'slug', 'status'])
                : LearningReference::course($this->course)),
        ];
    }
}
