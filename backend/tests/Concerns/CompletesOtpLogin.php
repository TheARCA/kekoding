<?php

namespace Tests\Concerns;

use App\Models\User;
use App\Notifications\LoginOtpNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Testing\Fakes\NotificationFake;
use Illuminate\Testing\TestResponse;

trait CompletesOtpLogin
{
    // Existing account tests exercise their final session/token through the real OTP endpoints.
    protected function loginThroughOtp(array $credentials, array $headers = []): TestResponse
    {
        if (!Notification::getFacadeRoot() instanceof NotificationFake) Notification::fake();
        $response = $this->postJson('/api/v1/auth/login', $credentials, $headers);
        if (!$response->isOk() || !$response->json('data.requires_otp')) return $response;
        $user = User::where('email', strtolower(trim($credentials['email'])))->firstOrFail();
        $notification = Notification::sent($user, LoginOtpNotification::class)->last();
        $cookie = $response->getCookie(config('session.cookie'));
        if ($cookie) $this->withCredentials()->withCookie($cookie->getName(), $cookie->getValue());

        $completed = $this->postJson('/api/v1/auth/login/otp', [
            'challenge_token' => $response->json('data.challenge_token'), 'code' => $notification->code,
        ], $headers);
        $cookie = $completed->getCookie(config('session.cookie'));
        if ($cookie) $this->withCredentials()->withCookie($cookie->getName(), $cookie->getValue());
        return $completed;
    }
}
