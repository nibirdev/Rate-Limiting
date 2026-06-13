<?php
return [
    'paths' => ['api/*'],
    'allowed_origins' => ['http://localhost:5173'],
    'allowed_methods' => ['*'],
    'allowed_headers' => ['*'],
    'exposed_headers' => [
        'X-RateLimit-Limit',
        'X-RateLimit-Remaining',
        'X-RateLimit-Window-Count',    // Sliding Window এর জন্য
        'X-RateLimit-Capacity',        // Token Bucket এর জন্য
        'X-RateLimit-Tokens',          // Token Bucket এর জন্য
        'X-RateLimit-Refill-Rate',
        'X-RateLimit-Plan',
        'X-RateLimit-Capacity',
        'X-RateLimit-RemainingFour',
        'X-RateLimit-Reset',
        'Retry-After',   // Token Bucket এর জন্য
    ],
];
