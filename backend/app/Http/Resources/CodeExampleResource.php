<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CodeExampleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lesson_id' => $this->lesson_id,
            'programming_language_id' => $this->programming_language_id,
            'title' => $this->title,
            'description' => $this->description,
            'code' => $this->code,
            'position' => $this->position,
            'language' => new TaxonomyResource($this->whenLoaded('language')),
        ];
    }
}
