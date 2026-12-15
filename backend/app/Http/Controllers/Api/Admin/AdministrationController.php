<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Resources\AdminActivityResource;
use App\Models\AdminActivityLog;
use App\Support\ContentInput;
use App\Support\PublicationCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class AdministrationController
{
    public function dashboard(Request $request, PublicationCatalog $catalog): JsonResponse
    {
        $users = ['total' => 0, 'student' => 0, 'admin' => 0, 'active' => 0, 'suspended' => 0];
        foreach (DB::table('users')->select('role', 'status')->selectRaw('COUNT(*) AS total')->groupBy('role', 'status')->get() as $group) {
            $users['total'] += (int) $group->total;
            $users[$group->role] += (int) $group->total;
            $users[$group->status] += (int) $group->total;
        }

        $content = array_fill_keys(array_keys(PublicationCatalog::TYPES), ['draft' => 0, 'published' => 0]);
        foreach ($catalog->items()->select('type', 'status')->selectRaw('COUNT(*) AS total')->groupBy('type', 'status')->get() as $group) {
            $content[$group->type][$group->status] = (int) $group->total;
        }

        return response()->json(['data' => [
            'users' => $users,
            'content' => $content,
            'learning' => [
                'enrollments' => DB::table('enrollments')->count(),
                'lesson_completions' => DB::table('lesson_completions')->count(),
                'roadmap_step_completions' => DB::table('roadmap_step_completions')->count(),
                'quiz_attempts' => DB::table('quiz_attempts')->count(),
                'coding_submissions' => DB::table('coding_submissions')->count(),
            ],
            'media' => ['files' => DB::table('media_assets')->where('purge_pending', false)->count()],
            'ai' => ['pending_drafts' => DB::table('ai_drafts')->where('status', 'pending')->count()],
            'recent_activity' => AdminActivityResource::collection($this->activityQuery()->limit(5)->get())->resolve($request),
        ]]);
    }

    public function activity(Request $request): AnonymousResourceCollection
    {
        $filters = ContentInput::filters($request, [
            'actor_id' => ['nullable', 'integer', 'min:1'],
            'action' => ['nullable', 'string', 'max:120'],
        ]);
        $activity = $this->activityQuery();
        foreach (['actor_id', 'action'] as $column) {
            if (isset($filters[$column])) {
                $activity->where($column, $filters[$column]);
            }
        }

        return AdminActivityResource::collection($activity->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    private function activityQuery(): Builder
    {
        return AdminActivityLog::with('actor:id,name')->orderByDesc('id');
    }
}
