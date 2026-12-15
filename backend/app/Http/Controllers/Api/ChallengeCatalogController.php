<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\CodingChallengeResource;
use App\Models\CodingChallenge;
use App\Support\ContentInput;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class ChallengeCatalogController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request, [
            'q' => ['nullable', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:255'],
            'difficulty' => ['nullable', Rule::in(ContentInput::DIFFICULTIES)],
        ]);
        $query = CodingChallenge::where('status', 'published')->with('category')
            ->select(['id', 'title', 'slug', 'category_id', 'description', 'difficulty', 'status', 'published_at',
                'seo_title', 'seo_description', 'og_title', 'og_description', 'og_image_url', 'seo_noindex'])->orderByDesc('id');
        if (isset($filters['q'])) {
            $query->whereRaw("LOWER(title) LIKE LOWER(?) ESCAPE '!'", [ContentInput::searchPattern($filters['q'])]);
        }
        if (isset($filters['category'])) {
            $query->whereHas('category', fn (Builder $category) => $category->where('slug', $filters['category']));
        }
        if (isset($filters['difficulty'])) {
            $query->where('difficulty', $filters['difficulty']);
        }

        return CodingChallengeResource::collection($query->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function show(string $challengeSlug): CodingChallengeResource
    {
        $challenge = CodingChallenge::where('status', 'published')->where('slug', $challengeSlug)
            ->with(['category', 'testCases' => fn ($cases) => $cases->where('is_public', true)])->firstOrFail();

        return new CodingChallengeResource($challenge);
    }
}
