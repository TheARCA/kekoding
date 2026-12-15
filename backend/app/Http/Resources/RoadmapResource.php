<?php

namespace App\Http\Resources;

use App\Support\PageSeo;
use App\Support\PublicPagePath;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoadmapResource extends JsonResource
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
            'slug' => $this->slug,
            'description' => $this->description,
            'status' => $this->status,
            'published_at' => $this->published_at?->toISOString(),
            'steps_count' => $this->whenCounted('steps'),
            'steps' => $this->whenLoaded('steps', fn () => $this->steps->map(
                fn ($step) => new RoadmapStepResource($step, $this->administrative)
            )),
            'seo' => PageSeo::metadata($request, $this->resource, PublicPagePath::for('roadmap', $this->slug)),
        ];
    }
}
