<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class Recaptcha
{
    public function verify(Request $request): void
    {
        if (!config('security.captcha.enabled')) {
            return;
        }
        $data = $request->validate(['captcha_token' => ['required', 'string', 'max:4096']]);
        abort_unless(config('security.captcha.secret_key') && config('security.captcha.site_key'), 503);
        try {
            $response = Http::asForm()->connectTimeout(3)->timeout(8)
                ->post('https://www.google.com/recaptcha/api/siteverify', [
                    'secret' => config('security.captcha.secret_key'),
                    'response' => $data['captcha_token'],
                    'remoteip' => $request->ip(),
                ]);
        } catch (ConnectionException) {
            abort(503);
        }
        abort_unless($response->successful(), 503);
        if ($response->json('success') !== true
            || !in_array($response->json('hostname'), config('security.captcha.hostnames'), true)) {
            throw ValidationException::withMessages(['captcha_token' => ['Verifikasi CAPTCHA gagal atau kedaluwarsa. Silakan ulangi.']]);
        }
    }
}
