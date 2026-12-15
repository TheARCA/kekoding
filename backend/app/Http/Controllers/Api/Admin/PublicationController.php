<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Resources\PublicationResource;
use App\Support\ContentInput;
use App\Support\PublicationCatalog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class PublicationController
{
    public function __invoke(Request $request, PublicationCatalog $catalog): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request, [
            'type' => ['nullable', Rule::in(array_keys(PublicationCatalog::TYPES))],
            'status' => ['nullable', Rule::in(['draft', 'published'])],
            'q' => ['nullable', 'string', 'max:150'],
        ]);
        $items = $catalog->items($filters['type'] ?? null);
        if (isset($filters['status'])) {
            $items->where('status', $filters['status']);
        }
        if (isset($filters['q'])) {
            $items->whereRaw("LOWER(title) LIKE LOWER(?) ESCAPE '!'", [ContentInput::searchPattern($filters['q'])]);
        }

        return PublicationResource::collection($items->orderByDesc('updated_at')->orderBy('type')->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15)->withQueryString());
    }
}
