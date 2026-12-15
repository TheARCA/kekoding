<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use PDOException;

class CheckEnvironment extends Command
{
    protected $signature = 'app:check-environment {--database : Uji koneksi database} {--production : Periksa persyaratan hosting produksi}';

    protected $description = 'Periksa konfigurasi dasar lingkungan Kekoding';

    public function handle(): int
    {
        $errors = [];
        $key = (string) config('app.key');
        $key = str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7), true) : $key;

        if ($key === false || !Encrypter::supported($key, config('app.cipher'))) {
            $errors[] = 'APP_KEY belum valid. Jalankan php artisan key:generate jika belum punya key.';
        }

        $url = (string) config('app.url');

        if (!filter_var($url, FILTER_VALIDATE_URL) || !in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)) {
            $errors[] = 'APP_URL harus berupa URL HTTP atau HTTPS.';
        }

        if ($this->option('production') || app()->environment('production')) {
            if (config('services.github.enabled') && (!\App\Services\GithubSignIn::enabled()
                || config('services.github.redirect') !== rtrim((string) config('app.url'), '/').'/auth/github/callback')) {
                $errors[] = 'Lengkapi kredensial GitHub OAuth dan arahkan callback ke APP_URL/auth/github/callback.';
            }
            if (config('services.google.enabled') && (!\App\Services\GoogleSignIn::enabled()
                || config('services.google.redirect') !== rtrim((string) config('app.url'), '/').'/auth/google/callback')) {
                $errors[] = 'Lengkapi kredensial Google OAuth dan arahkan callback ke APP_URL/auth/google/callback.';
            }
            if (config('app.env') !== 'production') {
                $errors[] = 'APP_ENV harus production pada hosting produksi.';
            }
            if (!config('session.secure') || !config('session.http_only') || config('session.same_site') !== 'lax' || config('session.domain')) {
                $errors[] = 'Cookie sesi produksi harus secure, HttpOnly, SameSite=lax dan host-only (SESSION_DOMAIN=null).';
            }
            if (!in_array(config('session.driver'), ['file', 'database'], true)) $errors[] = 'Gunakan session driver file atau database yang persisten.';
            if (!in_array(parse_url((string) config('app.frontend_url'), PHP_URL_HOST), config('sanctum.stateful', []), true)) $errors[] = 'SANCTUM_STATEFUL_DOMAINS belum mencakup domain frontend.';
            if (!filter_var(config('app.contact_email'), FILTER_VALIDATE_EMAIL) || str_ends_with((string) config('app.contact_email'), '.test')) $errors[] = 'Isi APP_CONTACT_EMAIL dengan alamat bantuan aktif.';
            if (config('challenge_runner.enabled')) $errors[] = 'Nonaktifkan CHALLENGE_RUNNER_ENABLED pada shared hosting. Aktifkan hanya setelah isolasi runtime diaudit.';
            if (!is_file(config('app.spa_index_path') ?: public_path('index.html'))) $errors[] = 'Build frontend belum terpasang di public path.';
            if (config('mail.default') === 'smtp' && (str_ends_with((string) config('mail.mailers.smtp.host'), '.invalid') || !config('mail.mailers.smtp.username') || !config('mail.mailers.smtp.password'))) $errors[] = 'Isi hostname dan kredensial SMTP produksi.';
            if (config('app.debug')) {
                $errors[] = 'APP_DEBUG harus false untuk produksi.';
            }
            foreach (['APP_URL' => config('app.url'), 'FRONTEND_URL' => config('app.frontend_url')] as $name => $address) {
                if (!filter_var($address, FILTER_VALIDATE_URL) || parse_url($address, PHP_URL_SCHEME) !== 'https'
                    || in_array(parse_url($address, PHP_URL_HOST), ['localhost', '127.0.0.1', '::1'], true)) {
                    $errors[] = $name.' harus memakai domain hosting dan HTTPS.';
                }
            }
            if (!config('security.captcha.enabled') || !config('security.captcha.site_key') || !config('security.captcha.secret_key')) {
                $errors[] = 'Aktifkan reCAPTCHA dan isi site key serta secret key produksi.';
            }
            $hostname = parse_url((string) config('app.frontend_url'), PHP_URL_HOST);
            if (!in_array($hostname, config('security.captcha.hostnames'), true)
                || array_intersect(['localhost', '127.0.0.1', '::1'], config('security.captcha.hostnames'))) {
                $errors[] = 'RECAPTCHA_HOSTNAMES harus berisi domain frontend produksi tanpa hostname lokal.';
            }
            if (config('mail.default') !== 'smtp') $errors[] = 'OTP login produksi memerlukan MAIL_MAILER=smtp.';
            if (in_array(config('mail.default'), ['log', 'array'], true)
                || !filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL)
                || str_ends_with((string) config('mail.from.address'), '.test')) {
                $errors[] = 'Konfigurasikan layanan email dan alamat pengirim produksi untuk verifikasi akun.';
            }
        }

        $connection = config('database.default');

        if (!config("database.connections.{$connection}")) {
            $errors[] = 'DB_CONNECTION tidak menunjuk ke koneksi yang terdaftar.';
        } elseif ($connection === 'mysql' && !config('database.connections.mysql.url')) {
            $mysql = config('database.connections.mysql');

            if (empty($mysql['host']) || empty($mysql['database']) || empty($mysql['username']) ||
                !filter_var($mysql['port'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]])) {
                $errors[] = 'Periksa DB_HOST, DB_DATABASE, DB_USERNAME, dan DB_PORT untuk MySQL.';
            }
        }

        foreach ($errors as $error) {
            $this->error($error);
        }

        if ($errors !== []) {
            return self::FAILURE;
        }

        if ($this->option('database')) {
            try {
                DB::connection()->select('SELECT 1');
                if (!DB::connection()->getSchemaBuilder()->hasTable('login_otp_challenges') || !DB::connection()->getSchemaBuilder()->hasTable('email_verification_requests')) {
                    $this->error('Tabel OTP/verifikasi belum lengkap. Jalankan php artisan migrate --force.');
                    return self::FAILURE;
                }
            } catch (PDOException) {
                $this->error('Database tidak terhubung. Periksa layanan database dan konfigurasi koneksi.');

                return self::FAILURE;
            }
        }

        $this->info('Konfigurasi lingkungan valid.');

        return self::SUCCESS;
    }
}
