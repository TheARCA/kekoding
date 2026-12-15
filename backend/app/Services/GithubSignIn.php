<?php

namespace App\Services;

use App\Models\User;
use App\Support\AccountInput;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Two\User as GithubUser;

class GithubSignIn
{
    public static function enabled(): bool
    {
        return (bool) config('services.github.enabled') && filled(config('services.github.client_id'))
            && filled(config('services.github.client_secret')) && filled(config('services.github.redirect'));
    }

    public function provider(Request $request): GithubOAuthProvider
    {
        return (new GithubOAuthProvider($request, config('services.github.client_id'), config('services.github.client_secret'),
            config('services.github.redirect'), ['timeout' => 12, 'connect_timeout' => 5]))
            ->enablePKCE()->setScopes(['user:email']);
    }

    public function account(GithubUser $identity, ?User $linkAccount = null): User
    {
        $id = (string) $identity->getId();
        // Socialite's GitHub provider selects only a primary AND verified email
        // from /user/emails; it does not trust the public profile email.
        $email = AccountInput::email($identity->getEmail());
        if (!preg_match('/\A[1-9][0-9]{0,254}\z/', $id) || !is_string($email) || strlen($email) > 254
            || !filter_var($email, FILTER_VALIDATE_EMAIL) || str_ends_with($email, '@users.noreply.github.com')) {
            throw new DomainException('identity_invalid');
        }

        return DB::transaction(function () use ($id, $email, $identity, $linkAccount) {
            $linked = User::where('github_id', $id)->lockForUpdate()->first();
            if ($linkAccount) {
                $user = User::whereKey($linkAccount->id)->lockForUpdate()->first();
                if (!$user || $user->status !== 'active' || !$user->hasVerifiedEmail()) throw new DomainException('account_unavailable');
                if (($linked && $linked->id !== $user->id) || ($user->github_id && $user->github_id !== $id)
                    || $user->email !== $email) throw new DomainException('account_link_conflict');
                $user->forceFill(['github_id' => $id])->save();
                return $user;
            }
            if ($linked) {
                if ($linked->status !== 'active') throw new DomainException('account_unavailable');
                return $linked;
            }
            if (User::where('email', $email)->exists()) throw new DomainException('account_link_required');
            $name = is_string($identity->getName()) ? trim($identity->getName()) : '';
            // Confirm delivery to the mailbox through our own verification flow
            // before allowing a newly created GitHub account to learn.
            return User::forceCreate(['name' => Str::limit($name ?: ($identity->getNickname() ?: 'Pelajar Kekoding'), 255, ''),
                'email' => $email, 'password' => Hash::make(Str::random(64)), 'role' => 'student', 'status' => 'active',
                'github_id' => $id, 'email_verified_at' => null, 'first_login_without_otp' => true]);
        }, attempts: 3);
    }
}
