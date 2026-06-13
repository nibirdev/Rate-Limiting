<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use App\Models\ApiKey;
use App\Models\UsageLog;

class ApiGatewayMiddleware
{
    private int $windowSeconds = 3600;

    public function handle(Request $request, Closure $next)
    {
        $apiKey = $request->header('X-API-Key');

        if (!$apiKey) {
            return response()->json(['message' => 'API key missing.'], 401);
        }

        $keyRecord = ApiKey::where('key', $apiKey)->first();

        if (!$keyRecord || !$keyRecord->is_active) {
            return response()->json(['message' => 'Invalid API key.'], 401);
        }

        // ✅ Admin override — blocked key সাথে সাথে reject
        if ($keyRecord->is_blocked) {
            $this->logUsage($apiKey, $request->path(), 403);
            return response()->json(['message' => 'This API key has been blocked by admin.'], 403);
        }

        $limit = $keyRecord->rate_limit;
        $window = (int) floor(time() / $this->windowSeconds);
        $cacheKey = "gateway_limit:{$apiKey}:{$window}";
        $resetAt = ($window + 1) * $this->windowSeconds;

        // ✅ Atomic increment (Project 6 এর fix)
        Cache::add($cacheKey, 0, $this->windowSeconds);
        $newCount = Cache::increment($cacheKey);

        if ($newCount > $limit) {
            $this->logUsage($apiKey, $request->path(), 429);

            // ✅ Abuse detection — কতবার block হয়েছে count করো
            $keyRecord->increment('blocked_count');

            return response()
                ->json(['message' => 'Rate limit exceeded.'], 429)
                ->withHeaders([
                    'X-RateLimit-Limit' => $limit,
                    'X-RateLimit-Remaining' => 0,
                    'X-RateLimit-Reset' => $resetAt,
                    'Retry-After' => $resetAt - time(),
                ]);
        }

        $this->logUsage($apiKey, $request->path(), 200);

        $response = $next($request);

        $response->headers->set('X-RateLimit-Limit', $limit);
        $response->headers->set('X-RateLimit-Remaining', max(0, $limit - $newCount));
        $response->headers->set('X-RateLimit-Reset', $resetAt);

        return $response;
    }

    private function logUsage(string $apiKey, string $endpoint, int $status): void
    {
        UsageLog::create([
            'api_key' => $apiKey,
            'endpoint' => $endpoint,
            'status_code' => $status,
            'created_at' => now(),
        ]);
    }
}
