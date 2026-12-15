<?php

namespace App\Http\Resources;

use App\Support\PublicPagePath;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class PublicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'type' => $this->type,
            'title' => $this->title,
            'slug' => $this->slug,
            'status' => $this->status,
            'is_visible' => $this->status === 'published' && (bool) $this->parents_visible,
            'path' => $this->slug === null ? null : PublicPagePath::for($this->type, $this->slug, $this->course_slug, $this->chapter_slug),
            'published_at' => $this->published_at ? Carbon::parse($this->published_at)->toISOString() : null,
            'updated_at' => $this->updated_at ? Carbon::parse($this->updated_at)->toISOString() : null,
        ];
    }
}
