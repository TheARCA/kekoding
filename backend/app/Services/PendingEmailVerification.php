<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PendingEmailVerification
{
    public function issue(User $user): array
    {
        $token = bin2hex(random_bytes(32));
        $expires = now()->addDay();
        DB::table('email_verification_requests')->where('user_id', $user->id)->where('expires_at', '<=', now())->delete();
        DB::table('email_verification_requests')->insert([
            'user_id' => $user->id, 'token_hash' => hash('sha256', $token),
            'expires_at' => $expires, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return ['token' => $token, 'email' => $user->email, 'expires_at' => $expires->toISOString(),
            'resend_available_at' => now()->addSeconds(RateLimiter::availableIn($this->minuteKey($user)))->toISOString()];
    }

    public function user(string $token): User
    {
        $entry = DB::table('email_verification_requests')->where('token_hash', hash('sha256', $token))->first();
        abort_unless($entry && Carbon::parse($entry->expires_at)->isFuture(), 410, 'Permintaan verifikasi tidak berlaku. Masuk atau daftar kembali.');
        $user = User::find($entry->user_id);
        abort_unless($user && $user->status === 'active', 410, 'Permintaan verifikasi tidak berlaku. Masuk atau daftar kembali.');

        return $user;
    }

    public function send(User $user): bool
    {
        $minute = $this->minuteKey($user);
        $hour = 'verify-mail-hour:'.$user->id;
        abort_if(RateLimiter::tooManyAttempts($minute, 1), 429, 'Tunggu sebelum meminta email baru.', ['Retry-After' => RateLimiter::availableIn($minute)]);
        abort_if(RateLimiter::tooManyAttempts($hour, 6), 429, 'Batas pengiriman email per jam tercapai.', ['Retry-After' => RateLimiter::availableIn($hour)]);
        RateLimiter::hit($minute, 60);
        RateLimiter::hit($hour, 3600);
        try {
            $user->sendEmailVerificationNotification();
            return true;
        } catch (TransportExceptionInterface) {
            // The pending ticket permits recovery without granting access or exposing transport data.
            return false;
        }
    }

    public function status(User $user): array
    {
        return ['email' => $user->email, 'email_verified' => $user->hasVerifiedEmail(),
            'resend_available_at' => now()->addSeconds(RateLimiter::availableIn($this->minuteKey($user)))->toISOString()];
    }

    private function minuteKey(User $user): string
    {
        return 'verify-mail-minute:'.$user->id;
    }
}
