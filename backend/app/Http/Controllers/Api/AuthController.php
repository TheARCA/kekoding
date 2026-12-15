<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AccountRegistration;
use App\Support\AccountInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use Illuminate\Support\Timebox;

class AuthController
{
    public function register(Request $request, AccountRegistration $registration): JsonResponse
    {
        $user = $registration->create($request);
        $verification = app(\App\Services\PendingEmailVerification::class);
        $sent = $verification->send($user);
        return (new UserResource($user))->additional(['verification' => $verification->issue($user) + ['email_sent' => $sent]])->response()->setStatusCode(201);
    }

    public function login(Request $request): JsonResponse
    {
        $request->merge(['email' => AccountInput::email($request->input('email'))]);
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['required', 'string', AccountInput::bcryptLimit(...)],
        ]);

        return (new Timebox)->call(function (Timebox $timebox) use ($data, $request) {
            $response = DB::transaction(function () use ($data, $request) {
                $user = User::where('email', $data['email'])->lockForUpdate()->first();

                abort_if(!$user || !Hash::check($data['password'], $user->password) || $user->status !== 'active',
                    401, 'Email atau password tidak valid.');

                if (Hash::needsRehash($user->password)) {
                    $user->update(['password' => Hash::make($data['password'])]);
                }

                if (!$user->hasVerifiedEmail()) {
                    return response()->json(['data' => [
                        'requires_verification' => true,
                        'verification' => app(\App\Services\PendingEmailVerification::class)->issue($user),
                    ]])->header('Cache-Control', 'private, no-store');
                }
                $localTestAccount = app()->environment('local')
                    && in_array($request->ip(), ['127.0.0.1', '::1'], true)
                    && str_ends_with($user->email, '.test')
                    && in_array($user->email, config('security.local_test_login_emails', []), true);
                if ($localTestAccount || ($user->first_login_without_otp && !$user->first_login_at)) {
                    if ($localTestAccount) DB::table('login_otp_challenges')->where('user_id', $user->id)->delete();
                    return app(\App\Services\LoginSession::class)->issue($request, $user);
                }
                return app(\App\Services\LoginOtp::class)->begin($request, $user);
            }, attempts: 3);

            $timebox->returnEarly();

            return $response;
        }, 300_000);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function session(Request $request): JsonResponse
    {
        // A missing browser session is a normal visitor state. Protected account
        // endpoints continue to require authentication independently.
        $user = $request->user('web');

        return response()->json(['data' => $user?->status === 'active'
            ? (new UserResource($user))->resolve($request)
            : null]);
    }

    public function updateProfile(Request $request): UserResource
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);
        $request->user()->update($data);

        return new UserResource($request->user());
    }

    public function logout(Request $request): Response
    {
        $token = $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken) $token->delete();
        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->noContent();
    }
}
