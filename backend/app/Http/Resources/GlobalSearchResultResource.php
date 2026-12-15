<?php

namespace App\Http\Resources;

use App\Support\PublicPagePath;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GlobalSearchResultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'type' => $this->type,
            'id' => (int) $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'path' => PublicPagePath::for($this->type, $this->slug, $this->course_slug, $this->chapter_slug),
        ];
    }
}
