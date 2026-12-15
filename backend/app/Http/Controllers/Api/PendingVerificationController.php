<?php

namespace App\Http\Controllers\Api;

use App\Services\PendingEmailVerification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PendingVerificationController
{
    private function token(Request $request): string
    {
        return $request->validate(['verification_token' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/']])['verification_token'];
    }

    public function status(Request $request, PendingEmailVerification $verification): JsonResponse
    {
        return response()->json(['data' => $verification->status($verification->user($this->token($request)))])->header('Cache-Control', 'private, no-store');
    }

    public function resend(Request $request, PendingEmailVerification $verification): JsonResponse
    {
        $user = $verification->user($this->token($request));
        if (!$user->hasVerifiedEmail()) {
            abort_unless($verification->send($user), 503, 'Email belum dapat dikirim. Coba kembali sebentar.');
        }

        return response()->json(['data' => $verification->status($user)])->header('Cache-Control', 'private, no-store');
    }
}
