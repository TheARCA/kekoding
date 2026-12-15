<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\GlobalSearchResultResource;
use App\Support\ContentInput;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class GlobalSearchController
{
    private const SOURCES = [
        'course' => ['courses', ['description']],
        'lesson' => ['lessons', ['content']],
        'challenge' => ['coding_challenges', ['description']],
        'roadmap' => ['roadmaps', ['description']],
        'resource' => ['learning_references', ['description', 'content']],
        'cheatsheet' => ['learning_references', ['description', 'content']],
        'glossary' => ['learning_references', ['description', 'content']],
    ];

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request, [
            'q' => ['required', 'string', 'max:150'],
            'type' => ['nullable', Rule::in(array_keys(self::SOURCES))],
        ]);
        $pattern = ContentInput::searchPattern($filters['q']);
        $types = isset($filters['type']) ? [$filters['type']] : array_keys(self::SOURCES);
        $query = $this->matches(array_shift($types), $pattern);
        foreach ($types as $type) {
            $query->unionAll($this->matches($type, $pattern));
        }

        $results = DB::query()->fromSub($query, 'search_results')
            ->orderBy('match_rank')->orderBy('title')->orderBy('type')->orderBy('id')
            ->paginate($filters['per_page'] ?? 15)->withQueryString();

        return GlobalSearchResultResource::collection($results);
    }

    private function matches(string $type, string $pattern): Builder
    {
        [$table, $textFields] = self::SOURCES[$type];
        $query = DB::table($table)->where($table.'.status', 'published')->select([$table.'.id', $table.'.title', $table.'.slug'])
            ->selectRaw('? as type', [$type])
            ->selectRaw("CASE WHEN LOWER($table.title) LIKE LOWER(?) ESCAPE '!' THEN 0 ELSE 1 END as match_rank", [$pattern]);

        if ($type === 'lesson') {
            $query->join('chapters', 'chapters.id', '=', 'lessons.chapter_id')->join('courses', 'courses.id', '=', 'chapters.course_id')
                ->where('courses.status', 'published')->addSelect(['courses.slug as course_slug', 'chapters.slug as chapter_slug']);
        } else {
            $query->selectRaw('NULL as course_slug, NULL as chapter_slug');
        }
        if ($table === 'learning_references') {
            $query->where('type', $type);
        }

        return $query->where(function (Builder $matches) use ($table, $textFields, $pattern) {
            $matches->whereRaw("LOWER($table.title) LIKE LOWER(?) ESCAPE '!'", [$pattern]);
            foreach ($textFields as $field) {
                $matches->orWhereRaw("LOWER($table.$field) LIKE LOWER(?) ESCAPE '!'", [$pattern]);
            }
        });
    }
}
