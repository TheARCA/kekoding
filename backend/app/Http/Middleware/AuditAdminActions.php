<?php

namespace App\Http\Middleware;

use App\Models\AdminActivityLog;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AuditAdminActions
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $route = $request->route();
        $name = $route?->getName();
        $status = $response->getStatusCode();
        if (!$name || !str_starts_with($name, 'api.v1.admin.') || !in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            || $status < 200 || $status >= 300 || !$request->user()) {
            return $response;
        }

        $targets = [];
        foreach ($route->parameters() as $key => $value) {
            $targets[$key] = match (true) {
                $value instanceof Model => (string) $value->getKey(),
                $value instanceof \BackedEnum => (string) $value->value,
                default => (string) $value,
            };
        }
        if ($status === 201 && $response instanceof JsonResponse) {
            $id = json_decode((string) $response->getContent(), true)['data']['id'] ?? null;
            if (is_int($id) || is_string($id)) {
                $targets['created_id'] = (string) $id;
            }
        }

        try {
            AdminActivityLog::create([
                'actor_id' => $request->user()->id,
                'action' => substr($name, strlen('api.v1.admin.')),
                'method' => $request->method(),
                'status' => $status,
                'targets' => (object) $targets,
                'created_at' => now(),
            ]);
        } catch (Throwable $exception) {
            // A committed change or completed file operation must not be reported as failed.
            Log::error('Aktivitas admin gagal dicatat.', ['action' => $name, 'error_class' => $exception::class]);
        }

        return $response;
    }
}
