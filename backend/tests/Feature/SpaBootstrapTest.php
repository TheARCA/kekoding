<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpaBootstrapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.spa_index_path' => __DIR__.'/../Fixtures/spa-shell.html']);
    }

    private function bootstrap(string $path = '/'): array
    {
        $response = $this->get($path)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        preg_match('~<script type="application/json" id="kekoding-bootstrap">(.*?)</script>~s', $response->getContent(), $match);
        $this->assertCount(2, $match);
        return json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_guest_document_contains_live_public_settings_and_an_explicit_empty_session(): void
    {
        SiteSetting::create(['id' => 1, ...SiteSetting::DEFAULTS, 'site_name' => 'Studio Pelajar', 'tagline' => 'Belajar bersama']);
        $data = $this->bootstrap();
        $this->assertSame(1, $data['version']);
        $this->assertSame('/', $data['path']);
        $this->assertNull($data['user']);
        $this->assertSame('Studio Pelajar', $data['site_settings']['site_name']);
        $this->assertSame('Belajar bersama', $data['site_settings']['tagline']);
        $this->assertSame($this->getJson('/api/v1/site-settings')->json('data'), $data['site_settings']);
        $this->getJson('/api/v1/me/dashboard')->assertUnauthorized();
    }

    public function test_cookie_session_bootstraps_only_the_existing_account_resource(): void
    {
        $user = User::factory()->create(['github_id' => '12345', 'google_id' => 'google-private']);
        $this->actingAs($user, 'web');
        $data = $this->bootstrap('/profile');
        $this->assertSame('/profile', $data['path']);
        $this->assertSame($user->id, $data['user']['id']);
        $this->assertSame($this->getJson('/api/v1/auth/session')->json('data'), $data['user']);
        foreach (['password', 'remember_token', 'github_id', 'google_id', 'token'] as $key) $this->assertArrayNotHasKey($key, $data['user']);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_suspended_and_bearer_only_users_do_not_become_cookie_sessions(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api-only')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$token);
        $this->assertNull($this->bootstrap()['user']);
        $user->forceFill(['status' => 'suspended'])->save();
        $this->actingAs($user, 'web');
        $this->assertNull($this->bootstrap()['user']);
    }

    public function test_unverified_session_stays_unverified_and_json_cannot_escape_its_script_element(): void
    {
        $payload = '</script><script>alert("escaped")</script>&';
        $user = User::factory()->unverified()->create(['name' => $payload]);
        SiteSetting::create(['id' => 1, ...SiteSetting::DEFAULTS, 'site_name' => $payload]);
        $this->actingAs($user, 'web');
        $data = $this->bootstrap('/verify-email');
        $this->assertFalse($data['user']['email_verified']);
        $this->assertSame($payload, $data['user']['name']);
        $this->assertSame($payload, $data['site_settings']['site_name']);
        $this->get('/')->assertDontSee($payload, false)->assertSee('\\u003C\\/script\\u003E', false);
        $this->getJson('/api/v1/me/dashboard')->assertForbidden();
    }
}
