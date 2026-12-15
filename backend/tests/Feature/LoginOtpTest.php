<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\LoginOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class LoginOtpTest extends TestCase
{
    use RefreshDatabase;
    private const PASSWORD = 'SecureTestPassword12345';

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    private function start(User $user): array
    {
        $response = $this->postJson('/api/v1/auth/login', ['email'=>$user->email,'password'=>self::PASSWORD])
            ->assertOk()->assertJsonPath('data.requires_otp',true)->assertJsonMissingPath('data.token')->assertJsonMissingPath('data.user');
        return [$response->json('data.challenge_token'), Notification::sent($user, LoginOtpNotification::class)->last()->code];
    }

    private function verify(string $challenge, string $code)
    {
        return $this->postJson('/api/v1/auth/login/otp', ['challenge_token'=>$challenge,'code'=>$code]);
    }

    public function test_password_only_cannot_authenticate_and_code_is_hashed_single_use(): void
    {
        $user=User::factory()->create(['password'=>self::PASSWORD]);
        [$challenge,$code]=$this->start($user);
        $this->assertGuest('web');
        $this->assertDatabaseCount('personal_access_tokens',0);
        $row=DB::table('login_otp_challenges')->sole();
        $this->assertSame(hash('sha256',$challenge),$row->challenge_hash);
        $this->assertNotSame($code,$row->code_hash);
        $this->assertTrue(Hash::check($code,$row->code_hash));
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->verify($challenge,$code)->assertOk()->assertJsonPath('data.user.id',$user->id)->assertJsonPath('data.token_type','Bearer');
        Auth::forgetGuards();
        $this->verify($challenge,$code)->assertUnauthorized();
        $this->assertDatabaseCount('personal_access_tokens',1);
        $this->assertDatabaseCount('login_otp_challenges',0);
    }

    public function test_expiry_and_account_or_password_changes_reject_pending_codes(): void
    {
        $user=User::factory()->create(['password'=>self::PASSWORD]);
        [$challenge,$code]=$this->start($user);
        $this->travel(5)->minutes();
        $this->verify($challenge,$code)->assertStatus(410);
        $this->travelBack();
        $user->update(['password'=>'ChangedPassword12345']);
        $this->verify($challenge,$code)->assertUnauthorized();
        $this->assertDatabaseCount('personal_access_tokens',0);
    }

    public function test_attempt_limit_survives_resend_and_new_password_submission(): void
    {
        $user=User::factory()->create(['password'=>self::PASSWORD]);
        [$challenge,$code]=$this->start($user);
        $wrong=$code==='000000'?'000001':'000000';
        for($i=0;$i<3;$i++)$this->verify($challenge,$wrong)->assertUnprocessable();
        $this->assertSame(3,DB::table('login_otp_challenges')->value('attempts'));
        $this->travel(61)->seconds();
        $this->postJson('/api/v1/auth/login/otp/resend',['challenge_token'=>$challenge])->assertOk();
        $this->assertSame(3,DB::table('login_otp_challenges')->value('attempts'));
        $current=Notification::sent($user,LoginOtpNotification::class)->last()->code;
        $wrong=$current==='000000'?'000001':'000000';
        $this->verify($challenge,$wrong)->assertUnprocessable();
        $this->verify($challenge,$wrong)->assertTooManyRequests()->assertHeader('Retry-After');
        $current=Notification::sent($user,LoginOtpNotification::class)->last()->code;
        $this->verify($challenge,$current)->assertTooManyRequests();
        $this->postJson('/api/v1/auth/login',['email'=>$user->email,'password'=>self::PASSWORD])->assertTooManyRequests();
        $this->assertDatabaseCount('personal_access_tokens',0);
    }

    public function test_resend_obeys_cooldown_invalidates_old_code_and_does_not_extend_expiry(): void
    {
        $user=User::factory()->create(['password'=>self::PASSWORD]);
        [$challenge,$old]=$this->start($user);
        $expiry=DB::table('login_otp_challenges')->value('expires_at');
        $this->postJson('/api/v1/auth/login/otp/resend',['challenge_token'=>$challenge])->assertTooManyRequests();
        $this->travel(61)->seconds();
        $this->postJson('/api/v1/auth/login/otp/resend',['challenge_token'=>$challenge])->assertOk();
        $new=Notification::sent($user,LoginOtpNotification::class)->last()->code;
        $this->assertSame($expiry,DB::table('login_otp_challenges')->value('expires_at'));
        $this->assertNotSame($old,$new);
        $this->verify($challenge,$old)->assertUnprocessable();
        $this->verify($challenge,$new)->assertOk();
    }

    public function test_suspended_user_and_different_client_mode_cannot_complete_challenge(): void
    {
        $user=User::factory()->create(['password'=>self::PASSWORD]);
        [$challenge,$code]=$this->start($user);
        $this->postJson('/api/v1/auth/login/otp',['challenge_token'=>$challenge,'code'=>$code],[
            'X-Kekoding-Client'=>'web','Origin'=>'http://localhost:5173',
        ])->assertUnauthorized();
        $user->forceFill(['status'=>'suspended'])->save();
        $this->verify($challenge,$code)->assertUnauthorized();
    }

    public function test_delivery_failure_is_closed_and_does_not_leave_a_usable_challenge(): void
    {
        Notification::shouldReceive('send')->andThrow(new TransportException('Sensitive SMTP transcript must not escape'));
        $user=User::factory()->create(['password'=>self::PASSWORD]);
        $this->postJson('/api/v1/auth/login',['email'=>$user->email,'password'=>self::PASSWORD])
            ->assertServiceUnavailable()->assertDontSee('Sensitive SMTP transcript');
        $this->assertDatabaseCount('login_otp_challenges',0);
        $this->assertDatabaseCount('personal_access_tokens',0);
        $this->assertGuest('web');
    }
    public function test_new_login_rotates_the_challenge_and_keeps_the_failure_budget(): void
    {
        $user=User::factory()->create(['password'=>self::PASSWORD]);
        [$old,$code]=$this->start($user);
        $wrong=$code==='000000'?'000001':'000000';
        $this->verify($old,$wrong)->assertUnprocessable();
        $this->travel(61)->seconds();
        [$current,$newCode]=$this->start($user);
        $this->assertNotSame($old,$current);
        $this->assertSame(1,DB::table('login_otp_challenges')->value('attempts'));
        $this->verify($old,$code)->assertUnauthorized();
        $this->verify($current,$newCode)->assertOk();
    }

    public function test_resend_cap_and_pruning_do_not_remove_active_challenges(): void
    {
        $user=User::factory()->create(['password'=>self::PASSWORD]);
        [$challenge]=$this->start($user);
        for($i=0;$i<2;$i++){
            $this->travel(61)->seconds();
            $this->postJson('/api/v1/auth/login/otp/resend',['challenge_token'=>$challenge])->assertOk();
        }
        $this->travel(61)->seconds();
        $this->postJson('/api/v1/auth/login/otp/resend',['challenge_token'=>$challenge])->assertTooManyRequests();
        $this->artisan('app:prune-login-otp')->assertExitCode(0);
        $this->assertDatabaseCount('login_otp_challenges',1);
        $this->travel(5)->minutes();
        $this->artisan('app:prune-login-otp')->assertExitCode(0);
        $this->assertDatabaseCount('login_otp_challenges',0);
    }

    public function test_codes_keep_leading_zeroes_and_are_not_rendered_into_api_payloads(): void
    {
        $user=User::factory()->create(['password'=>self::PASSWORD]);
        [$challenge]=$this->start($user);
        DB::table('login_otp_challenges')->where('user_id',$user->id)->update(['code_hash'=>Hash::make('012345')]);
        $this->verify($challenge,'012345')->assertOk()->assertJsonMissingPath('data.code');
    }

    public function test_failed_resend_keeps_the_previous_code_valid_and_does_not_leak_the_transcript(): void
    {
        $user=User::factory()->create(['password'=>self::PASSWORD]);
        [$challenge,$code]=$this->start($user);
        $this->travel(61)->seconds();
        Notification::shouldReceive('send')->andThrow(new TransportException('SMTP transcript secret'));
        $this->postJson('/api/v1/auth/login/otp/resend',['challenge_token'=>$challenge])
            ->assertServiceUnavailable()->assertDontSee('SMTP transcript secret');
        $this->assertSame(1,DB::table('login_otp_challenges')->value('send_count'));
        $this->verify($challenge,$code)->assertOk();
    }

    public function test_log_transport_is_refused_without_exposing_or_persisting_a_code(): void
    {
        config(['mail.default'=>'log']);
        $user=User::factory()->create(['password'=>self::PASSWORD]);
        $this->postJson('/api/v1/auth/login',['email'=>$user->email,'password'=>self::PASSWORD])
            ->assertServiceUnavailable()->assertHeader('Cache-Control','no-store, private');
        Notification::assertNothingSent();
        $this->assertDatabaseCount('login_otp_challenges',0);
    }

    public function test_an_old_challenge_cannot_authenticate_an_unverified_account(): void
    {
        $user=User::factory()->create(['password'=>self::PASSWORD]);
        [$challenge,$code]=$this->start($user);
        $user->forceFill(['email_verified_at'=>null])->save();
        $this->verify($challenge,$code)->assertUnauthorized();
        $this->assertDatabaseCount('personal_access_tokens',0);
        $this->postJson('/api/v1/auth/login',['email'=>$user->email,'password'=>self::PASSWORD])->assertOk()->assertJsonPath('data.requires_verification',true);
    }

}
