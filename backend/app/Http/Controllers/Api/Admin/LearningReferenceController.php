<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\ReferenceType;
use App\Http\Resources\LearningReferenceResource;
use App\Models\LearningReferenceEntry;
use App\Support\ContentInput;
use App\Support\ContentWrite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LearningReferenceController
{
    public function index(Request $request, string $referenceType): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request, ['status' => ['nullable', Rule::in(['draft', 'published'])]]);
        $query = $this->entries($referenceType)->orderByDesc('id')->select([
            'id', 'type', 'title', 'slug', 'description', 'url', 'status', 'published_at', 'seo_title', 'seo_description',
            'og_title', 'og_description', 'og_image_url', 'seo_noindex',
        ]);
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return LearningReferenceResource::collection($query->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function store(Request $request, string $referenceType): JsonResponse
    {
        $entry = new LearningReferenceEntry;
        $entry->type = ReferenceType::forPath($referenceType);
        ContentWrite::transaction(function () use ($request, $entry) {
            $entry->fill($this->input($request, $entry))->save();
        });

        return (new LearningReferenceResource($entry))->response()->setStatusCode(201);
    }

    public function show(string $referenceType, string $entry): LearningReferenceResource
    {
        return new LearningReferenceResource($this->entries($referenceType)->findOrFail($entry));
    }

    public function update(Request $request, string $referenceType, string $entry): LearningReferenceResource
    {
        $entry = ContentWrite::transaction(function () use ($request, $referenceType, $entry) {
            $entry = $this->entries($referenceType)->lockForUpdate()->findOrFail($entry);
            $input = $this->input($request, $entry);
            ContentWrite::keepSlug($entry->slug, $input, $entry->published_at !== null);
            $entry->fill($input);
            if ($entry->status === 'published') {
                $this->requirePublishedContent($entry);
            }
            $entry->save();

            return $entry;
        });

        return new LearningReferenceResource($entry);
    }

    public function destroy(string $referenceType, string $entry): Response
    {
        ContentWrite::transaction(function () use ($referenceType, $entry) {
            $entry = $this->entries($referenceType)->lockForUpdate()->findOrFail($entry);
            abort_unless($entry->status === 'draft', 409, 'Tarik publikasi entri sebelum menghapusnya.');
            $entry->delete();
        });

        return response()->noContent();
    }

    public function publish(string $referenceType, string $entry): LearningReferenceResource
    {
        return $this->publication($referenceType, $entry, true);
    }

    public function unpublish(string $referenceType, string $entry): LearningReferenceResource
    {
        return $this->publication($referenceType, $entry, false);
    }

    private function entries(string $path): Builder
    {
        return LearningReferenceEntry::ofType(ReferenceType::forPath($path));
    }

    private function publication(string $type, string $id, bool $published): LearningReferenceResource
    {
        $entry = ContentWrite::transaction(function () use ($type, $id, $published) {
            $entry = $this->entries($type)->lockForUpdate()->findOrFail($id);
            if ($published) {
                $this->requirePublishedContent($entry);
                $entry->published_at ??= now();
            }
            $entry->status = $published ? 'published' : 'draft';
            $entry->save();

            return $entry;
        });

        return new LearningReferenceResource($entry);
    }

    private function input(Request $request, LearningReferenceEntry $entry): array
    {
        $urlRules = $entry->type === ReferenceType::Resource ? ['nullable', 'string', 'max:2048', 'url:http,https'] : ['prohibited'];

        return ContentInput::fields($request, $entry, 'title', [
            'description' => ['nullable', 'string', 'max:10000'],
            'content' => ['nullable', 'string', 'max:100000'],
            'url' => $urlRules,
        ] + ContentInput::SEO, ['type' => $entry->type->value]);
    }

    private function requirePublishedContent(LearningReferenceEntry $entry): void
    {
        $field = $entry->type === ReferenceType::Resource ? 'url' : 'content';
        if (blank($entry->{$field})) {
            throw ValidationException::withMessages([$field => ['Isi field ini sebelum menerbitkan entri.']]);
        }
    }
}
