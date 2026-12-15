<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use \Tests\Concerns\CompletesOtpLogin;
    use RefreshDatabase;

    private const OLD_PASSWORD = 'Password-lama-yang-kuat';
    private const NEW_PASSWORD = 'Password-baru-yang-kuat';

    private function headers(string $token): array
    {
        Auth::forgetGuards();

        return ['Authorization' => 'Bearer '.$token];
    }

    private function payload(array $changes = []): array
    {
        return array_replace(['current_password' => self::OLD_PASSWORD, 'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD], $changes);
    }

    public function test_profile_updates_only_its_owners_name_without_changing_email_or_privileges(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $token = $user->createToken('profile')->plainTextToken;
        $this->getJson('/api/v1/auth/me', $this->headers($token))->assertOk()->assertJsonPath('data.id', $user->id)
            ->assertJsonMissingPath('data.password')->assertHeader('Cache-Control', 'no-store, private');
        $this->patchJson('/api/v1/auth/me', ['name' => '  Nama baru  ', 'email' => $other->email, 'role' => 'admin', 'status' => 'suspended', 'email_verified_at' => null], $this->headers($token))
            ->assertOk()->assertJsonPath('data.name', 'Nama baru')->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.role', 'student')->assertJsonPath('data.email_verified', true);
        $this->assertSame($other->name, $other->fresh()->name);
        $this->patchJson('/api/v1/auth/me', ['name' => '   '], $this->headers($token))->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    public function test_password_change_revokes_all_own_tokens_and_previous_reset_links_but_keeps_other_accounts(): void
    {
        $user = User::factory()->create(['password' => self::OLD_PASSWORD]);
        $token = $user->createToken('current')->plainTextToken;
        $second = $user->createToken('other-device')->plainTextToken;
        $other = User::factory()->create();
        $otherToken = $other->createToken('other-user')->plainTextToken;
        $reset = Password::broker()->createToken($user);
        $this->putJson('/api/v1/auth/password', $this->payload(), $this->headers($token))->assertOk()
            ->assertJsonStructure(['data' => ['message']])->assertHeader('Cache-Control', 'no-store, private');
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
        $this->assertFalse(Password::broker()->tokenExists($user, $reset));
        $this->assertNotEmpty($user->fresh()->remember_token);
        $this->getJson('/api/v1/auth/me', $this->headers($token))->assertUnauthorized();
        $this->getJson('/api/v1/auth/me', $this->headers($second))->assertUnauthorized();
        $this->getJson('/api/v1/auth/me', $this->headers($otherToken))->assertOk();
        Auth::forgetGuards();
        $this->loginThroughOtp( ['email' => $user->email, 'password' => self::OLD_PASSWORD])->assertUnauthorized();
        $this->loginThroughOtp( ['email' => $user->email, 'password' => self::NEW_PASSWORD])->assertOk()->assertJsonPath('data.user.id', $user->id);
    }

    public function test_invalid_changes_leave_password_and_tokens_unchanged(): void
    {
        $user = User::factory()->create(['password' => self::OLD_PASSWORD]);
        $hash = $user->password;
        $token = $user->createToken('profile')->plainTextToken;
        $this->putJson('/api/v1/auth/password', $this->payload(['current_password' => 'wrong-password']), $this->headers($token))->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->putJson('/api/v1/auth/password', $this->payload(['password' => self::OLD_PASSWORD, 'password_confirmation' => self::OLD_PASSWORD]), $this->headers($token))->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->putJson('/api/v1/auth/password', $this->payload(['password' => 'short', 'password_confirmation' => 'short']), $this->headers($token))->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->putJson('/api/v1/auth/password', $this->payload(['password_confirmation' => 'does-not-match']), $this->headers($token))->assertUnprocessable()->assertJsonValidationErrors('password');
        $long = str_repeat('é', 37);
        $this->putJson('/api/v1/auth/password', $this->payload(['password' => $long, 'password_confirmation' => $long]), $this->headers($token))->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertSame($hash, $user->fresh()->password);
        $this->getJson('/api/v1/auth/me', $this->headers($token))->assertOk();
    }

    public function test_passwords_keep_spaces_and_hash_shaped_input_is_hashed_as_plaintext(): void
    {
        $old = '  Password dengan spasi  ';
        $user = User::factory()->unverified()->create(['password' => $old]);
        $token = $user->createToken('unverified-profile')->plainTextToken;
        $new = Hash::make(self::NEW_PASSWORD);
        $this->putJson('/api/v1/auth/password', $this->payload(['current_password' => $old, 'password' => $new, 'password_confirmation' => $new]), $this->headers($token))->assertOk();
        $this->assertTrue(Hash::check($new, $user->fresh()->password));
        $this->assertFalse(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_password_change_requires_an_active_session_and_throttles_failed_current_passwords(): void
    {
        $this->putJson('/api/v1/auth/password', $this->payload())->assertUnauthorized();
        $user = User::factory()->create(['password' => self::OLD_PASSWORD]);
        $token = $user->createToken('profile')->plainTextToken;
        for ($i = 0; $i < 5; $i++) {
            $this->putJson('/api/v1/auth/password', $this->payload(['current_password' => 'wrong-password']), $this->headers($token))->assertUnprocessable();
        }
        $this->putJson('/api/v1/auth/password', $this->payload(), $this->headers($token))->assertTooManyRequests()->assertHeader('Retry-After');
        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $user->fresh()->password));
        $user->forceFill(['status' => 'suspended'])->save();
        $this->putJson('/api/v1/auth/password', $this->payload(), $this->headers($token))->assertForbidden();
    }
}
