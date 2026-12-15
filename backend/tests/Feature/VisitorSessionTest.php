<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_session_is_successful_without_opening_protected_endpoints(): void
    {
        $this->getJson('/api/v1/auth/session')->assertOk()->assertExactJson(['data' => null])
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->getJson('/api/v1/me/dashboard')->assertUnauthorized();
    }

    public function test_active_cookie_session_returns_only_public_account_fields(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web')->getJson('/api/v1/auth/session')->assertOk()
            ->assertJsonPath('data.id', $user->id)->assertJsonPath('data.email', $user->email)
            ->assertJsonMissingPath('data.password')->assertJsonMissingPath('data.remember_token')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_suspended_cookie_session_does_not_restore_an_account(): void
    {
        $user = User::factory()->create(['status' => 'suspended']);
        $this->actingAs($user, 'web')->getJson('/api/v1/auth/session')->assertOk()->assertExactJson(['data' => null]);
        $this->getJson('/api/v1/auth/me')->assertForbidden();
    }

    public function test_a_bearer_token_cannot_be_used_as_a_browser_cookie_session(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api-only')->plainTextToken;
        $this->getJson('/api/v1/auth/session', ['Authorization' => 'Bearer '.$token])
            ->assertOk()->assertExactJson(['data' => null]);
    }
}
