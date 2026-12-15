<?php

namespace App\Enums;

enum ReferenceType: string
{
    case Resource = 'resource';
    case Cheatsheet = 'cheatsheet';
    case Glossary = 'glossary';

    public function path(): string
    {
        return match ($this) {
            self::Resource => 'resources',
            self::Cheatsheet => 'cheatsheets',
            self::Glossary => 'glossary',
        };
    }

    public static function forPath(string $path): self
    {
        return match ($path) {
            'resources' => self::Resource,
            'cheatsheets' => self::Cheatsheet,
            'glossary' => self::Glossary,
        };
    }
}
