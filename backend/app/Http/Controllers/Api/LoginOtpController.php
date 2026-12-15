<?php

namespace App\Http\Controllers\Api;

use App\Services\LoginOtp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LoginOtpController
{
    public function verify(Request $request, LoginOtp $otp): JsonResponse
    {
        $data = $request->validate([
            'challenge_token' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
            'code' => ['required', 'string', 'regex:/\A[0-9]{6}\z/'],
        ]);

        return $otp->verify($request, $data['challenge_token'], $data['code']);
    }

    public function resend(Request $request, LoginOtp $otp): JsonResponse
    {
        $data = $request->validate(['challenge_token' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/']]);

        return $otp->resend($request, $data['challenge_token']);
    }
}
