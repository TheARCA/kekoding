<?php

namespace App\Http\Controllers\Api;

use App\Enums\ReferenceType;
use App\Http\Resources\LearningReferenceResource;
use App\Http\Resources\RoadmapResource;
use App\Models\LearningReferenceEntry;
use App\Models\Roadmap;
use App\Support\ContentInput;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LearningContentCatalogController
{
    public function roadmaps(Request $request): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request, ['q' => ['nullable', 'string', 'max:150']]);
        $query = Roadmap::published()->withCount('steps')->orderByDesc('published_at')->orderByDesc('id');
        $this->filterTitle($query, $filters);

        return RoadmapResource::collection($query->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function roadmap(string $roadmapSlug): RoadmapResource
    {
        $roadmap = Roadmap::published()->where('slug', $roadmapSlug)
            ->with(['steps.course' => fn ($course) => $course->published()])->firstOrFail();

        return new RoadmapResource($roadmap);
    }

    public function entries(Request $request, string $referenceType): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request, ['q' => ['nullable', 'string', 'max:150']]);
        $query = LearningReferenceEntry::ofType(ReferenceType::forPath($referenceType))->published()->select([
            'id', 'type', 'title', 'slug', 'description', 'url', 'status', 'published_at', 'seo_title', 'seo_description',
            'og_title', 'og_description', 'og_image_url', 'seo_noindex',
        ])->orderBy('title')->orderBy('id');
        $this->filterTitle($query, $filters);

        return LearningReferenceResource::collection($query->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function entry(string $referenceType, string $referenceSlug): LearningReferenceResource
    {
        $entry = LearningReferenceEntry::ofType(ReferenceType::forPath($referenceType))->published()
            ->where('slug', $referenceSlug)->firstOrFail();

        return new LearningReferenceResource($entry);
    }

    private function filterTitle(Builder $query, array $filters): void
    {
        if (isset($filters['q'])) {
            $query->whereRaw("LOWER(title) LIKE LOWER(?) ESCAPE '!'", [ContentInput::searchPattern($filters['q'])]);
        }
    }
}
