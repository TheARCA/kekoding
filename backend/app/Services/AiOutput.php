<?php

namespace App\Services;

use App\Enums\AiTask;
use JsonException;
use stdClass;

class AiOutput
{
    public function valid(AiTask $task, mixed $value): bool
    {
        if (!$this->matches($value, $task->schema())) {
            return false;
        }

        return match ($task) {
            AiTask::Quiz => collect($value->questions)->every(fn ($question) =>
                collect($question->options)->whereStrict('is_correct', true)->count() === 1),
            AiTask::Challenge => $this->validCases($value->test_cases),
            default => true,
        };
    }

    private function matches(mixed $value, array $schema): bool
    {
        return match ($schema['type']) {
            'object' => $value instanceof stdClass && count((array) $value) === count($schema['properties'])
                && collect($schema['properties'])->every(fn ($field, $key) => property_exists($value, $key) && $this->matches($value->{$key}, $field)),
            'array' => is_array($value) && array_is_list($value)
                && count($value) >= $schema['minItems'] && count($value) <= $schema['maxItems']
                && collect($value)->every(fn ($item) => $this->matches($item, $schema['items'])),
            'string' => is_string($value) && filled($value) && (isset($schema['enum'])
                ? in_array($value, $schema['enum'], true) : mb_strlen($value) <= $schema['maxLength']),
            'integer' => is_int($value) && $value >= $schema['minimum'] && $value <= $schema['maximum'],
            'boolean' => is_bool($value),
        };
    }

    private function validCases(array $cases): bool
    {
        $visibility = array_column($cases, 'is_public');
        if (!in_array(true, $visibility, true) || !in_array(false, $visibility, true)) {
            return false;
        }

        foreach ($cases as $case) {
            try {
                $args = json_decode($case->arguments_json, false, 32, JSON_THROW_ON_ERROR);
                $expected = json_decode($case->expected_json, false, 32, JSON_THROW_ON_ERROR);
                if (!is_array($args) || strlen(json_encode($args, JSON_THROW_ON_ERROR)) > 4096
                    || strlen(json_encode($expected, JSON_THROW_ON_ERROR)) > 4096) {
                    return false;
                }
            } catch (JsonException) {
                return false;
            }
        }

        return true;
    }
}
