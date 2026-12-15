<?php

namespace App\Http\Resources;

use App\Support\PageSeo;
use App\Support\PublicPagePath;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'thumbnail_url' => $this->thumbnail_url,
            'thumbnail_alt' => $this->thumbnail_alt,
            'difficulty' => $this->difficulty,
            'sequential_learning' => (bool) $this->sequential_learning,
            'status' => $this->status,
            'published_at' => $this->published_at?->toISOString(),
            'category' => new TaxonomyResource($this->whenLoaded('category')),
            'languages' => TaxonomyResource::collection($this->whenLoaded('languages')),
            'prerequisites' => self::collection($this->whenLoaded('prerequisites')),
            'chapters' => ChapterResource::collection($this->whenLoaded('chapters')),
            'seo' => PageSeo::metadata($request, $this->resource, PublicPagePath::for('course', $this->slug)),
        ];
    }
}
