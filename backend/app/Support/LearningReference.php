<?php

namespace App\Support;

use App\Models\Course;
use App\Models\Lesson;

class LearningReference
{
    public static function course(Course $course): array
    {
        $available = $course->status === 'published';

        return ['id' => $course->id, 'available' => $available] + ($available ? [
            'title' => $course->title,
            'slug' => $course->slug,
            'difficulty' => $course->difficulty,
            'path' => '/courses/'.$course->slug,
        ] : []);
    }

    public static function lesson(Lesson $lesson): array
    {
        $chapter = $lesson->chapter;
        $course = $chapter->course;
        $available = $lesson->status === 'published' && $course->status === 'published';

        return ['id' => $lesson->id, 'available' => $available] + ($available ? [
            'title' => $lesson->title,
            'slug' => $lesson->slug,
            'chapter_id' => $chapter->id,
            'course_id' => $course->id,
            'path' => '/courses/'.$course->slug.'/chapters/'.$chapter->slug.'/lessons/'.$lesson->slug,
        ] : []);
    }
}
