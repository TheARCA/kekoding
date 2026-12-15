<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\LoginOtpNotification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class RegistrationFlowTest extends TestCase
{
    use RefreshDatabase;
    private const PASSWORD = 'RegistrationFlowPassword123';

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    private function registerAccount(): array
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Pelajar Baru', 'email' => 'new-learner@example.test',
            'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD,
        ])->assertCreated()->assertJsonPath('data.email_verified', false)->assertJsonMissingPath('data.token');
        return [User::where('email', 'new-learner@example.test')->sole(), $response->json('verification.token')];
    }

    private function signed(User $user): string
    {
        return URL::temporarySignedRoute('api.v1.auth.verification.verify', now()->addHour(), [
            'id' => $user->id, 'hash' => sha1($user->email),
        ], absolute: false);
    }

    public function test_registration_waits_for_verification_without_authentication_or_login_otp(): void
    {
        [$user, $ticket] = $this->registerAccount();
        $this->assertGuest('web');
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertSame(hash('sha256', $ticket), DB::table('email_verification_requests')->value('token_hash'));
        $this->postJson('/api/v1/auth/email/verification/status', ['verification_token' => $ticket])
            ->assertOk()->assertJsonPath('data.email_verified', false)->assertJsonMissingPath('data.token');
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertOk()->assertJsonPath('data.requires_verification', true)->assertJsonMissingPath('data.token')->assertJsonMissingPath('data.requires_otp');
        Notification::assertSentTo($user, VerifyEmail::class);
        Notification::assertNotSentTo($user, LoginOtpNotification::class);
        $this->assertDatabaseCount('login_otp_challenges', 0);
    }

    public function test_verification_responses_never_replace_browser_session_cookies(): void
    {
        [$user, $ticket] = $this->registerAccount();
        config(['sanctum.stateful' => ['localhost']]);
        $this->withHeader('Origin', 'http://localhost');
        $responses = [
            $this->postJson('/api/v1/auth/email/verification/status', ['verification_token'=>$ticket])->assertOk(),
            $this->postJson('/api/v1/auth/email/verification/resend', ['verification_token'=>$ticket])->assertTooManyRequests(),
            $this->getJson($this->signed($user))->assertOk(),
            $this->postJson('/api/v1/auth/email/verification/status', ['verification_token'=>str_repeat('a',64)])->assertStatus(410),
        ];
        foreach ($responses as $response) {
            $this->assertSame([], $response->headers->getCookies(), 'Verification must not write cookies, including errors.');
        }
        $this->assertGuest('web');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_first_login_skips_otp_exactly_once_after_signed_verification(): void
    {
        [$user, $ticket] = $this->registerAccount();
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'wrong-password'])->assertUnauthorized();
        $this->assertTrue($user->fresh()->first_login_without_otp);
        $this->getJson($this->signed($user))->assertOk()->assertJsonPath('data.email_verified', true);
        $this->assertGuest('web');
        $this->postJson('/api/v1/auth/email/verification/status', ['verification_token' => $ticket])->assertOk()->assertJsonPath('data.email_verified', true);
        $first = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertOk()->assertJsonPath('data.token_type', 'Bearer')->assertJsonMissingPath('data.requires_otp');
        $this->patchJson('/api/v1/auth/me', ['name'=>'Pelajar Baru', 'first_login_without_otp'=>true, 'first_login_at'=>null], ['Authorization'=>'Bearer '.$first->json('data.token')])->assertOk();
        Notification::assertNotSentTo($user, LoginOtpNotification::class);
        $this->assertFalse($user->fresh()->first_login_without_otp);
        $this->assertNotNull($user->fresh()->first_login_at);
        Auth::forgetGuards();
        // Replaying verification never grants another first-login exception.
        $this->getJson($this->signed($user))->assertOk();
        $challenge = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertOk()->assertJsonPath('data.requires_otp', true)->assertJsonMissingPath('data.token')->json('data.challenge_token');
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $code = Notification::sent($user, LoginOtpNotification::class)->last()->code;
        $this->postJson('/api/v1/auth/login/otp', ['challenge_token' => $challenge, 'code' => $code])->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 2);
    }

    public function test_pending_tickets_allow_cross_tab_checks_and_cannot_verify_or_authenticate_accounts(): void
    {
        [$user, $first] = $this->registerAccount();
        $second = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertOk()->json('data.verification.token');
        $this->assertNotSame($first, $second);
        $this->postJson('/api/v1/auth/email/verification/status', ['verification_token' => str_repeat('a', 64)])->assertStatus(410);
        foreach ([$first, $second] as $ticket) {
            $this->postJson('/api/v1/auth/email/verification/status', ['verification_token' => $ticket])->assertOk()->assertJsonPath('data.email_verified', false);
        }
        $this->getJson('/api/v1/auth/me', ['Authorization' => 'Bearer '.$first])->assertUnauthorized();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->travel(25)->hours();
        $this->postJson('/api/v1/auth/email/verification/status', ['verification_token' => $first])->assertStatus(410);
    }

    public function test_resend_is_available_without_login_and_keeps_account_unverified(): void
    {
        [$user, $ticket] = $this->registerAccount();
        $this->postJson('/api/v1/auth/email/verification/resend', ['verification_token' => $ticket])->assertTooManyRequests();
        $this->travel(61)->seconds();
        $this->postJson('/api/v1/auth/email/verification/resend', ['verification_token' => $ticket])->assertOk()->assertJsonPath('data.email_verified', false);
        $this->assertCount(2, Notification::sent($user, VerifyEmail::class));
        $this->assertGuest('web');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_email_delivery_failure_leaves_a_recoverable_pending_page_without_access(): void
    {
        Notification::shouldReceive('send')->andThrow(new TransportException('Private transcript'));
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Pelajar', 'email' => 'mail-failure@example.test',
            'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD,
        ])->assertCreated()->assertJsonPath('verification.email_sent', false)->assertDontSee('Private transcript');
        $this->postJson('/api/v1/auth/email/verification/status', ['verification_token' => $response->json('verification.token')])->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
    public function test_resetting_password_after_first_login_does_not_restore_the_otp_exception(): void
    {
        [$user] = $this->registerAccount();
        $this->getJson($this->signed($user))->assertOk();
        $this->postJson('/api/v1/auth/login', ['email'=>$user->email,'password'=>self::PASSWORD])->assertOk()->assertJsonPath('data.token_type','Bearer');
        Auth::forgetGuards();
        $this->postJson('/api/v1/auth/forgot-password', ['email'=>$user->email])->assertAccepted();
        $reset=Notification::sent($user,\Illuminate\Auth\Notifications\ResetPassword::class)->last();
        $new='NewRegistrationPassword12345';
        $this->postJson('/api/v1/auth/reset-password',['email'=>$user->email,'token'=>$reset->token,'password'=>$new,'password_confirmation'=>$new])->assertOk();
        $this->assertFalse($user->fresh()->first_login_without_otp);
        $this->postJson('/api/v1/auth/login',['email'=>$user->email,'password'=>$new])->assertOk()->assertJsonPath('data.requires_otp',true)->assertJsonMissingPath('data.token');
    }

    public function test_old_unverified_accounts_do_not_receive_a_new_first_login_exception(): void
    {
        $user=User::factory()->unverified()->create(['password'=>self::PASSWORD]);
        $this->getJson($this->signed($user))->assertOk();
        $this->assertFalse($user->fresh()->first_login_without_otp);
        $this->postJson('/api/v1/auth/login',['email'=>$user->email,'password'=>self::PASSWORD])->assertOk()->assertJsonPath('data.requires_otp',true);
    }

}
