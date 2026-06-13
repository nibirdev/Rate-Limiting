<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AtomicRateLimitMiddleware
{
    private int $limit = 10;
    private int $windowSeconds = 60;

    public function handle(Request $request, Closure $next)
    {
        $key = "atomic_demo:" . $request->ip();

        // প্রথমবার key না থাকলে, 0 দিয়ে initialize করো (TTL সহ)
        Cache::add($key, 0, $this->windowSeconds);

        // ✅ Atomic increment — একটাই operation, read+write আলাদা না
        $newCount = Cache::increment($key);

        // কৃত্রিম delay — তবুও এখন সমস্যা হবে না, কারণ increment আগেই atomic ভাবে হয়ে গেছে
        usleep(50000);

        if ($newCount > $this->limit) {
            return response()->json([
                'message' => 'Blocked (atomic)',
                'count_seen' => $newCount,
            ], 429);
        }

        $response = $next($request);
        $response->headers->set('X-Count', $newCount);
        $response->headers->set('X-Method', 'atomic-increment');

        return $response;
    }
}
