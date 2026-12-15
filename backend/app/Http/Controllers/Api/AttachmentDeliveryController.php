<?php

namespace App\Http\Controllers\Api;

use App\Enums\Permission;
use App\Models\Attachment;
use App\Services\LearningMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentDeliveryController
{
    public function download(Request $request, Attachment $attachment, LearningMedia $storage): StreamedResponse
    {
        $this->authorizeAccess($request, $attachment);

        return $storage->send($attachment->media);
    }

    public function preview(Request $request, Attachment $attachment, LearningMedia $storage): StreamedResponse
    {
        $this->authorizeAccess($request, $attachment);

        return $storage->send($attachment->media, inline: true);
    }

    private function authorizeAccess(Request $request, Attachment $attachment): void
    {
        $isPublished = $attachment->lesson()->published()
            ->whereHas('chapter.course', fn (Builder $course) => $course->published())->exists();

        abort_unless($isPublished || $request->user('sanctum')?->can(Permission::ManageContent->value), 404);
        if ($isPublished) {
            app(\App\Services\LessonAccess::class)->assertOpen($request->user('sanctum'), $attachment->lesson);
        }
    }
}
