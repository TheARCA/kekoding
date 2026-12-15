<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\GoogleSignIn;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Two\GoogleProvider;
use Tests\TestCase;

class GoogleSignInTest extends TestCase
{
    use RefreshDatabase;

    private array $providerRequests = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google' => ['enabled' => true, 'client_id' => 'test.apps.googleusercontent.com',
            'client_secret' => 'test-secret', 'redirect' => 'http://localhost/auth/google/callback'],
            'app.frontend_url' => 'http://localhost', 'sanctum.stateful' => ['localhost']]);
        $this->withHeader('Origin', 'http://localhost');
        Notification::fake();
    }

    private function fakeProvider(array $profile = []): void
    {
        $handler = HandlerStack::create(new MockHandler([
            new Response(200, [], json_encode(['access_token' => 'test-google-access-token', 'token_type' => 'Bearer', 'expires_in' => 3600])),
            new Response(200, [], json_encode(array_replace(['sub' => 'google-subject-123', 'email' => 'learner@gmail.com',
                'email_verified' => true, 'name' => 'Google Learner'], $profile))),
        ]));
        $handler->push(Middleware::history($this->providerRequests));
        $this->partialMock(GoogleSignIn::class, function ($mock) use ($handler) {
            $mock->shouldReceive('provider')->andReturnUsing(fn (Request $request) =>
                (new GoogleProvider($request, 'test.apps.googleusercontent.com', 'test-secret', 'http://localhost/auth/google/callback'))
                    ->enablePKCE()->setHttpClient(new Client(['handler' => $handler])));
        });
    }

    private function start(?string $destination = null): array
    {
        $response = $this->postJson('/api/v1/auth/google', ['from' => $destination])->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');
        $url = $response->json('data.url');
        $this->assertSame('accounts.google.com', parse_url($url, PHP_URL_HOST));
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        return $query;
    }

    private function oauthCallback(array $start, array $extra = [])
    {
        return $this->get('/auth/google/callback?'.http_build_query(array_replace([
            'code' => 'test-authorization-code', 'state' => $start['state'],
        ], $extra)))->assertRedirect('http://localhost/auth/google/complete')
            ->assertHeader('Referrer-Policy', 'no-referrer');
    }

    public function test_google_is_hidden_and_start_is_unavailable_until_configured(): void
    {
        config(['services.google.client_secret' => null]);
        $this->getJson('/api/v1/auth/security')->assertOk()->assertJsonPath('data.google.enabled', false)
            ->assertJsonMissingPath('data.google.client_secret');
        $this->postJson('/api/v1/auth/google')->assertNotFound();
    }

    public function test_authorization_code_pkce_and_single_use_state_create_only_a_student_browser_session(): void
    {
        $this->fakeProvider();
        $start = $this->start('/courses/belajar-html-dari-nol');
        $this->assertSame('code', $start['response_type']);
        $this->assertSame('S256', $start['code_challenge_method']);
        $this->assertSame('openid profile email', $start['scope']);
        $verifier = session('code_verifier');
        $this->oauthCallback($start)->assertSessionHas('google.result.success', true)
            ->assertSessionMissing('state')->assertSessionMissing('code_verifier');
        $user = User::sole();
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertSame('student', $user->role);
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertSame(0, $user->tokens()->count());
        $this->assertDatabaseCount('login_otp_challenges', 0);
        $this->assertCount(2, $this->providerRequests);
        parse_str((string) $this->providerRequests[0]['request']->getBody(), $tokenFields);
        $this->assertSame($verifier, $tokenFields['code_verifier']);
        $this->assertSame('test-authorization-code', $tokenFields['code']);
        $result = $this->getJson('/api/v1/auth/google/result')->assertOk()
            ->assertJsonPath('data.success', true)->assertJsonPath('data.destination', '/courses/belajar-html-dari-nol');
        $this->assertStringNotContainsString('test-google-access-token', $result->getContent());
        $this->getJson('/api/v1/auth/google/result')->assertOk()->assertJsonPath('data.error', 'session_expired');
        $this->getJson('/api/v1/auth/session')->assertOk()->assertJsonPath('data.id', $user->id)
            ->assertJsonMissingPath('data.google_id');
    }

    public function test_invalid_or_expired_state_does_not_contact_google_or_create_an_account(): void
    {
        $this->fakeProvider();
        $start = $this->start();
        $this->oauthCallback($start, ['state' => 'wrong-state'])->assertSessionHas('google.result.error', 'session_expired');
        $this->assertDatabaseCount('users', 0);
        $this->assertCount(0, $this->providerRequests);
        $start = $this->start();
        $this->travel(11)->minutes();
        $this->oauthCallback($start)->assertSessionHas('google.result.error', 'session_expired');
        $this->assertCount(0, $this->providerRequests);
    }

    public function test_cancelled_or_provider_failure_returns_a_safe_error_without_authenticating(): void
    {
        $this->fakeProvider();
        $start = $this->start();
        $this->oauthCallback($start, ['error' => 'access_denied'])->assertSessionHas('google.result.error', 'cancelled');
        $this->assertGuest('web');
        $this->assertCount(0, $this->providerRequests);
        $this->partialMock(GoogleSignIn::class, fn ($mock) => $mock->shouldReceive('provider')->andThrow(new \RuntimeException('secret-provider-code')));
        // A prepared flow can encounter a provider transport exception.
        $this->withSession(['google.flow' => ['expires_at' => now()->addMinute()->timestamp]])
            ->get('/auth/google/callback?code=test-code')->assertRedirect('http://localhost/auth/google/complete')
            ->assertSessionHas('google.result.error', 'provider_unavailable');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_matching_verified_gmail_links_without_changing_role_password_name_or_progress_owner(): void
    {
        $user = User::factory()->create(['email' => 'learner@gmail.com', 'name' => 'Original Name', 'role' => 'admin']);
        $password = $user->password;
        $this->fakeProvider();
        $this->oauthCallback($this->start())->assertSessionHas('google.result.success', true);
        $this->assertDatabaseCount('users', 1);
        $this->assertAuthenticatedAs($user, 'web');
        $user->refresh();
        $this->assertSame('google-subject-123', $user->google_id);
        $this->assertSame('admin', $user->role);
        $this->assertSame('Original Name', $user->name);
        $this->assertSame($password, $user->password);
    }

    public function test_an_unverified_existing_account_is_never_silently_linked_or_verified(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'learner@gmail.com']);
        $this->fakeProvider();
        $this->oauthCallback($this->start())->assertSessionHas('google.result.error', 'account_link_required');
        $this->assertGuest('web');
        $this->assertNull($user->refresh()->google_id);
        $this->assertFalse($user->hasVerifiedEmail());
    }

    public function test_non_google_email_accounts_need_our_own_verification_before_learning_access(): void
    {
        $this->fakeProvider(['email' => 'learner@example.test']);
        $this->oauthCallback($this->start())->assertSessionHas('google.result.verification.email', 'learner@example.test');
        $user = User::sole();
        $this->assertFalse($user->hasVerifiedEmail());
        $this->assertGuest('web');
        $this->assertDatabaseCount('email_verification_requests', 1);
        Notification::assertSentTo($user, \Illuminate\Auth\Notifications\VerifyEmail::class);
    }

    public function test_existing_non_google_email_or_another_linked_subject_cannot_be_overwritten(): void
    {
        $user = User::factory()->create(['email' => 'learner@example.test']);
        $this->fakeProvider(['email' => 'learner@example.test']);
        $this->oauthCallback($this->start())->assertSessionHas('google.result.error', 'account_link_required');
        $this->assertNull($user->refresh()->google_id);
        $user->forceFill(['email' => 'learner@gmail.com', 'google_id' => 'another-subject'])->save();
        $this->fakeProvider();
        $this->oauthCallback($this->start())->assertSessionHas('google.result.error', 'account_link_required');
        $this->assertSame('another-subject', $user->refresh()->google_id);
    }

    public function test_suspended_subject_and_unverified_google_email_are_rejected(): void
    {
        $user = User::factory()->create(['google_id' => 'google-subject-123', 'status' => 'suspended']);
        $this->fakeProvider();
        $this->oauthCallback($this->start())->assertSessionHas('google.result.error', 'account_unavailable');
        $this->assertGuest('web');
        $this->fakeProvider(['sub' => 'another-subject', 'email_verified' => false]);
        $this->oauthCallback($this->start())->assertSessionHas('google.result.error', 'identity_invalid');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_destination_cannot_redirect_off_site_and_an_active_login_is_not_replaced(): void
    {
        foreach (['//evil.test', '/\\evil.test', '/%2fevil.test', '/login', '/auth/google/callback', "/bad\npath"] as $path) {
            $this->assertNull(GoogleSignIn::destination($path));
        }
        $this->assertSame('/courses/html?tab=learn#intro', GoogleSignIn::destination('/courses/html?tab=learn#intro'));
        $user = User::factory()->create();
        $this->actingAs($user, 'web')->postJson('/api/v1/auth/google')->assertConflict();
        $this->withSession(['google.flow' => ['expires_at' => now()->addMinute()->timestamp]])
            ->get('/auth/google/callback?code=test-code')->assertSessionHas('google.result.error', 'already_signed_in');
        $this->assertAuthenticatedAs($user, 'web');
    }
}
