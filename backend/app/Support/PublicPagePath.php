<?php

namespace App\Support;

use App\Enums\ReferenceType;

class PublicPagePath
{
    public static function for(string $type, string $slug, ?string $course = null, ?string $chapter = null): string
    {
        return match ($type) {
            'course' => '/courses/'.$slug,
            'lesson' => '/courses/'.$course.'/chapters/'.$chapter.'/lessons/'.$slug,
            'challenge' => '/challenges/'.$slug,
            'roadmap' => '/roadmaps/'.$slug,
            default => '/'.ReferenceType::from($type)->path().'/'.$slug,
        };
    }
}
