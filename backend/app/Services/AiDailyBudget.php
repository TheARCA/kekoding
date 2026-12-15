<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

class AiDailyBudget
{
    public function reserve(User $user): void
    {
        // Reserve only after authorization and input validation, before provider work.
        $reserved = Cache::lock('ai:daily:admission', 5)->get(function () use ($user) {
            $limits = [
                'ai:daily:account:'.$user->id => max(1, (int) config('gemini.requests_per_user_per_day', 20)),
                'ai:daily:application' => max(1, (int) config('gemini.requests_per_project_per_day', 100)),
            ];
            foreach ($limits as $key => $max) {
                if (RateLimiter::tooManyAttempts($key, $max)) {
                    throw new AiProviderException('daily_budget', 429, retryAfter: max(1, RateLimiter::availableIn($key)));
                }
            }
            foreach ($limits as $key => $max) {
                RateLimiter::hit($key, 86400);
            }

            return true;
        });
        if (! $reserved) {
            throw new AiProviderException('busy', 429, retryAfter: 3);
        }
    }
}
