<?php

namespace App\Enums;

enum Permission: string
{
    case ManageAccounts = 'accounts.manage';
    case ManageContent = 'content.manage';
    case GenerateAi = 'ai.generate';
    case AccessLearning = 'learning.access';

    public static function assignableTo(string $role): array
    {
        return match ($role) {
            'admin' => [self::ManageContent->value, self::GenerateAi->value, self::AccessLearning->value],
            'student' => [self::AccessLearning->value],
            default => [],
        };
    }
}
