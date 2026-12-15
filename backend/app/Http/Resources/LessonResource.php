<?php

namespace App\Http\Resources;

use App\Support\PageSeo;
use App\Support\PublicPagePath;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class LessonResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'chapter_id' => $this->chapter_id,
            'title' => $this->title,
            'slug' => $this->slug,
            'content' => $this->whenHas('content'),
            'activity' => $this->whenHas('activity', fn () => app(\App\Services\LessonActivities::class)->definition($this->resource)),
            'position' => $this->position,
            'status' => $this->status,
            'published_at' => $this->published_at?->toISOString(),
            'code_examples' => CodeExampleResource::collection($this->whenLoaded('codeExamples')),
            'attachments' => AttachmentResource::collection($this->whenLoaded('attachments')),
            'quizzes' => QuizResource::collection($this->whenLoaded('quizzes')),
            'seo' => $this->whenLoaded('chapter', fn () => PageSeo::metadata($request, $this->resource,
                PublicPagePath::for('lesson', $this->slug, $this->chapter->course->slug, $this->chapter->slug),
                $this->seo_description ?? $this->descriptionFromMarkdown(),
                visible: $this->chapter->course->status === 'published',
            )),
        ];
    }

    private function descriptionFromMarkdown(): string
    {
        $html = Str::markdown((string) $this->content, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return Str::limit(Str::squish($text), 160, '');
    }
}
