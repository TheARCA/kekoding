<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class PublicationCatalog
{
    public const TYPES = [
        'course' => 'courses', 'lesson' => 'lessons', 'quiz' => 'quizzes', 'challenge' => 'coding_challenges',
        'roadmap' => 'roadmaps', 'resource' => 'learning_references', 'cheatsheet' => 'learning_references',
        'glossary' => 'learning_references',
    ];

    public function items(?string $type = null): Builder
    {
        $types = $type === null ? array_keys(self::TYPES) : [$type];
        $items = $this->source(array_shift($types));
        foreach ($types as $type) {
            $items->unionAll($this->source($type));
        }

        return DB::query()->fromSub($items, 'publications');
    }

    private function source(string $type): Builder
    {
        $query = DB::table(self::TYPES[$type], 'entry')->select([
            'entry.id', 'entry.title', 'entry.status', 'entry.updated_at',
        ])->selectRaw('? AS type', [$type]);

        if ($type === 'quiz') {
            $query->join('lessons', 'lessons.id', '=', 'entry.lesson_id');
            $query->selectRaw('NULL AS slug, NULL AS published_at, 1 AS seo_noindex');
        } else {
            $query->addSelect(['entry.slug', 'entry.published_at', 'entry.seo_noindex']);
        }

        if ($type === 'lesson' || $type === 'quiz') {
            $lesson = $type === 'lesson' ? 'entry' : 'lessons';
            $query->join('chapters', 'chapters.id', '=', $lesson.'.chapter_id')
                ->join('courses', 'courses.id', '=', 'chapters.course_id')
                ->addSelect(['courses.slug AS course_slug', 'chapters.slug AS chapter_slug'])
                ->selectRaw("CASE WHEN courses.status = 'published' AND $lesson.status = 'published' THEN 1 ELSE 0 END AS parents_visible");
        } else {
            $query->selectRaw('NULL AS course_slug, NULL AS chapter_slug, 1 AS parents_visible');
        }

        if (self::TYPES[$type] === 'learning_references') {
            $query->where('entry.type', $type);
        }

        return $query;
    }
}
