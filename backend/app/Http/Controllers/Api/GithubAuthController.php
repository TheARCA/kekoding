<?php

namespace App\Http\Controllers\Api;

use App\Services\GithubSignIn;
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

class GithubAuthController
{
    public function start(Request $request, GithubSignIn $github): JsonResponse
    {
        abort_unless(GithubSignIn::enabled(), 404);
        abort_unless($request->hasSession(), 400, 'Sesi browser belum tersedia.');
        $data = $request->validate(['from' => ['nullable', 'string', 'max:2048'], 'link' => ['sometimes', 'boolean']]);
        $link = $data['link'] ?? false;
        $user = Auth::guard('web')->user();
        if ($link) abort_unless($user && $user->status === 'active' && $user->hasVerifiedEmail(), 403);
        else abort_if($user, 409, 'Kamu sudah masuk.');
        $request->session()->forget(['github.result', 'github.state', 'github.verifier']);
        $request->session()->put('github.flow', ['expires_at' => now()->addMinutes(10)->timestamp,
            'link_user_id' => $link ? $user->id : null,
            'destination' => $link ? '/profile#account-security' : GoogleSignIn::destination($data['from'] ?? null)]);
        $url = $github->provider($request)->redirect()->getTargetUrl();
        return response()->json(['data' => ['url' => $url]])->header('Cache-Control', 'private, no-store');
    }

    public function callback(Request $request, GithubSignIn $github, LoginSession $login, PendingEmailVerification $verification): RedirectResponse
    {
        $flow = $request->session()->pull('github.flow');
        try {
            if (!GithubSignIn::enabled() || !is_array($flow) || ($flow['expires_at'] ?? 0) <= now()->timestamp) throw new DomainException('session_expired');
            $current = Auth::guard('web')->user();
            $linkId = $flow['link_user_id'] ?? null;
            if ($linkId && (!$current || $current->id !== $linkId)) throw new DomainException('session_expired');
            if (!$linkId && $current) throw new DomainException('already_signed_in');
            if ($request->has('error')) throw new DomainException('cancelled');
            if (!is_string($request->query('code')) || strlen($request->query('code')) > 4096) throw new DomainException('session_expired');
            $user = $github->account($github->provider($request)->user(), $linkId ? $current : null);
            if (!$user->hasVerifiedEmail()) {
                $sent = false;
                try { $sent = $verification->send($user); }
                catch (HttpExceptionInterface $e) { if ($e->getStatusCode() !== 429) throw $e; }
                $result = ['verification' => $verification->issue($user) + ['email_sent' => $sent]];
            } else {
                $request->headers->set('X-Kekoding-Client', 'web');
                $login->issue($request, $user);
                $result = ['success' => true, 'destination' => $flow['destination'] ?? ($user->role === 'admin' ? '/studio' : '/')];
            }
        } catch (InvalidStateException) { $result = ['error' => 'session_expired']; }
        catch (DomainException $e) { $result = ['error' => $e->getMessage()]; }
        catch (Throwable) { Log::warning('GitHub sign-in could not be completed.'); $result = ['error' => 'provider_unavailable']; }
        finally { $request->session()->forget(['github.state', 'github.verifier']); }
        $request->session()->put('github.result', $result);
        return redirect(rtrim(config('app.frontend_url'), '/').'/auth/github/complete')
            ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function result(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->hasSession()
            ? $request->session()->pull('github.result', ['error' => 'session_expired']) : ['error' => 'session_expired']])
            ->header('Cache-Control', 'private, no-store');
    }
}
