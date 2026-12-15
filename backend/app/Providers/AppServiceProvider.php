<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Mail\AccountMail;
use App\Models\User;
use App\Support\AccountInput;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user) => $user->hasPermission($permission));
        }

        RateLimiter::for('registration', fn (Request $request) => [
            Limit::perMinute(5)->by('minute:'.$request->ip()),
            Limit::perHour(30)->by('hour:'.$request->ip()),
        ]);
        RateLimiter::for('auth-security', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
        RateLimiter::for('google-login', fn (Request $request) => Limit::perMinute(10)->by('google-start:'.$request->ip()));
        RateLimiter::for('google-callback', fn (Request $request) => Limit::perMinute(30)->by('google-callback:'.$request->ip()));
        RateLimiter::for('github-login', fn (Request $request) => Limit::perMinute(10)->by('github-start:'.$request->ip()));
        RateLimiter::for('github-callback', fn (Request $request) => Limit::perMinute(30)->by('github-callback:'.$request->ip()));
        RateLimiter::for('lesson-checks', fn (Request $request) => Limit::perMinute(30)->by('student:'.$request->user()->id));
        RateLimiter::for('verification-send', fn (Request $request) => [
            Limit::perMinute(1)->by('minute:'.$request->user()->id),
            Limit::perHour(6)->by('hour:'.$request->user()->id),
        ]);
        RateLimiter::for('verification-check', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));
        RateLimiter::for('verification-pending', fn (Request $request) => [
            Limit::perMinute(600)->by('verification-status-ip:'.$request->ip()),
            Limit::perMinute(60)->by('verification-status-ticket:'.hash('sha256', is_string($request->input('verification_token')) ? $request->input('verification_token') : 'invalid')),
        ]);
        RateLimiter::for('verification-resend-guest', fn (Request $request) => Limit::perHour(20)->by($request->ip()));
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(20)->by('ip:'.$request->ip()),
            Limit::perMinute(5)->by('account:'.$this->accountKey($request)),
        ]);
        RateLimiter::for('login-otp', fn (Request $request) => Limit::perMinute(20)->by('otp:'.$request->ip()));
        RateLimiter::for('login-otp-resend', fn (Request $request) => Limit::perHour(30)->by('otp-resend:'.$request->ip()));
        RateLimiter::for('forgot-password', fn (Request $request) => [
            Limit::perMinute(10)->by('ip:'.$request->ip()),
            Limit::perMinute(3)->by('account:'.$this->accountKey($request)),
        ]);
        RateLimiter::for('reset-password', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('password-change', function (Request $request) {
            if ($request->user()->status !== 'active') {
                return Limit::none();
            }

            return [
                Limit::perMinute(5)->by('user:'.$request->user()->id),
                Limit::perMinute(10)->by('ip:'.$request->ip()),
            ];
        });
        RateLimiter::for('challenge-submissions', fn (Request $request) => [
            Limit::perMinute(6)->by('student:'.$request->user()?->id),
            Limit::perMinute(30)->by('ip:'.$request->ip()),
        ]);
        RateLimiter::for('learning-ai', function (Request $request) {
            $user = $request->user();
            $permissions = $request->is('api/v1/admin/*')
                ? [Permission::ManageContent->value, Permission::GenerateAi->value]
                : [Permission::AccessLearning->value];
            if (! Gate::forUser($user)->allows($permissions)) {
                return Limit::none();
            }

            return [
                Limit::perMinute(max(1, config('gemini.requests_per_user_per_minute')))->by('user:'.$user->id),
                Limit::perMinute(max(1, config('gemini.requests_per_project_per_minute')))->by('application'),
            ];
        });

        ResetPassword::createUrlUsing(AccountMail::resetUrl(...));
        ResetPassword::toMailUsing(fn (User $user, string $token) => AccountMail::passwordReset($user, AccountMail::resetUrl($user, $token)));
        VerifyEmail::toMailUsing(fn (User $user, string $url) => AccountMail::verification($user, $url));
        VerifyEmail::createUrlUsing(function (User $user) {
            $signed = URL::temporarySignedRoute('api.v1.auth.verification.verify', now()->addMinutes((int) config('auth.verification.expire', 60)), [
                'id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification()),
            ], absolute: false);
            parse_str((string) parse_url($signed, PHP_URL_QUERY), $query);

            return rtrim(config('app.frontend_url'), '/').'/verify-email?'.http_build_query([
                'id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification()), ...$query,
            ], encoding_type: PHP_QUERY_RFC3986);
        });
    }

    private function accountKey(Request $request): string
    {
        $email = AccountInput::email($request->input('email'));

        return hash('sha256', is_string($email) ? $email : '');
    }
}
