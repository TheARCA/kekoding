<?php

namespace App\Http\Resources;

use App\Support\PageSeo;
use App\Support\PublicPagePath;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CodingChallengeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'category_id' => $this->category_id,
            'category' => new TaxonomyResource($this->whenLoaded('category')),
            'language' => 'javascript',
            'description' => $this->description,
            'difficulty' => $this->difficulty,
            'status' => $this->status,
            'published_at' => $this->published_at?->toISOString(),
            'seo' => PageSeo::metadata($request, $this->resource, PublicPagePath::for('challenge', $this->slug)),
            'starter_code' => $this->whenHas('starter_code'),
            'test_cases' => ChallengeTestCaseResource::collection($this->whenLoaded('testCases')),
        ];
    }
}
