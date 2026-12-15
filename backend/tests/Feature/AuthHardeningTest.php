<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthHardeningTest extends TestCase
{
    use \Tests\Concerns\CompletesOtpLogin;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['security.captcha.enabled' => false]);
        Notification::fake();
        Http::preventStrayRequests();
    }

    private function payload(): array
    {
        return ['name' => 'Learner', 'email' => 'learner@example.test',
            'password' => 'A-long-test-password', 'password_confirmation' => 'A-long-test-password',
            'captcha_token' => 'test-response'];
    }

    private function enableCaptcha(): void
    {
        config(['security.captcha.enabled' => true, 'security.captcha.site_key' => 'test-site-key',
            'security.captcha.secret_key' => 'test-secret-key', 'security.captcha.hostnames' => ['learning.example.test']]);
    }

    public function test_captcha_requires_a_server_verified_response_from_the_configured_hostname(): void
    {
        $this->enableCaptcha();
        $this->postJson('/api/v1/auth/register', array_diff_key($this->payload(), ['captcha_token' => true]))
            ->assertUnprocessable()->assertJsonValidationErrors('captcha_token');
        Http::assertNothingSent();
        Http::fakeSequence()->push(['success' => true, 'hostname' => 'wrong.example.test'])
            ->push(['success' => false])->push(['success' => true, 'hostname' => 'learning.example.test']);
        $this->postJson('/api/v1/auth/register', $this->payload())->assertUnprocessable()->assertJsonValidationErrors('captcha_token');
        $this->postJson('/api/v1/auth/register', $this->payload())->assertUnprocessable();
        $this->assertDatabaseCount('users', 0);
        $this->postJson('/api/v1/auth/register', $this->payload())->assertCreated()->assertJsonPath('data.email_verified', false);
        Http::assertSent(fn ($request) => $request->url() === 'https://www.google.com/recaptcha/api/siteverify'
            && $request['secret'] === 'test-secret-key' && $request['response'] === 'test-response');
        Notification::assertSentTo(User::sole(), VerifyEmail::class);
    }

    public function test_captcha_failures_and_missing_configuration_never_create_accounts(): void
    {
        $this->enableCaptcha();
        Http::fake(fn () => throw new ConnectionException());
        $this->postJson('/api/v1/auth/register', $this->payload())->assertStatus(503);
        config(['security.captcha.secret_key' => '']);
        $this->postJson('/api/v1/auth/register', $this->payload())->assertStatus(503);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_provider_rejection_of_a_reused_captcha_prevents_a_second_registration(): void
    {
        $this->enableCaptcha();
        Http::fakeSequence()->push(['success' => true, 'hostname' => 'learning.example.test'])
            ->push(['success' => false, 'error-codes' => ['timeout-or-duplicate']]);
        $this->postJson('/api/v1/auth/register', $this->payload())->assertCreated();
        $this->postJson('/api/v1/auth/register', [...$this->payload(), 'email' => 'other@example.test'])
            ->assertUnprocessable()->assertJsonValidationErrors('captcha_token');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_login_and_password_recovery_also_require_captcha_when_enabled(): void
    {
        $this->enableCaptcha();
        $this->loginThroughOtp( ['email' => 'learner@example.test', 'password' => 'wrong'])
            ->assertUnprocessable()->assertJsonValidationErrors('captcha_token');
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'learner@example.test'])
            ->assertUnprocessable()->assertJsonValidationErrors('captcha_token');
        Http::assertNothingSent();
    }

    public function test_login_limits_follow_the_normalized_account_across_different_ips(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.'.$attempt])
                ->postJson('/api/v1/auth/login', ['email' => 'learner@example.test', 'password' => 'wrong'])->assertUnauthorized();
        }
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.20'])
            ->postJson('/api/v1/auth/login', ['email' => 'LEARNER@example.test', 'password' => 'wrong'])
            ->assertTooManyRequests()->assertHeader('Retry-After');
    }

    public function test_unverified_members_can_manage_verification_but_cannot_access_business_endpoints(): void
    {
        $this->seed(\Database\Seeders\DemoShowcaseSeeder::class);
        $media = \App\Models\MediaAsset::create(['original_name' => 'learning.pdf', 'disk' => 'learning_media',
            'path' => 'verification-test.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 1]);
        $attachment = \App\Models\Lesson::where('slug', 'struktur-html')->firstOrFail()
            ->attachments()->create(['media_asset_id' => $media->id]);
        $user = User::factory()->unverified()->create(['role' => 'admin']);
        $headers = ['Authorization' => 'Bearer '.$user->createToken('verification')->plainTextToken];
        $this->getJson('/api/v1/auth/me', $headers)->assertOk()->assertJsonPath('data.email_verified', false);
        foreach (['/api/v1/me/dashboard', '/api/v1/admin/dashboard',
            '/api/v1/courses/example/chapters/start/lessons/intro', '/api/v1/challenges/example',
            '/api/v1/roadmaps/example', '/api/v1/resources', '/api/v1/attachments/'.$attachment->id.'/download'] as $path) {
            Auth::forgetGuards();
            $this->getJson($path, $headers)->assertForbidden()->assertJsonPath('code', 'email_verification_required');
        }
        $this->postJson('/api/v1/auth/email/verification-notification', [], $headers)->assertOk();
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->postJson('/api/v1/auth/email/verification-notification', [], $headers)->assertTooManyRequests();
    }

    public function test_verification_uses_the_signed_link_without_requiring_a_login(): void
    {
        $user = User::factory()->unverified()->create();
        $parameters = ['id' => $user->id, 'hash' => sha1($user->email)];
        $url = URL::temporarySignedRoute('api.v1.auth.verification.verify', now()->addHour(), $parameters, absolute: false);
        $expired = URL::temporarySignedRoute('api.v1.auth.verification.verify', now()->subMinute(), $parameters, absolute: false);
        $this->getJson($expired)->assertForbidden();
        $this->getJson($url.'&expires=1')->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
        $this->getJson($url)->assertOk()->assertJsonPath('data.email_verified', true)->assertJsonMissingPath('data.token');
        $other = User::factory()->unverified()->create();
        $this->getJson($url, ['Authorization' => 'Bearer '.$other->createToken('other')->plainTextToken])->assertOk();
        $this->assertFalse($other->fresh()->hasVerifiedEmail());
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_security_settings_never_disclose_the_private_captcha_key(): void
    {
        $this->enableCaptcha();
        $this->getJson('/api/v1/auth/security')->assertOk()->assertJsonPath('data.captcha.enabled', true)
            ->assertJsonPath('data.captcha.site_key', 'test-site-key')->assertDontSee('test-secret-key');
    }

    public function test_production_preflight_rejects_local_urls_and_missing_security_services(): void
    {
        config(['app.debug' => true, 'app.url' => 'http://localhost', 'app.frontend_url' => 'http://localhost:5173',
            'security.captcha.enabled' => false, 'mail.default' => 'array']);
        $this->artisan('app:check-environment --production')->assertExitCode(1);
    }

    public function test_production_preflight_accepts_complete_production_configuration(): void
    {
        config(['app.contact_email'=>'help@learn.example.org', 'app.spa_index_path'=>__DIR__.'/../Fixtures/spa-shell.html', 'session.secure'=>true, 'session.http_only'=>true, 'session.same_site'=>'lax', 'session.domain'=>null, 'session.driver'=>'file', 'sanctum.stateful'=>['learn.example.org'], 'challenge_runner.enabled'=>false, 'app.env' => 'production', 'app.debug' => false, 'app.url' => 'https://learn.example.org',
            'app.frontend_url' => 'https://learn.example.org', 'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'security.captcha.enabled' => true, 'security.captcha.site_key' => 'production-site-key',
            'security.captcha.secret_key' => 'production-secret-key', 'security.captcha.hostnames' => ['learn.example.org'],
            'mail.mailers.smtp.host'=>'smtp.example.org','mail.mailers.smtp.username'=>'user','mail.mailers.smtp.password'=>'test-only', 'mail.default' => 'smtp', 'mail.from.address' => 'hello@learn.example.org']);
        $this->artisan('app:check-environment --production')->assertExitCode(0);
    }
}
