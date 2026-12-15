<?php

namespace App\Http\Controllers\Api;

use App\Services\GoogleSignIn;
use App\Services\LoginSession;
use App\Services\PendingEmailVerification;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class GoogleAuthController
{
    public function start(Request $request, GoogleSignIn $google): JsonResponse
    {
        abort_unless(GoogleSignIn::enabled(), 404);
        abort_unless($request->hasSession(), 400, 'Sesi browser belum tersedia. Muat ulang halaman.');
        abort_if(Auth::guard('web')->check(), 409, 'Kamu sudah masuk.');
        $data = $request->validate(['from' => ['nullable', 'string', 'max:2048']]);
        $request->session()->forget(['google.result', 'state', 'code_verifier']);
        $request->session()->put('google.flow', [
            'expires_at' => now()->addMinutes(10)->timestamp,
            'destination' => GoogleSignIn::destination($data['from'] ?? null),
        ]);
        $url = $google->provider($request)->with(['prompt' => 'select_account'])->redirect()->getTargetUrl();
        return response()->json(['data' => ['url' => $url]])->header('Cache-Control', 'private, no-store');
    }

    public function callback(Request $request, GoogleSignIn $google, LoginSession $login, PendingEmailVerification $verification): RedirectResponse
    {
        $flow = $request->session()->pull('google.flow');
        $result = ['error' => 'session_expired'];
        try {
            if (!GoogleSignIn::enabled() || !is_array($flow) || ($flow['expires_at'] ?? 0) <= now()->timestamp) {
                throw new DomainException('session_expired');
            }
            if (Auth::guard('web')->check()) throw new DomainException('already_signed_in');
            if ($request->has('error')) throw new DomainException('cancelled');
            if (!is_string($request->query('code')) || strlen($request->query('code')) > 4096) {
                throw new DomainException('session_expired');
            }
            $identity = $google->provider($request)->user();
            $user = $google->account($identity);
            if (!$user->hasVerifiedEmail()) {
                $sent = false;
                try { $sent = $verification->send($user); }
                catch (HttpExceptionInterface $e) { if ($e->getStatusCode() !== 429) throw $e; }
                $result = ['verification' => $verification->issue($user) + ['email_sent' => $sent]];
            } else {
                // Google already authenticated the account. Only issue the usual
                // browser session; never expose provider tokens or a PAT to React.
                $request->headers->set('X-Kekoding-Client', 'web');
                $login->issue($request, $user);
                $result = ['success' => true, 'destination' => $flow['destination']
                    ?? ($user->role === 'admin' ? '/studio' : '/')];
            }
        } catch (InvalidStateException) {
            $result = ['error' => 'session_expired'];
        } catch (DomainException $e) {
            $result = ['error' => $e->getMessage()];
        } catch (Throwable) {
            // Exception request/response objects may contain a code, secret or
            // provider token. Keep those out of application logs and redirects.
            Log::warning('Google sign-in could not be completed.');
            $result = ['error' => 'provider_unavailable'];
        } finally {
            $request->session()->forget(['state', 'code_verifier']);
        }
        $request->session()->put('google.result', $result);
        return redirect(rtrim(config('app.frontend_url'), '/').'/auth/google/complete')
            ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function result(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->hasSession()
            ? $request->session()->pull('google.result', ['error' => 'session_expired'])
            : ['error' => 'session_expired']]);
    }
}
