<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class RaceConditionMiddleware
{
    private int $limit = 10;
    private int $windowSeconds = 60;

    public function handle(Request $request, Closure $next)
    {
        $key = "race_demo:" . $request->ip();

        // ⚠️ Read
        $current = Cache::get($key, 0);

        // ⚠️ কৃত্রিম delay — race condition window বড় করার জন্য
        // (real world এ এটা network/DB latency এর কারণে হয়)
        usleep(50000); // 50ms

        if ($current >= $this->limit) {
            return response()->json([
                'message' => 'Blocked (buggy)',
                'count_seen' => $current,
            ], 429);
        }

        // ⚠️ Write — কিন্তু এই মুহূর্তে $current পুরনো হতে পারে
        Cache::put($key, $current + 1, $this->windowSeconds);

        $response = $next($request);
        $response->headers->set('X-Count', $current + 1);
        $response->headers->set('X-Method', 'buggy-get-then-put');

        return $response;
    }
}
