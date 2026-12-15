<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\LoginOtpNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class LoginOtp
{
    public const MINUTES = 5;
    public const ATTEMPTS = 5;
    public const SENDS = 3;
    public const RESEND_SECONDS = 60;

    // Called after the account has been locked and its password checked.
    public function begin(Request $request, User $user): JsonResponse
    {
        $row = DB::table('login_otp_challenges')->where('user_id', $user->id)->lockForUpdate()->first();
        $active = $row && Carbon::parse($row->expires_at)->isFuture();
        if ($active) $this->canSend($row);
        $this->mailBudget($user);

        if ($request->header('X-Kekoding-Client') === 'web') {
            abort_unless($request->hasSession(), 400, 'Sesi browser belum tersedia. Muat ulang halaman masuk.');
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $token = bin2hex(random_bytes(32));
        $code = $this->newCode($row?->code_hash);
        $expires = $active ? Carbon::parse($row->expires_at) : now()->addMinutes(self::MINUTES);
        $resend = now()->addSeconds(self::RESEND_SECONDS);
        $values = [
            'challenge_hash' => hash('sha256', $token), 'code_hash' => Hash::make($code),
            'mode' => $this->mode($request), 'binding' => $this->binding($request),
            'password_fingerprint' => $this->passwordFingerprint($user),
            'email_fingerprint' => hash('sha256', $user->email),
            'attempts' => $active ? $row->attempts : 0, 'send_count' => $active ? $row->send_count + 1 : 1,
            'expires_at' => $expires, 'resend_at' => $resend, 'updated_at' => now(),
        ];
        if ($row) DB::table('login_otp_challenges')->where('id', $row->id)->update($values);
        else DB::table('login_otp_challenges')->insert($values + ['user_id' => $user->id, 'created_at' => now()]);
        $this->send($user, $code, $expires);

        return $this->challengeResponse($token, $user, $expires, $resend);
    }

    public function verify(Request $request, string $token, #[\SensitiveParameter] string $code): JsonResponse
    {
        $result = DB::transaction(function () use ($request, $token, $code) {
            [$user, $row] = $this->locked($request, $token);
            if (!$user) return ['status' => 401, 'message' => 'Permintaan login tidak berlaku. Masuk kembali.'];
            if (Carbon::parse($row->expires_at)->lessThanOrEqualTo(now())) return ['status' => 410, 'message' => 'Kode sudah kedaluwarsa. Masuk kembali untuk meminta kode baru.'];
            if ($row->attempts >= self::ATTEMPTS) return $this->lockedError($row);
            if (!Hash::check($code, $row->code_hash)) {
                // Return the error after commit, so a thrown validation error cannot roll this increment back.
                DB::table('login_otp_challenges')->where('id', $row->id)->increment('attempts');
                return $row->attempts + 1 >= self::ATTEMPTS ? $this->lockedError($row) : ['status' => 422, 'message' => 'Kode tidak cocok. Periksa kembali kode di emailmu.'];
            }
            DB::table('login_otp_challenges')->where('id', $row->id)->delete();

            return app(LoginSession::class)->issue($request, $user);
        }, attempts: 3);
        if ($result instanceof JsonResponse) return $result;
        if ($result['status'] === 422) throw ValidationException::withMessages(['code' => [$result['message']]]);
        abort($result['status'], $result['message'], isset($result['retry']) ? ['Retry-After' => $result['retry']] : []);
    }

    public function resend(Request $request, string $token): JsonResponse
    {
        return DB::transaction(function () use ($request, $token) {
            [$user, $row] = $this->locked($request, $token);
            abort_unless($user, 401, 'Permintaan login tidak berlaku. Masuk kembali.');
            abort_if(Carbon::parse($row->expires_at)->lessThanOrEqualTo(now()), 410, 'Kode sudah kedaluwarsa. Masuk kembali untuk meminta kode baru.');
            $this->canSend($row);
            $this->mailBudget($user);
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $resend = now()->addSeconds(self::RESEND_SECONDS);
            DB::table('login_otp_challenges')->where('id', $row->id)->update([
                'code_hash' => Hash::make($code), 'resend_at' => $resend,
                'send_count' => $row->send_count + 1, 'updated_at' => now(),
            ]);
            $expires = Carbon::parse($row->expires_at);
            $this->send($user, $code, $expires);

            return $this->challengeResponse($token, $user, $expires, $resend);
        }, attempts: 3);
    }

    private function locked(Request $request, string $token): array
    {
        $hash = hash('sha256', $token);
        $lookup = DB::table('login_otp_challenges')->where('challenge_hash', $hash)->first(['user_id']);
        if (!$lookup) return [null, null];
        // Consistent lock order with login/account/password changes: user, then challenge.
        $user = User::whereKey($lookup->user_id)->lockForUpdate()->first();
        $row = DB::table('login_otp_challenges')->where('user_id', $lookup->user_id)->lockForUpdate()->first();
        if (!$user || !$row || $user->status !== 'active' || !$user->hasVerifiedEmail() || !hash_equals($row->challenge_hash, $hash)
            || $row->mode !== $this->mode($request) || $row->binding !== $this->binding($request)
            || !hash_equals($row->password_fingerprint, $this->passwordFingerprint($user))
            || !hash_equals($row->email_fingerprint, hash('sha256', $user->email))) return [null, null];

        return [$user, $row];
    }

    private function canSend(object $row): void
    {
        $seconds = max(1, (int) ceil(now()->diffInSeconds(Carbon::parse($row->expires_at), false)));
        abort_if($row->attempts >= self::ATTEMPTS, 429, 'Batas percobaan tercapai. Coba masuk lagi setelah kode kedaluwarsa.', ['Retry-After' => $seconds]);
        abort_if($row->send_count >= self::SENDS, 429, 'Batas pengiriman kode tercapai. Coba masuk lagi setelah kode kedaluwarsa.', ['Retry-After' => $seconds]);
        $wait = (int) ceil(now()->diffInSeconds(Carbon::parse($row->resend_at), false));
        abort_if($wait > 0, 429, 'Tunggu sebelum meminta kode lagi.', ['Retry-After' => max(1, $wait)]);
    }

    private function mailBudget(User $user): void
    {
        $key = 'login-otp-mail:'.$user->id;
        abort_if(RateLimiter::tooManyAttempts($key, 10), 429, 'Batas pengiriman kode per jam tercapai.', ['Retry-After' => RateLimiter::availableIn($key)]);
        RateLimiter::hit($key, 3600);
    }

    private function newCode(?string $previousHash): string
    {
        do {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while ($previousHash && Hash::check($code, $previousHash));
        return $code;
    }

    private function send(User $user, #[\SensitiveParameter] string $code, Carbon $expires): void
    {
        $driver = config('mail.default');
        abort_unless($driver === 'smtp' || ($driver === 'array' && app()->environment(['local', 'testing'])), 503, 'Transport email OTP belum siap.');
        try {
            $user->notify(new LoginOtpNotification($code, max(1, (int) ceil(now()->diffInMinutes($expires, false)))));
        } catch (TransportExceptionInterface) {
            // Do not log the transport exception: its transcript can contain the OTP.
            abort(503, 'Kode belum dapat dikirim. Coba lagi sebentar.');
        }
    }

    private function challengeResponse(string $token, User $user, Carbon $expires, Carbon $resend): JsonResponse
    {
        [$local, $domain] = explode('@', $user->email, 2);

        return response()->json(['data' => [
            'requires_otp' => true, 'challenge_token' => $token,
            'email_hint' => mb_substr($local, 0, 1).'***@'.$domain,
            'expires_at' => $expires->toISOString(), 'resend_available_at' => $resend->toISOString(),
        ]])->header('Cache-Control', 'no-store');
    }

    private function lockedError(object $row): array
    {
        return ['status' => 429, 'message' => 'Batas percobaan tercapai. Masuk kembali setelah kode kedaluwarsa.',
            'retry' => max(1, (int) ceil(now()->diffInSeconds(Carbon::parse($row->expires_at), false)))];
    }

    private function passwordFingerprint(User $user): string
    {
        return hash_hmac('sha256', $user->password, config('app.key'));
    }

    private function mode(Request $request): string
    {
        return $request->header('X-Kekoding-Client') === 'web' ? 'web' : 'api';
    }

    private function binding(Request $request): ?string
    {
        if ($this->mode($request) !== 'web') return null;
        if (!$request->hasSession()) return 'missing-session';

        return hash_hmac('sha256', $request->session()->getId(), config('app.key'));
    }
}
