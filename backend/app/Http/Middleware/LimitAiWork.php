<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class LimitAiWork
{
    public function handle(Request $request, Closure $next): mixed
    {
        $id = $request->user()->id;
        $seconds = max(0, (int) config('gemini.request_cooldown_seconds', 15));
        $until = (int) Cache::get('ai:next:'.$id, 0);
        if ($until > now()->getTimestamp()) {
            return $this->busy($until - now()->getTimestamp(), 'Tunggu sebentar sebelum meminta bantuan AI lagi.');
        }
        $ttl = max(10, (int) config('gemini.timeout_seconds', 30) + 15);
        $userLock = Cache::lock('ai:working:user:'.$id, $ttl);
        if (! $userLock->get()) {
            return $this->busy(3, 'Permintaan AI sebelumnya masih diproses.');
        }
        $slot = null;
        try {
            // One account may hold one slot; the shared pool also covers Studio.
            for ($i = 0; $i < max(1, min(5, (int) config('gemini.max_concurrent_requests', 2))); $i++) {
                $candidate = Cache::lock('ai:working:slot:'.$i, $ttl);
                if ($candidate->get()) {
                    $slot = $candidate;
                    break;
                }
            }
            if (! $slot) {
                return $this->busy(5, 'AI sedang melayani permintaan lain. Coba sebentar lagi.');
            }
            // Recheck after locking to prevent concurrent tabs bypassing the gap.
            $until = (int) Cache::get('ai:next:'.$id, 0);
            if ($until > now()->getTimestamp()) {
                return $this->busy($until - now()->getTimestamp(), 'Tunggu sebentar sebelum meminta bantuan AI lagi.');
            }
            if ($seconds) {
                Cache::put('ai:next:'.$id, now()->getTimestamp() + $seconds, $seconds);
            }
            $response = $next($request);
            $response->headers->set('X-AI-Cooldown', (string) max(0, (int) Cache::get('ai:next:'.$id, 0) - now()->getTimestamp()));

            return $response;
        } finally {
            $slot?->release();
            $userLock->release();
        }
    }

    private function busy(int $seconds, string $message): mixed
    {
        return response()->json(['message' => $message], 429, ['Retry-After' => (string) max(1, $seconds)]);
    }
}
