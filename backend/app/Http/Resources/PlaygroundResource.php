<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlaygroundResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'lesson_id' => $this->whenHas('lesson_id'),
            'html' => $this->whenHas('html'),
            'css' => $this->whenHas('css'),
            'javascript' => $this->whenHas('javascript'),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
