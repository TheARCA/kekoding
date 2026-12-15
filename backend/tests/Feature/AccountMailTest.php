<?php

namespace Tests\Feature;

use App\Mail\AccountMail;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AccountMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_branded_verification_email_retains_signed_url_and_configured_expiration(): void
    {
        $this->freezeTime();
        config(['app.frontend_url' => 'https://kekoding.example', 'auth.verification.expire' => 45]);
        $user = User::factory()->create(['name' => 'Ayu & Reza', 'email_verified_at' => null]);
        $message = (new VerifyEmail)->toMail($user);
        $this->assertSame('Verifikasi emailmu — Kekoding', $message->subject);
        $this->assertStringStartsWith('https://kekoding.example/verify-email?', $message->actionUrl);
        parse_str(parse_url($message->actionUrl, PHP_URL_QUERY), $query);
        $this->assertSame($user->id, (int) $query['id']);
        $this->assertSame(sha1($user->email), $query['hash']);
        $this->assertSame(now()->addMinutes(45)->timestamp, (int) $query['expires']);
        $request = Request::create('/api/v1/auth/email/verify/'.$user->id.'/'.$query['hash'].'?'.http_build_query([
            'expires' => $query['expires'], 'signature' => $query['signature'],
        ]));
        $this->assertTrue(URL::hasValidSignature($request, absolute: false));
        $html = view($message->view['html'], $message->data())->render();
        $this->assertStringContainsString('45 menit', $html);
        $this->assertStringContainsString('Verifikasi email', $html);
        $this->assertStringContainsString(e($message->actionUrl), $html);
        $this->assertStringContainsString('Halo, Ayu &amp; Reza!', $html);
    }

    public function test_reset_email_is_multipart_escapes_names_and_keeps_plain_text_url_intact(): void
    {
        config(['mail.default' => 'array', 'app.frontend_url' => 'https://kekoding.example', 'auth.passwords.users.expire' => 30]);
        $name = '<img src=x onerror=alert(1)> Ayu & Reza';
        $user = User::factory()->create(['name' => $name, 'email' => 'ayu+belajar@example.test']);
        $notification = new ResetPassword('test-token-without-real-credentials');
        $message = $notification->toMail($user);
        $this->assertSame('Atur ulang passwordmu — Kekoding', $message->subject);
        $this->assertSame(AccountMail::resetUrl($user, $notification->token), $message->actionUrl);
        $this->assertStringContainsString('email=ayu%2Bbelajar%40example.test', $message->actionUrl);
        $user->notify($notification);
        $sent = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $html = $sent->getHtmlBody();
        $text = $sent->getTextBody();
        $this->assertSame($message->subject, $sent->getSubject());
        $this->assertStringContainsString('30 menit', $html);
        $this->assertStringContainsString('Atur ulang password', $html);
        $this->assertStringContainsString(e($name), $html);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringContainsString($name, $text);
        $this->assertStringContainsString($message->actionUrl, $text);
        $this->assertStringNotContainsString('&amp;', $text);
        $this->assertStringNotContainsString('<table', $text);
        $this->assertStringContainsString('Passwordmu tetap sama', $text);
    }

    public function test_mail_has_no_remote_assets_and_only_shows_configured_support_contact(): void
    {
        $user = User::factory()->make(['name' => 'Pelajar']);
        config(['app.contact_email' => null]);
        $message = AccountMail::verification($user, 'https://kekoding.example/verify-email?example=1');
        $html = view($message->view['html'], $message->data())->render();
        $this->assertStringNotContainsString('mailto:', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('@font-face', $html);
        config(['app.contact_email' => 'bantuan@example.test']);
        $message = AccountMail::verification($user, 'https://kekoding.example/verify-email?example=1');
        $this->assertStringContainsString('mailto:bantuan@example.test', view($message->view['html'], $message->data())->render());
    }
    public function test_login_otp_email_has_literal_code_and_no_activation_or_reset_action(): void
    {
        $user=User::factory()->make(['name'=>'Ayu']);
        $message=AccountMail::loginOtp($user,'012345',5);
        $html=view($message->view['html'],$message->data())->render();
        $text=view($message->view['text'],$message->data())->render();
        $this->assertSame('Kode login Kekoding',$message->subject);
        $this->assertStringNotContainsString('012345',$message->subject);
        $this->assertStringContainsString('012345',$html);
        $this->assertStringContainsString('KODE LOGIN SEKALI PAKAI: 012345',$text);
        $this->assertStringContainsString('5 menit',$text);
        $this->assertStringNotContainsString('class="email-button"',$html);
        $this->assertStringNotContainsString('Tombol tidak bekerja',$html);
    }

}
