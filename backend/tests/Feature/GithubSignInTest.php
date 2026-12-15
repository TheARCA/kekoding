<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\GithubOAuthProvider;
use App\Services\GithubSignIn;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class GithubSignInTest extends TestCase
{
    use RefreshDatabase;

    private array $history = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.github' => ['enabled'=>true,'client_id'=>'github-client','client_secret'=>'github-secret',
            'redirect'=>'http://localhost/auth/github/callback'], 'app.frontend_url'=>'http://localhost','sanctum.stateful'=>['localhost']]);
        $this->withHeader('Origin','http://localhost');
        Notification::fake();
    }

    private function fakeProvider(array $emails = [], array $profile = []): void
    {
        $handler=HandlerStack::create(new MockHandler([
            new Response(200,[],json_encode(['access_token'=>'github-transient-token','token_type'=>'Bearer'])),
            new Response(200,[],json_encode(array_replace(['id'=>12345,'node_id'=>'node-id','login'=>'learner','name'=>'GitHub Learner',
                'email'=>'public-but-untrusted@example.test','avatar_url'=>'https://avatars.example.test/test.png'],$profile))),
            new Response(200,[],json_encode($emails ?: [['email'=>'learner@example.test','primary'=>true,'verified'=>true]])),
        ]));
        $handler->push(Middleware::history($this->history));
        $this->partialMock(GithubSignIn::class,function($mock)use($handler){
            $mock->shouldReceive('provider')->andReturnUsing(fn(Request $request)=>(new GithubOAuthProvider($request,'github-client','github-secret',
                'http://localhost/auth/github/callback'))->enablePKCE()->setHttpClient(new Client(['handler'=>$handler])));
        });
    }

    private function start(array $data = []): array
    {
        $r=$this->postJson('/api/v1/auth/github',$data)->assertOk()->assertHeader('Cache-Control','no-store, private');
        $this->assertSame('github.com',parse_url($r->json('data.url'),PHP_URL_HOST));
        parse_str(parse_url($r->json('data.url'),PHP_URL_QUERY),$query);
        return $query;
    }

    private function oauthCallback(array $start, array $extra = [])
    {
        return $this->get('/auth/github/callback?'.http_build_query(array_replace(['code'=>'github-code','state'=>$start['state']],$extra)))
            ->assertRedirect('http://localhost/auth/github/complete')->assertHeader('Referrer-Policy','no-referrer');
    }

    public function test_configuration_does_not_expose_secrets_and_disabled_github_is_unavailable(): void
    {
        $this->getJson('/api/v1/auth/security')->assertOk()->assertJsonPath('data.github.enabled',true)->assertDontSee('github-secret');
        config(['services.github.client_secret'=>null]);
        $this->getJson('/api/v1/auth/security')->assertJsonPath('data.github.enabled',false);
        $this->postJson('/api/v1/auth/github')->assertNotFound();
    }

    public function test_new_github_account_requires_mailbox_verification_and_never_receives_an_api_token(): void
    {
        $this->fakeProvider();$q=$this->start();
        $this->assertSame('user:email',$q['scope']);$this->assertSame('S256',$q['code_challenge_method']);
        $verifier=session('github.verifier');
        $this->oauthCallback($q)->assertSessionHas('github.result.verification.email','learner@example.test');
        $user=User::sole();$this->assertSame('student',$user->role);$this->assertSame('12345',$user->github_id);
        $this->assertFalse($user->hasVerifiedEmail());$this->assertGuest('web');$this->assertDatabaseCount('personal_access_tokens',0);
        Notification::assertSentTo($user,VerifyEmail::class);
        $this->assertCount(3,$this->history);
        $this->assertSame('/user/emails',$this->history[2]['request']->getUri()->getPath());
        parse_str((string)$this->history[0]['request']->getBody(),$fields);
        $this->assertSame($verifier,$fields['code_verifier']);$this->assertSame('github-code',$fields['code']);
        $this->getJson('/api/v1/auth/github/result')->assertOk()->assertJsonPath('data.verification.email','learner@example.test')->assertDontSee('github-transient-token');
        $this->getJson('/api/v1/auth/github/result')->assertJsonPath('data.error','session_expired');
    }

    public function test_only_the_primary_verified_email_is_used_even_when_the_public_email_is_present(): void
    {
        $this->fakeProvider([['email'=>'unverified@example.test','primary'=>false,'verified'=>false],
            ['email'=>'primary@example.test','primary'=>true,'verified'=>true]]);
        $this->oauthCallback($this->start())->assertSessionHas('github.result.verification.email','primary@example.test');
        $this->assertDatabaseHas('users',['email'=>'primary@example.test']);
        $this->assertDatabaseMissing('users',['email'=>'public-but-untrusted@example.test']);
    }

    public function test_unverified_primary_email_or_noreply_address_cannot_create_an_account(): void
    {
        $this->fakeProvider([['email'=>'learner@example.test','primary'=>true,'verified'=>false]]);
        $this->oauthCallback($this->start())->assertSessionHas('github.result.error','identity_invalid');
        $this->assertDatabaseCount('users',0);
        $this->fakeProvider([['email'=>'123+learner@users.noreply.github.com','primary'=>true,'verified'=>true]]);
        $this->oauthCallback($this->start())->assertSessionHas('github.result.error','identity_invalid');
        $this->assertDatabaseCount('users',0);
    }

    public function test_an_existing_email_is_not_silently_linked_even_when_the_local_account_is_verified(): void
    {
        $user=User::factory()->create(['email'=>'learner@example.test']);$this->fakeProvider();
        $this->oauthCallback($this->start())->assertSessionHas('github.result.error','account_link_required');
        $this->assertNull($user->refresh()->github_id);$this->assertGuest('web');$this->assertDatabaseCount('users',1);
    }

    public function test_explicit_profile_link_preserves_the_existing_user_and_authorization(): void
    {
        $user=User::factory()->create(['email'=>'learner@example.test','role'=>'admin','name'=>'Original Name']);$password=$user->password;
        $this->actingAs($user,'web');$this->fakeProvider();
        $this->oauthCallback($this->start(['link'=>true]))->assertSessionHas('github.result.success',true)
            ->assertSessionHas('github.result.destination','/profile#account-security');
        $this->assertSame('12345',$user->refresh()->github_id);$this->assertSame('admin',$user->role);
        $this->assertSame('Original Name',$user->name);$this->assertSame($password,$user->password);$this->assertDatabaseCount('users',1);
        $this->getJson('/api/v1/auth/me')->assertJsonPath('data.github_connected',true)->assertJsonMissingPath('data.github_id');
    }

    public function test_a_profile_link_cannot_attach_another_email_or_overwrite_an_existing_subject(): void
    {
        $user=User::factory()->create(['email'=>'different@example.test']);$this->actingAs($user,'web');$this->fakeProvider();
        $this->oauthCallback($this->start(['link'=>true]))->assertSessionHas('github.result.error','account_link_conflict');
        $this->assertNull($user->refresh()->github_id);
        $user->forceFill(['email'=>'learner@example.test','github_id'=>'99999'])->save();$this->fakeProvider();
        $this->oauthCallback($this->start(['link'=>true]))->assertSessionHas('github.result.error','account_link_conflict');
        $this->assertSame('99999',$user->refresh()->github_id);
    }

    public function test_guest_unverified_and_changed_session_cannot_use_profile_link(): void
    {
        $this->postJson('/api/v1/auth/github',['link'=>true])->assertForbidden();
        $user=User::factory()->unverified()->create(['email'=>'learner@example.test']);$this->actingAs($user,'web');
        $this->postJson('/api/v1/auth/github',['link'=>true])->assertForbidden();
        $user->markEmailAsVerified();$this->fakeProvider();$q=$this->start(['link'=>true]);
        Auth::guard('web')->logout();Auth::forgetGuards();
        $this->oauthCallback($q)->assertSessionHas('github.result.error','session_expired');$this->assertNull($user->refresh()->github_id);
    }

    public function test_verified_linked_account_can_log_in_without_email_otp_and_suspended_account_is_rejected(): void
    {
        $user=User::factory()->create(['email'=>'learner@example.test','github_id'=>'12345']);$this->fakeProvider();
        $this->oauthCallback($this->start(['from'=>'/courses/html']))->assertSessionHas('github.result.success',true);
        $this->assertAuthenticatedAs($user,'web');$this->assertDatabaseCount('login_otp_challenges',0);
        Auth::guard('web')->logout();Auth::forgetGuards();$user->forceFill(['status'=>'suspended'])->save();$this->fakeProvider();
        $this->oauthCallback($this->start())->assertSessionHas('github.result.error','account_unavailable');$this->assertGuest('web');
    }

    public function test_state_cannot_be_replayed_and_github_does_not_consume_google_state_or_verifier(): void
    {
        $this->fakeProvider();$this->withSession(['state'=>'google-state','code_verifier'=>'google-verifier']);$q=$this->start();
        $this->oauthCallback($q,['state'=>'wrong'])->assertSessionHas('github.result.error','session_expired')
            ->assertSessionHas('state','google-state')->assertSessionHas('code_verifier','google-verifier');
        $this->assertCount(0,$this->history);$this->assertDatabaseCount('users',0);
        $q=$this->start();$this->oauthCallback($q)->assertSessionHas('state','google-state')->assertSessionHas('code_verifier','google-verifier');
        $this->oauthCallback($q)->assertSessionHas('github.result.error','session_expired');$this->assertCount(3,$this->history);
    }

    public function test_expired_cancelled_and_cross_site_redirect_attempts_are_safe(): void
    {
        $this->fakeProvider();$q=$this->start(['from'=>'//evil.example']);$this->assertNull(session('github.flow.destination'));
        $this->oauthCallback($q,['error'=>'access_denied'])->assertSessionHas('github.result.error','cancelled');$this->assertCount(0,$this->history);
        $q=$this->start();$this->travel(11)->minutes();
        $this->oauthCallback($q)->assertSessionHas('github.result.error','session_expired');$this->assertCount(0,$this->history);
    }
}
