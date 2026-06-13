<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::middleware('rate.limit')->group(function () {
    Route::get('/ping', function () {
        return response()->json(['message' => 'pong', 'time' => now()]);
    });
});
Route::middleware('sliding.window')->group(function () {
    Route::get('/ping-sliding', function () {
        return response()->json(['message' => 'pong (sliding)', 'time' => now()]);
    });
});

Route::middleware('token.bucket')->group(function () {
    Route::get('/ping-bucket', function () {
        return response()->json(['message' => 'pong (bucket)', 'time' => now()]);
    });
});

// project-4(TieredRateLimitTester)
Route::post('/login', function (Request $request) {
    $user = User::where('email', $request->email)->first();

    if (!$user || !Hash::check($request->password, $user->password)) {
        return response()->json(['message' => 'Invalid credentials'], 401);
    }

    $token = $user->createToken('api-token')->plainTextToken;

    return response()->json([
        'token' => $token,
        'plan' => $user->plan,
        'name' => $user->name,
    ]);
});

// auth optional — guest হলে null, token দিলে user populate হবে
// Route::middleware(['auth:sanctum', 'tiered.limit'])->group(function () {
//     Route::get('/ping-tiered', function (Request $request) {
//         return response()->json([
//             'message' => 'pong (tiered)',
//             'plan' => optional($request->user())->plan ?? 'guest',
//         ]);
//     });
// });

Route::middleware(['optional.auth', 'tiered.limit'])->group(function () {
    Route::get('/ping-tiered', function (Request $request) {
        return response()->json([
            'message' => 'pong (tiered)',
            'plan' => optional($request->user())->plan ?? 'guest',
        ]);
    });
});

// project-5
Route::middleware('apikey.limit')->group(function () {
    Route::get('/ping-apikey', function (Request $request) {
        return response()->json([
            'message' => 'pong (api key)',
            'client' => $request->attributes->get('api_client'),
        ]);
    });
});

// project-6(RaceConditionTester)

Route::middleware('race.demo')->get('/ping-race', function () {
    return response()->json(['message' => 'pong (race)']);
});

Route::middleware('atomic.limit')->get('/ping-atomic', function () {
    return response()->json(['message' => 'pong (atomic)']);
});

// project-7
use App\Models\ApiKey;
use App\Models\UsageLog;

// ----- Gateway-protected endpoint -----
Route::middleware('api.gateway')->group(function () {
    Route::get('/ping-gateway', fn() => response()->json(['message' => 'pong (gateway)']));
});

// ----- Admin endpoints (no rate limit — internal use) -----
Route::prefix('admin')->group(function () {

    // সব key এর current status + usage summary
    Route::get('/keys', function () {
        return ApiKey::all()->map(function ($key) {
            $window = (int) floor(time() / 3600);
            $used = Cache::get("gateway_limit:{$key->key}:{$window}", 0);

            return [
                'id' => $key->id,
                'name' => $key->name,
                'key' => $key->key,
                'rate_limit' => $key->rate_limit,
                'used_this_hour' => $used,
                'is_blocked' => $key->is_blocked,
                'blocked_count' => $key->blocked_count,
            ];
        });
    });

    // block / unblock toggle
    Route::post('/keys/{id}/toggle-block', function ($id) {
        $key = ApiKey::findOrFail($id);
        $key->is_blocked = !$key->is_blocked;
        $key->save();
        return response()->json(['is_blocked' => $key->is_blocked]);
    });

    // limit override
    Route::post('/keys/{id}/set-limit', function (Request $request, $id) {
        $key = ApiKey::findOrFail($id);
        $key->rate_limit = $request->input('limit');
        $key->save();
        return response()->json(['rate_limit' => $key->rate_limit]);
    });

    // recent usage (last 50, for live feed)
    Route::get('/usage-feed', function () {
        return UsageLog::orderBy('created_at', 'desc')->limit(50)->get();
    });
});
