<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class RateLimitMiddleware
{
    private int $maxRequests = 10;
    private int $windowSeconds = 60;

    public function handle(Request $request, Closure $next)
    {
        $ip = $request->ip();
        $window = (int) floor(time() / $this->windowSeconds);
        $key = "rate_limit:{$ip}:{$window}";

        $current = Cache::get($key, 0);

        if ($current >= $this->maxRequests) {
            $windowEndsAt = ($window + 1) * $this->windowSeconds;
            $retryAfter = $windowEndsAt - time();

            return response()->json([
                'message' => 'Too many requests.',
                'retry_after_seconds' => $retryAfter,
            ], 429);
        }

        Cache::put($key, $current + 1, $this->windowSeconds);

        $response = $next($request);

        // Response headers — client কে জানাও কতটুকু বাকি
        $response->headers->set('X-RateLimit-Limit', $this->maxRequests);
        $response->headers->set('X-RateLimit-Remaining', $this->maxRequests - $current - 1);

        return $response;
    }
}
