<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Resources\MediaResource;
use App\Models\MediaAsset;
use App\Services\LearningMedia;
use App\Support\ContentInput;
use App\Support\ContentWrite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request, [
            'q' => ['nullable', 'string', 'max:150'],
            'type' => ['nullable', Rule::in(['image', 'document'])],
        ]);
        $query = MediaAsset::withCount('attachments')->orderByDesc('id');
        if (isset($filters['q'])) {
            $pattern = ContentInput::searchPattern($filters['q']);
            $query->where(fn ($assets) => $assets->whereRaw("LOWER(original_name) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                ->orWhereRaw("LOWER(label) LIKE LOWER(?) ESCAPE '!'", [$pattern]));
        }
        match ($filters['type'] ?? null) {
            'image' => $query->whereIn('mime_type', MediaAsset::IMAGE_TYPES),
            'document' => $query->whereNotIn('mime_type', MediaAsset::IMAGE_TYPES),
            default => null,
        };

        return MediaResource::collection($query->paginate($filters['per_page'] ?? 15)->withQueryString())
            ->additional(['capabilities' => ['max_upload_bytes' => config('media.max_upload_kib') * 1024]]);
    }

    public function store(Request $request, LearningMedia $storage): JsonResponse
    {
        $input = $request->validate([
            'file' => LearningMedia::uploadRules(required: true),
            'label' => ['nullable', 'string', 'max:255'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'upload_id' => ['nullable', 'uuid'],
        ]);
        $existing = isset($input['upload_id']) ? MediaAsset::where('upload_id', $input['upload_id'])->first() : null;
        if ($existing) return (new MediaResource($existing->loadCount('attachments')))->response();
        try {
            $media = $storage->upload($input['file'], $input);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $error) {
            $existing = isset($input['upload_id']) && $error->getStatusCode() === 409 ? MediaAsset::where('upload_id', $input['upload_id'])->first() : null;
            if (!$existing) throw $error;
            return (new MediaResource($existing->loadCount('attachments')))->response();
        }

        return (new MediaResource($media->loadCount('attachments')))->response()->setStatusCode(201);
    }

    public function show(MediaAsset $media): MediaResource
    {
        return new MediaResource($media->loadCount('attachments'));
    }

    public function update(Request $request, MediaAsset $media, LearningMedia $storage): MediaResource
    {
        $input = $request->validate([
            'label' => ['nullable', 'string', 'max:255'],
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);
        $media = ContentWrite::transaction(function () use ($media, $input, $storage) {
            $media = MediaAsset::lockForUpdate()->findOrFail($media->id);
            abort_if($media->purge_pending, 409, 'Media sedang menunggu penghapusan.');
            $storage->checkAltText($media->isImage(), $input);
            $media->update($input);

            return $media;
        });

        return $this->show($media);
    }

    public function download(MediaAsset $media, LearningMedia $storage): StreamedResponse
    {
        return $storage->send($media);
    }

    public function preview(MediaAsset $media, LearningMedia $storage): StreamedResponse
    {
        return $storage->send($media, inline: true);
    }

    public function destroy(MediaAsset $media, LearningMedia $storage): Response
    {
        $storage->purge($media);

        return response()->noContent();
    }
}
