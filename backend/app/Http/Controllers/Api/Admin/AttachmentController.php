<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Resources\AttachmentResource;
use App\Models\Attachment;
use App\Models\Lesson;
use App\Models\MediaAsset;
use App\Services\LearningMedia;
use App\Support\ContentInput;
use App\Support\ContentWrite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class AttachmentController
{
    public function index(Request $request, Lesson $lesson): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request);
        $attachments = $lesson->attachments()->with('media')->paginate($filters['per_page'] ?? 15)->withQueryString();

        return AttachmentResource::collection($attachments);
    }

    public function store(Request $request, Lesson $lesson, LearningMedia $storage): JsonResponse
    {
        $input = $request->validate([
            'file' => ['required_without:media_id', 'prohibits:media_id', ...LearningMedia::uploadRules(required: false)],
            'media_id' => ['nullable', 'integer', Rule::exists('media_assets', 'id')],
            'label' => ['nullable', 'string', 'max:255'],
            'alt_text' => ['prohibited_with:media_id', 'nullable', 'string', 'max:255'],
        ]);

        $attachment = isset($input['media_id'])
            ? $this->attachExisting($lesson, $input)
            : $storage->upload($input['file'], $input, $lesson);

        return (new AttachmentResource($attachment))->response()->setStatusCode($attachment->wasRecentlyCreated ? 201 : 200);
    }

    public function update(Request $request, Attachment $attachment): AttachmentResource
    {
        $input = $request->validate(['label' => ['present', 'nullable', 'string', 'max:255']]);
        $attachment = ContentWrite::transaction(function () use ($attachment, $input) {
            $attachment = Attachment::lockForUpdate()->findOrFail($attachment->id);
            $attachment->update($input);

            return $attachment;
        });

        return new AttachmentResource($attachment->load('media'));
    }

    public function destroy(Attachment $attachment): Response
    {
        ContentWrite::transaction(fn () => $attachment->delete());

        return response()->noContent();
    }

    private function attachExisting(Lesson $lesson, array $input): Attachment
    {
        return ContentWrite::transaction(function () use ($lesson, $input) {
            $media = MediaAsset::lockForUpdate()->findOrFail($input['media_id']);
            abort_if($media->purge_pending, 409, 'Media sedang menunggu penghapusan.');

            return $lesson->attachments()->firstOrCreate(
                ['media_asset_id' => $media->id], ['label' => $input['label'] ?? null]
            )->setRelation('media', $media);
        });
    }
}
