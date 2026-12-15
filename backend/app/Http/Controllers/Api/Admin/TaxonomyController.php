<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Resources\TaxonomyResource;
use App\Models\ProgrammingLanguage;
use App\Support\ContentInput;
use App\Support\ContentWrite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

abstract class TaxonomyController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request);
        $items = $this->model()->newQuery()->orderBy('name')->orderBy('id')
            ->paginate($filters['per_page'] ?? 15)->withQueryString();

        return TaxonomyResource::collection($items);
    }

    public function store(Request $request): JsonResponse
    {
        $model = $this->model();
        $model = ContentWrite::transaction(fn () => $model->newQuery()->create($this->input($request, $model)));

        return (new TaxonomyResource($model))->response()->setStatusCode(201);
    }

    public function show(string $id): TaxonomyResource
    {
        return new TaxonomyResource($this->model()->newQuery()->findOrFail($id));
    }

    public function update(Request $request, string $id): TaxonomyResource
    {
        $model = ContentWrite::transaction(function () use ($request, $id) {
            $model = $this->model()->newQuery()->lockForUpdate()->findOrFail($id);
            $model->update($this->input($request, $model));

            return $model;
        });

        return new TaxonomyResource($model);
    }

    public function destroy(string $id): Response
    {
        ContentWrite::transaction(fn () => $this->model()->newQuery()->findOrFail($id)->delete());

        return response()->noContent();
    }

    abstract protected function model(): Model;

    private function input(Request $request, Model $model): array
    {
        $rules = ['description' => ['nullable', 'string', 'max:10000']];
        if ($model instanceof ProgrammingLanguage) {
            $name = Rule::unique('programming_languages', 'name');
            if ($model->exists) {
                $name->ignore($model);
            }
            $rules['name'] = [$name];
        }

        return ContentInput::fields($request, $model, 'name', $rules);
    }
}
