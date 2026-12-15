<?php

namespace App\Http\Resources;

use App\Support\LearningReference;
use App\Services\StudentLearning;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnrollmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'course' => LearningReference::course($this->course),
            'progress' => StudentLearning::progress($this->resource),
            'enrolled_at' => $this->created_at?->toISOString(),
            'last_activity_at' => ($this->last_activity_at ?? $this->created_at)?->toISOString(),
            'last_lesson_id' => $this->last_lesson_id === null ? null : (int) $this->last_lesson_id,
            'completed_lesson_ids' => $this->whenHas('completed_lesson_ids'),
            'lesson_requirements' => $this->whenHas('lesson_requirements'),
        ];
    }
}
