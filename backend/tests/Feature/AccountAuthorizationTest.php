<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountAuthorizationTest extends TestCase
{
    use \Tests\Concerns\CompletesOtpLogin;
    use RefreshDatabase;

    public function test_student_cannot_access_admin_routes_and_role_changes_revoke_tokens(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create();
        $studentToken = $this->auth($student);
        $adminToken = $this->auth($admin);

        $this->getJson('/api/v1/admin/users', $studentToken)->assertForbidden();
        Auth::forgetGuards();
        $this->patchJson("/api/v1/admin/users/{$student->id}/role", ['role' => 'admin'], $adminToken)
            ->assertOk()->assertJsonPath('data.role', 'admin');
        Auth::forgetGuards();
        $this->getJson('/api/v1/auth/me', $studentToken)->assertUnauthorized();
        $this->getJson('/api/v1/admin/users', $this->auth($student->refresh()))->assertOk();
    }

    public function test_account_suspension_revokes_tokens_and_blocks_login_until_reactivation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create();
        $studentToken = $this->auth($student);
        $adminToken = $this->auth($admin);
        $url = "/api/v1/admin/users/{$student->id}/status";

        $this->patchJson($url, ['status' => 'suspended'], $adminToken)->assertOk()->assertJsonPath('data.status', 'suspended');
        Auth::forgetGuards();
        $this->getJson('/api/v1/auth/me', $studentToken)->assertUnauthorized();
        $this->getJson('/api/v1/auth/me', $this->auth($student))->assertForbidden();
        Auth::forgetGuards();
        $this->loginThroughOtp( ['email' => $student->email, 'password' => 'password'])->assertUnauthorized();
        $this->patchJson($url, ['status' => 'active'], $adminToken)->assertOk()->assertJsonPath('data.status', 'active');
        Auth::forgetGuards();
        $this->loginThroughOtp( ['email' => $student->email, 'password' => 'password'])->assertOk();
    }

    public function test_last_active_admin_is_protected_from_demotion_and_suspension(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $headers = $this->auth($admin);

        $this->patchJson("/api/v1/admin/users/{$admin->id}/role", ['role' => 'student'], $headers)->assertConflict();
        $this->patchJson("/api/v1/admin/users/{$admin->id}/status", ['status' => 'suspended'], $headers)->assertConflict();
        $this->assertSame('active', $admin->refresh()->status);
        $this->assertSame('admin', $admin->role);
    }

    public function test_admin_can_replace_assignable_permissions_without_delegating_admin_access(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create();
        $headers = $this->auth($admin);

        $this->getJson('/api/v1/admin/roles', $headers)->assertOk()->assertJsonFragment(['permissions' => ['learning.access']]);
        $this->assertTrue(Gate::forUser($student)->allows('learning.access'));
        $this->putJson('/api/v1/admin/roles/student/permissions', ['permissions' => []], $headers)->assertOk();
        $this->assertFalse(Gate::forUser($student)->allows('learning.access'));
        $this->putJson('/api/v1/admin/roles/student/permissions', ['permissions' => ['accounts.manage']], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('permissions.0');
        $this->putJson('/api/v1/admin/roles/admin/permissions', ['permissions' => []], $headers)
            ->assertOk()->assertJsonPath('data.permissions', ['accounts.manage']);
        $this->assertFalse(Gate::forUser($admin)->allows('ai.generate'));
        $this->assertTrue(Gate::forUser($admin)->allows('accounts.manage'));
    }

    public function test_demo_seeder_creates_an_admin_without_overwriting_an_existing_password(): void
    {
        config(['auth.demo_admin.email' => 'admin@example.test', 'auth.demo_admin.password' => 'Demo-admin-password']);
        $this->seed(DemoAdminSeeder::class);
        config(['auth.demo_admin.password' => 'Other-admin-password']);
        $this->seed(DemoAdminSeeder::class);

        $admin = User::where('email', 'admin@example.test')->sole();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('Demo-admin-password', $admin->password));
    }

    private function auth(User $user): array
    {
        Auth::forgetGuards();

        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }
}
