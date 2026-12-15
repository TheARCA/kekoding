<?php

namespace App\Http\Resources;

use App\Enums\ReferenceType;
use App\Support\PageSeo;
use App\Support\PublicPagePath;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LearningReferenceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'content' => $this->whenHas('content'),
            'url' => $this->when($this->type === ReferenceType::Resource, $this->url),
            'status' => $this->status,
            'published_at' => $this->published_at?->toISOString(),
            'seo' => PageSeo::metadata($request, $this->resource, PublicPagePath::for($this->type->value, $this->slug)),
        ];
    }
}
