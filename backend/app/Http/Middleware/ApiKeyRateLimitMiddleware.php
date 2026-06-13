<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use App\Models\ApiKey;

class ApiKeyRateLimitMiddleware
{
    private int $windowSeconds = 3600; // 1 hour fixed window

    public function handle(Request $request, Closure $next)
    {
        $apiKey = $request->header('X-API-Key');

        if (!$apiKey) {
            return response()->json(['message' => 'API key missing.'], 401);
        }

        $keyRecord = ApiKey::where('key', $apiKey)->where('is_active', true)->first();

        if (!$keyRecord) {
            return response()->json(['message' => 'Invalid API key.'], 401);
        }

        $limit = $keyRecord->rate_limit;
        $window = (int) floor(time() / $this->windowSeconds);
        $cacheKey = "apikey_limit:{$apiKey}:{$window}";

        $current = Cache::get($cacheKey, 0);
        $resetAt = ($window + 1) * $this->windowSeconds;

        if ($current >= $limit) {
            return response()
                ->json([
                    'message' => 'Rate limit exceeded.',
                    'client' => $keyRecord->name,
                ], 429)
                ->withHeaders([
                    'X-RateLimit-Limit' => $limit,
                    'X-RateLimit-Remaining' => 0,
                    'X-RateLimit-Reset' => $resetAt,
                    'Retry-After' => $resetAt - time(),
                ]);
        }

        Cache::put($cacheKey, $current + 1, $this->windowSeconds);

        $request->attributes->set('api_client', $keyRecord->name);

        $response = $next($request);

        $response->headers->set('X-RateLimit-Limit', $limit);
        $response->headers->set('X-RateLimit-Remaining', $limit - $current - 1);
        $response->headers->set('X-RateLimit-Reset', $resetAt);

        return $response;
    }
}
