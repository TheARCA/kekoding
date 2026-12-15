<?php

namespace App\Http\Controllers\Api\Student;

use App\Models\Roadmap;
use App\Models\RoadmapStep;
use App\Models\User;
use App\Support\ContentWrite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class RoadmapProgressController
{
    public function show(Request $request, Roadmap $roadmap): JsonResponse
    {
        $data = ContentWrite::transaction(function () use ($request, $roadmap) {
            $roadmap = Roadmap::published()->sharedLock()->findOrFail($roadmap->id);

            return $this->progress($request->user(), $roadmap);
        });

        return response()->json(['data' => $data]);
    }

    public function complete(Request $request, Roadmap $roadmap, RoadmapStep $step): JsonResponse
    {
        return response()->json(['data' => $this->change($request->user(), $roadmap, $step, complete: true)]);
    }

    public function reopen(Request $request, Roadmap $roadmap, RoadmapStep $step): Response
    {
        $this->change($request->user(), $roadmap, $step, complete: false);

        return response()->noContent();
    }

    private function progress(User $user, Roadmap $roadmap): array
    {
        $steps = $user->roadmapStepCompletions()->whereHas('step',
            fn (Builder $step) => $step->where('roadmap_id', $roadmap->id))
            ->orderBy('roadmap_step_id')->pluck('roadmap_step_id')->map(fn ($id) => (int) $id)->all();
        $total = $roadmap->steps()->count();
        $completed = count($steps);

        return [
            'roadmap_id' => $roadmap->id,
            'total_steps' => $total,
            'completed_steps' => $completed,
            'completed_step_ids' => $steps,
            'percentage' => $total > 0 ? intdiv($completed * 100, $total) : 0,
            'is_completed' => $total > 0 && $completed === $total,
        ];
    }

    private function change(User $user, Roadmap $roadmap, RoadmapStep $step, bool $complete): ?array
    {
        return ContentWrite::transaction(function () use ($user, $roadmap, $step, $complete) {
            User::lockForUpdate()->findOrFail($user->id);
            $roadmap = Roadmap::published()->sharedLock()->findOrFail($roadmap->id);
            $roadmap->steps()->findOrFail($step->id);

            if ($complete) {
                $user->roadmapStepCompletions()->firstOrCreate(['roadmap_step_id' => $step->id], ['completed_at' => now()]);

                return $this->progress($user, $roadmap);
            }

            $user->roadmapStepCompletions()->where('roadmap_step_id', $step->id)->delete();

            return null;
        });
    }
}
