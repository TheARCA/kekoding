<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\LoginOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LocalTestLoginTest extends TestCase
{
    use RefreshDatabase;
    private const PASSWORD = 'LocalTestPassword12345';

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        config(['security.local_test_login_emails'=>['tester@kekoding.test']]);
        $this->app->detectEnvironment(fn () => 'local');
    }

    private function account(string $email = 'tester@kekoding.test'): User
    {
        return User::factory()->create(['email'=>$email,'password'=>self::PASSWORD,'first_login_at'=>now()]);
    }

    private function login(User $user, string $password = self::PASSWORD)
    {
        return $this->postJson('/api/v1/auth/login',['email'=>$user->email,'password'=>$password]);
    }

    public function test_configured_verified_test_account_skips_otp_on_repeated_local_logins(): void
    {
        $user=$this->account();
        foreach ([1,2] as $attempt) {
            Auth::forgetGuards();
            $this->login($user)->assertOk()->assertJsonPath('data.user.id',$user->id)
                ->assertJsonPath('data.token_type','Bearer')->assertJsonMissingPath('data.requires_otp');
        }
        Notification::assertNotSentTo($user,LoginOtpNotification::class);
        $this->assertDatabaseCount('login_otp_challenges',0);
    }

    public function test_wrong_password_inactive_or_unverified_account_cannot_use_the_exception(): void
    {
        $user=$this->account();
        $this->login($user,'incorrect')->assertUnauthorized();
        $user->forceFill(['status'=>'suspended'])->save();
        $this->login($user)->assertUnauthorized();
        $user->forceFill(['status'=>'active','email_verified_at'=>null])->save();
        $this->login($user)->assertOk()->assertJsonPath('data.requires_verification',true)->assertJsonMissingPath('data.token');
        $this->assertDatabaseCount('personal_access_tokens',0);
    }

    public function test_other_accounts_still_require_otp_and_request_input_cannot_enable_the_exception(): void
    {
        $user=$this->account('other@example.test');
        $this->postJson('/api/v1/auth/login',['email'=>$user->email,'password'=>self::PASSWORD,'skip_otp'=>true,'local_test_login_emails'=>[$user->email]])
            ->assertOk()->assertJsonPath('data.requires_otp',true)->assertJsonMissingPath('data.token');
        Notification::assertSentTo($user,LoginOtpNotification::class);
    }

    public function test_exception_is_disabled_outside_local_environment(): void
    {
        // Notification::fake intercepts delivery; no SMTP connection is made.
        config(['mail.default'=>'smtp']);
        $user=$this->account();
        foreach (['testing','staging','production'] as $environment) {
            $this->app->detectEnvironment(fn () => $environment);
            $this->login($user)->assertOk()->assertJsonPath('data.requires_otp',true)->assertJsonMissingPath('data.token');
            $this->travel(61)->seconds();
        }
    }

    public function test_non_loopback_request_and_real_email_do_not_skip_otp(): void
    {
        $user=$this->account();
        $this->withServerVariables(['REMOTE_ADDR'=>'192.0.2.10'])->login($user)
            ->assertOk()->assertJsonPath('data.requires_otp',true)->assertJsonMissingPath('data.token');
        $real=$this->account('tester@example.com');
        config(['security.local_test_login_emails'=>[$real->email]]);
        $this->withServerVariables(['REMOTE_ADDR'=>'127.0.0.1'])->login($real)
            ->assertOk()->assertJsonPath('data.requires_otp',true)->assertJsonMissingPath('data.token');
    }
}
