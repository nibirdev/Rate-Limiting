<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class TokenBucketMiddleware
{
    private float $capacity = 10;          // bucket এর max tokens
    private float $refillRate = 1 / 6;     // প্রতি সেকেন্ডে কত token যুক্ত হয় (10 per minute)

    public function handle(Request $request, Closure $next)
    {
        $ip = $request->ip();
        $key = "token_bucket:{$ip}";
        $now = microtime(true);

        $bucket = Cache::get($key, [
            'tokens' => $this->capacity,
            'last_refill' => $now,
        ]);

        // lazy refill — গত বার থেকে কত সময় গেছে, তার ভিত্তিতে token যুক্ত করো
        $elapsed = $now - $bucket['last_refill'];
        $refillAmount = $elapsed * $this->refillRate;

        $tokens = min($this->capacity, $bucket['tokens'] + $refillAmount);

        if ($tokens < 1) {
            // কত সময় পর 1 token পাওয়া যাবে
            $waitTime = (1 - $tokens) / $this->refillRate;

            // bucket state save করো (tokens update হলেও, consume হয়নি)
            Cache::put($key, [
                'tokens' => $tokens,
                'last_refill' => $now,
            ], 3600);

            return response()->json([
                'message' => 'Too many requests.',
                'retry_after_seconds' => (int) ceil($waitTime),
                'tokens_remaining' => round($tokens, 2),
            ], 429);
        }

        // 1 token consume করো
        $tokens -= 1;

        Cache::put($key, [
            'tokens' => $tokens,
            'last_refill' => $now,
        ], 3600);

        $response = $next($request);

        $response->headers->set('X-RateLimit-Capacity', $this->capacity);
        $response->headers->set('X-RateLimit-Tokens', round($tokens, 2));
        $response->headers->set('X-RateLimit-Refill-Rate', $this->refillRate);

        return $response;
    }
}
