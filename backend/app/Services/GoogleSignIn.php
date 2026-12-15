<?php

namespace App\Services;

use App\Models\User;
use App\Support\AccountInput;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as GoogleUser;

class GoogleSignIn
{
    public static function enabled(): bool
    {
        return (bool) config('services.google.enabled')
            && filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }

    public function provider(Request $request): GoogleProvider
    {
        return (new GoogleProvider($request, config('services.google.client_id'),
            config('services.google.client_secret'), config('services.google.redirect'),
            ['timeout' => 12, 'connect_timeout' => 5]))
            ->enablePKCE()->setScopes(['openid', 'profile', 'email']);
    }

    public function account(GoogleUser $identity): User
    {
        $id = $identity->getId();
        $email = AccountInput::email($identity->getEmail());
        $raw = $identity->getRaw();
        if (!is_string($id) || !preg_match('/\A[A-Za-z0-9_-]{1,255}\z/', $id)
            || !is_string($email) || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || ($raw['email_verified'] ?? false) !== true) {
            throw new DomainException('identity_invalid');
        }

        // Google is authoritative for Gmail and verified Workspace domains.
        // Other Google-account emails need our own verification before access.
        $domain = substr(strrchr($email, '@'), 1);
        $workspace = $raw['hd'] ?? null;
        $authoritative = $domain === 'gmail.com'
            || (is_string($workspace) && $workspace !== '' && strtolower($workspace) === $domain);

        return DB::transaction(function () use ($id, $email, $identity, $authoritative) {
            $user = User::where('google_id', $id)->lockForUpdate()->first();
            if ($user) {
                if ($user->status !== 'active') throw new DomainException('account_unavailable');
                return $user;
            }

            $user = User::where('email', $email)->lockForUpdate()->first();
            if ($user) {
                if ($user->status !== 'active') throw new DomainException('account_unavailable');
                // Never attach a provider to an unverified/pre-registered account,
                // or silently replace another Google subject.
                if (!$user->hasVerifiedEmail() || !$authoritative || $user->google_id !== null) {
                    throw new DomainException('account_link_required');
                }
                $user->forceFill(['google_id' => $id])->save();
                return $user;
            }

            $name = is_string($identity->getName()) ? trim($identity->getName()) : '';
            return User::forceCreate([
                'name' => Str::limit($name !== '' ? $name : 'Pelajar Kekoding', 255, ''),
                'email' => $email, 'password' => Hash::make(Str::random(64)),
                'role' => 'student', 'status' => 'active', 'google_id' => $id,
                'email_verified_at' => $authoritative ? now() : null,
                'first_login_without_otp' => false,
            ]);
        }, attempts: 3);
    }

    public static function destination(mixed $path): ?string
    {
        if (!is_string($path) || strlen($path) > 2048 || !str_starts_with($path, '/')
            || str_starts_with($path, '//') || preg_match('/[\\\\\x00-\x20\x7f]/', $path)
            || preg_match('~^/(?:auth|api|sanctum|login|register|verify-email|forgot-password|reset-password)(?:[/?#]|$)~i', $path)) return null;
        // Decode once to reject encoded authority separators/control characters.
        $decoded = rawurldecode($path);
        if (str_starts_with($decoded, '//') || preg_match('/[\\\\\x00-\x20\x7f]/', $decoded)) return null;
        return $path;
    }
}
