<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

class AccountMail
{
    public static function resetUrl(User $user, string $token): string
    {
        return rtrim(config('app.frontend_url'), '/').'/reset-password?'.http_build_query([
            'token' => $token, 'email' => $user->getEmailForPasswordReset(),
        ], encoding_type: PHP_QUERY_RFC3986);
    }

    public static function verification(User $user, string $url): MailMessage
    {
        return self::message($user, $url, [
            'subject' => 'Verifikasi emailmu — Kekoding',
            'preheader' => 'Satu langkah lagi untuk mengaktifkan akun dan mulai belajar di Kekoding.',
            'eyebrow' => 'AKTIVASI AKUN',
            'title' => 'Satu langkah lagi.',
            'intro' => 'Terima kasih sudah bergabung di Kekoding. Konfirmasi alamat emailmu untuk mengaktifkan akun dan mulai belajar.',
            'action' => 'Verifikasi email',
            'expiration' => (int) config('auth.verification.expire', 60),
            'note' => 'Setelah terverifikasi, kamu bisa mengikuti kelas, mencoba kode, dan menyimpan progres belajarmu.',
            'security' => 'Kalau kamu tidak membuat akun Kekoding, abaikan email ini.',
            'accent' => '#d9eefb',
            'number' => '01',
        ]);
    }

    public static function passwordReset(User $user, string $url): MailMessage
    {
        $broker = config('auth.defaults.passwords', 'users');

        return self::message($user, $url, [
            'subject' => 'Atur ulang passwordmu — Kekoding',
            'preheader' => 'Gunakan tautan ini untuk membuat password baru. Abaikan jika bukan kamu yang meminta.',
            'eyebrow' => 'PEMULIHAN AKUN',
            'title' => 'Kembali ke akunmu.',
            'intro' => 'Kami menerima permintaan untuk mengatur ulang password akun Kekoding-mu. Gunakan tombol di bawah untuk membuat password baru.',
            'action' => 'Atur ulang password',
            'expiration' => (int) config('auth.passwords.'.$broker.'.expire', 60),
            'note' => 'Pilih password yang kuat dan hanya kamu gunakan untuk akun ini. Jangan bagikan tautan ini kepada siapa pun.',
            'security' => 'Tidak meminta reset password? Abaikan email ini. Passwordmu tetap sama sampai kamu membuat yang baru.',
            'accent' => '#e9ddf8',
            'number' => '02',
        ]);
    }

    public static function loginOtp(User $user, #[\SensitiveParameter] string $code, int $minutes): MailMessage
    {
        return self::message($user, rtrim(config('app.frontend_url'), '/').'/login', [
            'subject' => 'Kode login Kekoding',
            'preheader' => 'Gunakan kode sekali pakai ini untuk menyelesaikan login akunmu.',
            'eyebrow' => 'VERIFIKASI LOGIN', 'title' => 'Ini kode masukmu.',
            'intro' => 'Masukkan kode berikut pada halaman login yang baru kamu buka. Jangan bagikan kode ini kepada siapa pun.',
            'action' => 'Buka halaman masuk', 'expiration' => $minutes, 'otp' => $code,
            'note' => 'Kekoding tidak akan meminta kode ini melalui chat atau telepon. Masukkan kode hanya di halaman login Kekoding.',
            'security' => 'Tidak sedang mencoba masuk? Jangan gunakan atau bagikan kode ini. Pertimbangkan mengganti password akunmu jika permintaan ini bukan darimu.',
            'accent' => '#fff0b5', 'number' => '03',
        ]);
    }

    private static function message(User $user, string $url, array $content): MailMessage
    {
        $name = trim($user->name);
        $greeting = $name !== '' ? 'Halo, '.$name.'!' : 'Halo!';
        $base = rtrim(config('app.frontend_url'), '/');
        $contact = config('app.contact_email');

        return (new MailMessage)
            ->subject($content['subject'])
            ->greeting($greeting)
            ->line($content['intro'])
            ->action($content['action'], $url)
            ->line($content['security'])
            ->view(['html' => 'mail.account', 'text' => 'mail.account-text'], $content + [
                'greeting' => $greeting,
                'actionUrl' => $url,
                'homeUrl' => $base.'/',
                'privacyUrl' => $base.'/privacy',
                'siteHost' => parse_url($base, PHP_URL_HOST),
                'contactEmail' => filter_var($contact, FILTER_VALIDATE_EMAIL) ? $contact : null,
                'year' => now()->year,
            ]);
    }
}
