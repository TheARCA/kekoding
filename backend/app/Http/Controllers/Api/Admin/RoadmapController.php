<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Resources\RoadmapResource;
use App\Http\Resources\RoadmapStepResource;
use App\Models\Roadmap;
use App\Models\RoadmapStep;
use App\Support\ContentInput;
use App\Support\ContentWrite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RoadmapController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request, ['status' => ['nullable', Rule::in(['draft', 'published'])]]);
        $query = Roadmap::withCount('steps')->orderByDesc('id');
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return RoadmapResource::collection($query->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function store(Request $request): JsonResponse
    {
        $roadmap = ContentWrite::transaction(fn () => Roadmap::create($this->input($request, new Roadmap)));

        return $this->show($roadmap)->response()->setStatusCode(201);
    }

    public function show(Roadmap $roadmap): RoadmapResource
    {
        return new RoadmapResource($roadmap->load('steps.course'), administrative: true);
    }

    public function update(Request $request, Roadmap $roadmap): RoadmapResource
    {
        $roadmap = ContentWrite::transaction(function () use ($request, $roadmap) {
            $roadmap = Roadmap::lockForUpdate()->findOrFail($roadmap->id);
            $input = $this->input($request, $roadmap);
            ContentWrite::keepSlug($roadmap->slug, $input, $roadmap->published_at !== null);
            $roadmap->update($input);

            return $roadmap;
        });

        return $this->show($roadmap);
    }

    public function destroy(Roadmap $roadmap): Response
    {
        $this->editSteps($roadmap->id, fn (Roadmap $locked) => $locked->delete());

        return response()->noContent();
    }

    public function publish(Roadmap $roadmap): RoadmapResource
    {
        return $this->publication($roadmap, true);
    }

    public function unpublish(Roadmap $roadmap): RoadmapResource
    {
        return $this->publication($roadmap, false);
    }

    public function storeStep(Request $request, Roadmap $roadmap): JsonResponse
    {
        $input = $this->stepInput($request, true);
        $step = $this->editSteps($roadmap->id, fn (Roadmap $locked) => $locked->steps()->create($input));

        return (new RoadmapStepResource($step->load('course'), administrative: true))->response()->setStatusCode(201);
    }

    public function updateStep(Request $request, RoadmapStep $step): RoadmapStepResource
    {
        $input = $this->stepInput($request, false);
        $step = $this->editSteps($step->roadmap_id, function (Roadmap $locked) use ($step, $input) {
            $step = $locked->steps()->findOrFail($step->id);
            $step->update($input);

            return $step;
        });

        return new RoadmapStepResource($step->load('course'), administrative: true);
    }

    public function destroyStep(RoadmapStep $step): Response
    {
        $this->editSteps($step->roadmap_id, fn (Roadmap $locked) => $locked->steps()->findOrFail($step->id)->delete());

        return response()->noContent();
    }

    private function editSteps(int $id, callable $edit): mixed
    {
        return ContentWrite::transaction(function () use ($id, $edit) {
            $roadmap = Roadmap::lockForUpdate()->findOrFail($id);
            abort_unless($roadmap->status === 'draft', 409, 'Tarik publikasi roadmap sebelum mengubah langkah atau menghapusnya.');

            return $edit($roadmap);
        });
    }

    private function publication(Roadmap $roadmap, bool $published): RoadmapResource
    {
        $roadmap = ContentWrite::transaction(function () use ($roadmap, $published) {
            $roadmap = Roadmap::lockForUpdate()->findOrFail($roadmap->id);
            if ($published && !$roadmap->steps()->exists()) {
                throw ValidationException::withMessages(['steps' => ['Tambahkan minimal satu langkah sebelum menerbitkan roadmap.']]);
            }
            $roadmap->status = $published ? 'published' : 'draft';
            if ($published) {
                $roadmap->published_at ??= now();
            }
            $roadmap->save();

            return $roadmap;
        });

        return $this->show($roadmap);
    }

    private function input(Request $request, Roadmap $roadmap): array
    {
        return ContentInput::fields($request, $roadmap, 'title', [
            'description' => ['nullable', 'string', 'max:10000'],
        ] + ContentInput::SEO);
    }

    private function stepInput(Request $request, bool $creating): array
    {
        return $request->validate([
            'title' => [...($creating ? [] : ['sometimes']), 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'course_id' => ['nullable', 'integer', Rule::exists('courses', 'id')],
            'position' => ContentInput::POSITION,
        ]);
    }
}
