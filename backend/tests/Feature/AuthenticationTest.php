<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use \Tests\Concerns\CompletesOtpLogin;
    use RefreshDatabase;

    private const PASSWORD = 'Password-demo-yang-kuat';

    public function test_registration_hashes_the_password_and_forces_the_student_role(): void
    {
        $payload = [
            'name' => 'Student Demo', 'email' => 'Student@EXAMPLE.test',
            'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD,
            'role' => 'admin', 'status' => 'suspended',
        ];

        $this->postJson('/api/v1/auth/register', $payload)->assertCreated()
            ->assertJsonPath('data.role', 'student')->assertJsonPath('data.status', 'active')
            ->assertJsonMissingPath('data.password');

        $student = User::where('email', 'student@example.test')->sole();
        $this->assertTrue(Hash::check(self::PASSWORD, $student->password));
        $this->assertNotSame(self::PASSWORD, $student->password);
        $this->postJson('/api/v1/auth/register', $payload)->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_registration_rejects_a_password_longer_than_bcrypts_byte_limit(): void
    {
        $password = str_repeat('é', 37);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Student', 'email' => 'student@example.test',
            'password' => $password, 'password_confirmation' => $password,
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_registration_treats_a_hash_shaped_password_as_plaintext(): void
    {
        $hashShapedPassword = Hash::make(self::PASSWORD);
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Student', 'email' => 'student@example.test',
            'password' => $hashShapedPassword, 'password_confirmation' => $hashShapedPassword,
        ])->assertCreated();

        $user = User::where('email', 'student@example.test')->sole();
        $this->assertTrue(Hash::check($hashShapedPassword, $user->password));
        $this->assertFalse(Hash::check(self::PASSWORD, $user->password));
    }

    public function test_login_issues_a_hashed_token_and_logout_revokes_only_that_token(): void
    {
        $student = User::factory()->create(['password' => self::PASSWORD]);
        $login = $this->loginThroughOtp( ['email' => $student->email, 'password' => self::PASSWORD])
            ->assertOk()->assertJsonPath('data.token_type', 'Bearer')->assertHeader('Cache-Control', 'no-store, private');
        $token = $login->json('data.token');
        $stored = $student->tokens()->sole();
        $this->assertSame(hash('sha256', explode('|', $token, 2)[1]), $stored->token);
        $this->assertTrue($stored->expires_at->isFuture());
        $otherToken = $student->createToken('other')->plainTextToken;

        $this->getJson('/api/v1/auth/me', $this->auth($token))->assertOk()->assertJsonPath('data.id', $student->id);
        $this->patchJson('/api/v1/auth/me', ['name' => 'Nama Baru', 'role' => 'admin'], $this->auth($token))
            ->assertOk()->assertJsonPath('data.name', 'Nama Baru')->assertJsonPath('data.role', 'student');
        $this->postJson('/api/v1/auth/logout', [], $this->auth($token))->assertNoContent();
        $this->getJson('/api/v1/auth/me', $this->auth($token))->assertUnauthorized();
        $this->getJson('/api/v1/auth/me', $this->auth($otherToken))->assertOk();
    }

    public function test_missing_or_expired_tokens_return_json_401(): void
    {
        $this->get('/api/v1/auth/me')->assertUnauthorized()->assertJsonStructure(['message']);
        $student = User::factory()->create();
        $token = $student->createToken('expired', ['*'], now()->subMinute())->plainTextToken;
        $this->getJson('/api/v1/auth/me', $this->auth($token))->assertUnauthorized();
    }

    public function test_forgot_password_does_not_disclose_accounts_and_reset_is_single_use(): void
    {
        Notification::fake();
        $student = User::factory()->create(['password' => self::PASSWORD]);
        $previousToken = $student->createToken('previous')->plainTextToken;

        $known = $this->postJson('/api/v1/auth/forgot-password', ['email' => $student->email])->assertAccepted();
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'missing@example.test'])
            ->assertAccepted()->assertExactJson($known->json());
        $notification = Notification::sent($student, ResetPassword::class)->sole();
        $this->assertStringStartsWith(config('app.frontend_url').'/reset-password?', $notification->toMail($student)->actionUrl);

        $newPassword = 'Password-demo-yang-baru';
        $payload = ['email' => $student->email, 'token' => $notification->token,
            'password' => $newPassword, 'password_confirmation' => $newPassword];

        $this->postJson('/api/v1/auth/reset-password', $payload)->assertOk();
        $this->assertTrue(Hash::check($newPassword, $student->refresh()->password));
        $this->postJson('/api/v1/auth/reset-password', $payload)->assertUnprocessable()->assertJsonValidationErrors('token');
        $this->getJson('/api/v1/auth/me', $this->auth($previousToken))->assertUnauthorized();
        Auth::forgetGuards();
        $this->loginThroughOtp( ['email' => $student->email, 'password' => self::PASSWORD])->assertUnauthorized();
        $this->loginThroughOtp( ['email' => $student->email, 'password' => $newPassword])->assertOk();
    }

    public function test_login_rate_limits_repeated_attempts_for_a_normalized_email(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->loginThroughOtp( ['email' => 'student@example.test', 'password' => 'wrong-password'])
                ->assertUnauthorized();
        }

        $this->loginThroughOtp( ['email' => 'Student@EXAMPLE.test', 'password' => 'wrong-password'])
            ->assertTooManyRequests()->assertHeader('Retry-After');
    }

    private function auth(string $token): array
    {
        Auth::forgetGuards();

        return ['Authorization' => 'Bearer '.$token];
    }
}
