<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class TieredRateLimitMiddleware
{
    // plan => [capacity, refill_seconds_per_token]
    private array $tiers = [
        'guest' => ['capacity' => 20,   'refill_per_hour' => 20],
        'free'  => ['capacity' => 100,  'refill_per_hour' => 100],
        'pro'   => ['capacity' => 1000, 'refill_per_hour' => 1000],
    ];

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user(); // Sanctum token থাকলে এটা populate হবে

        if ($user) {
            $plan = $user->plan;
            $identifier = "user:{$user->id}";
        } else {
            $plan = 'guest';
            $identifier = "ip:{$request->ip()}";
        }

        $config = $this->tiers[$plan] ?? $this->tiers['guest'];
        $capacity = $config['capacity'];
        $refillRate = $config['refill_per_hour'] / 3600; // tokens per second

        $key = "tiered_bucket:{$identifier}";
        $now = microtime(true);

        $bucket = Cache::get($key, [
            'tokens' => $capacity,
            'last_refill' => $now,
        ]);

        $elapsed = $now - $bucket['last_refill'];
        $tokens = min($capacity, $bucket['tokens'] + $elapsed * $refillRate);

        if ($tokens < 1) {
            $waitTime = (1 - $tokens) / $refillRate;

            Cache::put($key, ['tokens' => $tokens, 'last_refill' => $now], 86400);

            return response()->json([
                'message' => 'Too many requests.',
                'plan' => $plan,
                'retry_after_seconds' => (int) ceil($waitTime),
                'tokens_remaining' => round($tokens, 2),
            ], 429);
        }

        $tokens -= 1;
        Cache::put($key, ['tokens' => $tokens, 'last_refill' => $now], 86400);

        $response = $next($request);

        $response->headers->set('X-RateLimit-Plan', $plan);
        $response->headers->set('X-RateLimit-Capacity', $capacity);
        $response->headers->set('X-RateLimit-RemainingFour', round($tokens, 2));

        return $response;
    }
}
