<?php

namespace App\Services;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

class GeminiService
{
    public function generate(string $instruction, string $input, array $schema, int $maxOutputTokens = 2048): array
    {
        $model = (string) config('gemini.model');

        if (! preg_match('/\A[a-zA-Z0-9._-]{1,100}\z/', $model)) {
            throw new AiProviderException('configuration_error');
        }

        $cooldown = 'gemini:quota:'.$model;
        $until = (int) Cache::get($cooldown);
        if ($until > time()) {
            throw new AiProviderException('cooldown', 429, retryAfter: $until - time());
        }

        $key = $this->nextKey();
        $timeout = max(1, (int) config('gemini.timeout_seconds', 30));
        $started = hrtime(true);

        try {
            for ($attempt = 0; $attempt < 3; $attempt++) {
                $remaining = $timeout - (hrtime(true) - $started) / 1_000_000_000;
                if ($attempt > 0) {
                    $delay = 2 ** ($attempt - 1) + random_int(0, 250) / 1000;
                    $retryAfter = $response->header('Retry-After');
                    if (ctype_digit((string) $retryAfter)) {
                        $delay = max($delay, (float) $retryAfter);
                    } elseif ($retryAfter && ($retryAt = strtotime($retryAfter)) !== false) {
                        $delay = max($delay, $retryAt - time());
                    }
                    // Keep all attempts and waits within the original request budget.
                    if ($remaining <= $delay + 1) {
                        break;
                    }
                    Sleep::usleep((int) ($delay * 1_000_000));
                    $remaining = $timeout - (hrtime(true) - $started) / 1_000_000_000;
                }
                $response = Http::withHeaders(['x-goog-api-key' => $key])
                    ->acceptJson()
                    ->withoutRedirecting()
                    ->connectTimeout(min(10, max(0.001, $remaining)))
                    ->timeout(max(0.001, $remaining))
                    ->post('https://generativelanguage.googleapis.com/v1beta/models/'.$model.':generateContent', [
                        'systemInstruction' => ['parts' => [['text' => $instruction]]],
                        'contents' => [['parts' => [['text' => $input]]]],
                        'generationConfig' => [
                            'responseMimeType' => 'application/json',
                            'responseJsonSchema' => $schema,
                            'maxOutputTokens' => max(256, min(8192, $maxOutputTokens)),
                        ],
                    ]);
                if ($response->status() !== 503) {
                    break;
                }
            }
        } catch (ConnectionException) {
            throw new AiProviderException('connection_error');
        }

        if ($response->status() === 429) {
            $delay = max(1, (int) config('gemini.key_cooldown_seconds', 60));
            $retryAfter = $response->header('Retry-After');

            if (ctype_digit((string) $retryAfter)) {
                $delay = max($delay, (int) $retryAfter);
            } elseif ($retryAfter && ($retryAt = strtotime($retryAfter)) !== false) {
                $delay = max($delay, $retryAt - time());
            }

            $delay = min($delay, 86400);
            try {
                Cache::lock($cooldown.':lock', 5)->block(3, function () use ($cooldown, $delay) {
                    $seconds = max($delay, (int) Cache::get($cooldown) - time());
                    Cache::put($cooldown, time() + $seconds, $seconds);
                });
            } catch (LockTimeoutException) {
                Cache::put($cooldown, time() + $delay, $delay);
            }
            throw new AiProviderException('provider_rate_limited', 429, 429, $delay);
        }

        if (! $response->successful()) {
            throw new AiProviderException('provider_error', 503, $response->status());
        }

        $text = '';

        foreach ((array) $response->json('candidates.0.content.parts', []) as $part) {
            if (is_array($part) && empty($part['thought']) && is_string($part['text'] ?? null)) {
                $text .= $part['text'];
            }
        }

        return [
            'text' => $response->json('candidates.0.finishReason') === 'STOP' ? $text : '',
            'input_tokens' => $this->tokenCount($response->json('usageMetadata.promptTokenCount')),
            'output_tokens' => $this->tokenCount($response->json('usageMetadata.candidatesTokenCount')),
        ];
    }

    private function nextKey(): string
    {
        $keys = config('gemini.api_keys', []);

        if (empty($keys)) {
            throw new AiProviderException('configuration_error');
        }

        if (count($keys) === 1) {
            return $keys[0];
        }
        $poolId = hash('sha256', implode(',', $keys));
        $cursorKey = 'gemini:cursor:'.$poolId;

        try {
            return Cache::lock($cursorKey.':lock', 5)->block(3, function () use ($keys, $cursorKey) {
                $cursor = (int) Cache::get($cursorKey, 0) % count($keys);
                Cache::forever($cursorKey, ($cursor + 1) % count($keys));

                return $keys[$cursor];
            });
        } catch (LockTimeoutException) {
            throw new AiProviderException('cache_busy');
        }
    }

    private function tokenCount(mixed $count): ?int
    {
        return is_int($count) && $count >= 0 && $count <= 4294967295 ? $count : null;
    }
}
