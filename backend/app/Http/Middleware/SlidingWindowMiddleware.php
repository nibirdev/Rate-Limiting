<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SlidingWindowMiddleware
{
    private int $maxRequests = 10;
    private int $windowSeconds = 60;

    public function handle(Request $request, Closure $next)
    {
        $ip = $request->ip();
        $key = "sliding_log:{$ip}";
        $now = microtime(true);

        // আগের সব timestamps আনো
        $timestamps = Cache::get($key, []);

        // window এর বাইরে যেগুলো গেছে, ফেলে দাও
        $windowStart = $now - $this->windowSeconds;
        $timestamps = array_values(array_filter(
            $timestamps,
            fn($t) => $t > $windowStart
        ));

        $count = count($timestamps);

        if ($count >= $this->maxRequests) {
            $oldestInWindow = $timestamps[0];
            $retryAfter = (int) ceil(($oldestInWindow + $this->windowSeconds) - $now);

            return response()->json([
                'message' => 'Too many requests.',
                'retry_after_seconds' => max($retryAfter, 1),
                'count_in_window' => $count,
            ], 429);
        }

        // এই request এর timestamp যোগ করো
        $timestamps[] = $now;
        Cache::put($key, $timestamps, $this->windowSeconds + 5); // একটু extra TTL

        $response = $next($request);

        $response->headers->set('X-RateLimit-Limit', $this->maxRequests);
        $response->headers->set('X-RateLimit-Remaining', $this->maxRequests - count($timestamps));
        $response->headers->set('X-RateLimit-Window-Count', count($timestamps));

        return $response;
    }
}
