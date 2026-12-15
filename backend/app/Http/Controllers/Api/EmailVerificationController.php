<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Services\PendingEmailVerification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmailVerificationController
{
    public function verify(Request $request, string $id, string $hash): JsonResponse
    {
        $user = DB::transaction(function () use ($id, $hash) {
            $user = User::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless($user->status === 'active' && hash_equals(sha1($user->getEmailForVerification()), $hash), 403);
            if (!$user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
                DB::afterCommit(fn () => event(new Verified($user)));
            }
            return $user;
        });

        return response()->json(['data' => ['email_verified' => true, 'email' => $user->email]])->header('Cache-Control', 'private, no-store');
    }

    public function send(Request $request, PendingEmailVerification $verification): JsonResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return response()->json(['data' => ['message' => 'Email sudah terverifikasi.']]);
        }
        abort_unless($verification->send($request->user()), 503, 'Email belum dapat dikirim. Coba lagi sebentar.');
        return response()->json(['data' => ['message' => 'Tautan verifikasi telah dikirim. Periksa kotak masuk atau folder spam.']]);
    }
}
