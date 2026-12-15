<?php

namespace App\Support;

use Closure;
use Illuminate\Validation\Rules\Password;

class AccountInput
{
    public static function email(mixed $email): mixed
    {
        return is_string($email) ? strtolower(trim($email)) : $email;
    }

    public static function passwordRules(): array
    {
        return ['required', 'string', 'confirmed', Password::min(12), self::bcryptLimit(...)];
    }

    public static function bcryptLimit(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && (strlen($value) > 72 || str_contains($value, "\0"))) {
            $fail('Password maksimal 72 byte dan harus memakai karakter yang valid.');
        }
    }
}
