<?php

namespace Tests\Unit;

use App\Enums\AiTask;
use App\Services\AiOutput;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AiOutputTest extends TestCase
{
    #[DataProvider('challengeCases')]
    public function test_challenge_schema_requires_well_formed_json_and_public_and_private_cases(string $arguments, string $expected, bool $private, bool $valid): void
    {
        $challenge = (object) [
            'title' => 'Jumlah', 'description' => 'Jumlahkan dua bilangan.', 'starter_code' => 'function solve(a, b) {}',
            'difficulty' => 'beginner', 'test_cases' => [
                (object) ['label' => 'Contoh', 'arguments_json' => $arguments, 'expected_json' => $expected, 'is_public' => true],
                (object) ['label' => 'Kasus kedua', 'arguments_json' => '[1,2]', 'expected_json' => '3', 'is_public' => !$private],
            ],
        ];

        self::assertSame($valid, (new AiOutput)->valid(AiTask::Challenge, $challenge));
    }

    public static function challengeCases(): array
    {
        return [
            'array argument and null result' => ['[null]', 'null', true, true],
            'object result' => ['[1,2]', '{"sum":3}', true, true],
            'arguments must be a JSON array' => ['{}', '0', true, false],
            'expected result must be valid JSON' => ['[]', 'undefined', true, false],
            'a private case is required' => ['[]', '0', false, false],
        ];
    }
}
