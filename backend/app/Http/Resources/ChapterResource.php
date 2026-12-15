<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChapterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'course_id' => $this->course_id,
            'title' => $this->title,
            'slug' => $this->slug,
            'position' => $this->position,
            'slug_locked' => $this->when($request->is('api/v1/admin/*'), $this->slug_locked_at !== null),
            'lessons' => LessonResource::collection($this->whenLoaded('lessons')),
            'quizzes' => QuizResource::collection($this->whenLoaded('quizzes')),
        ];
    }
}
