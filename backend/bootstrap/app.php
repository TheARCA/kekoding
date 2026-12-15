<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\AuditAdminActions;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->alias([
            'account.active' => EnsureAccountIsActive::class,
            'account.verified' => App\Http\Middleware\EnsureEmailIsVerified::class,
            'human' => App\Http\Middleware\VerifyHuman::class,
        ]);
        $middleware->api(append: [AuditAdminActions::class]);
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api', 'api/*') ? null : '/');
        $middleware->trimStrings(except: ['content', 'code', 'attempt', 'body', 'starter_code', 'html', 'css', 'javascript', 'activity.starter_html', 'activity.steps.*.example']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['code', 'state', 'client_secret', 'id_token', 'access_token', 'challenge_token', 'verification_token']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api', 'api/*') || $request->expectsJson()
        );

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            if ($request->is('api/v1/auth/*')) $response->headers->set('Cache-Control', 'private, no-store');
            if (!$request->is('api', 'api/*') || !$response instanceof JsonResponse) {
                return $response;
            }

            $status = $response->getStatusCode();
            $body = json_decode((string) $response->getContent(), true);
            $message = match (true) {
                $status >= 500 => 'Terjadi kesalahan pada server.',
                $status === 404 => 'Data atau endpoint tidak tersedia.',
                default => $body['message'] ?? Response::$statusTexts[$status] ?? 'Permintaan gagal.',
            };

            $payload = ['message' => $message];
            if ($status === 422 && isset($body['errors'])) {
                $payload['errors'] = $body['errors'];
            }

            return $response->setData($payload);
        });
    })->create();
