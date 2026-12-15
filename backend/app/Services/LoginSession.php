<?php

namespace App\Services;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginSession
{
    public function issue(Request $request, User $user): JsonResponse
    {
        $web = $request->header('X-Kekoding-Client') === 'web';
        if ($web) abort_unless($request->hasSession(), 400, 'Sesi browser belum tersedia. Muat ulang halaman masuk.');
        $user->forceFill(['first_login_at' => $user->first_login_at ?? now(), 'first_login_without_otp' => false])->save();
        if ($web) {
            abort_unless($request->hasSession(), 400, 'Sesi browser belum tersedia. Muat ulang halaman masuk.');
            Auth::guard('web')->login($user);
            $request->session()->regenerate();

            return response()->json(['data' => ['user' => new UserResource($user), 'token_type' => 'Session']])
                ->header('Cache-Control', 'no-store');
        }

        $expiresAt = now()->addMinutes(config('sanctum.expiration'));
        $token = $user->createToken('kekoding-api', ['*'], $expiresAt);

        return response()->json(['data' => [
            'user' => new UserResource($user), 'token' => $token->plainTextToken,
            'token_type' => 'Bearer', 'expires_at' => $expiresAt->toISOString(),
        ]])->header('Cache-Control', 'no-store');
    }
}
