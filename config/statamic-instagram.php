<?php

declare(strict_types=1);

return [
    // The accounts, keyed by handle. The first one is the default.
    'accounts' => [
        'default' => [
            'login' => env('INSTAGRAM_LOGIN_METHOD', 'unified'), // 'unified' (Unified login / system user token) or 'instagram' (Instagram login)
            'access_token' => env('INSTAGRAM_ACCESS_TOKEN'), // System user token when login is "unified", or an Instagram login token when it is "instagram"
            'user_id' => env('INSTAGRAM_USER_ID'), // Optional. Skips the user id lookup. Needed if a unified token has several Instagram accounts assigned.
        ],
    ],

    // Default number of posts the feed tag returns.
    'limit' => 12,

    // Number of posts fetched and cached per account.
    'max_items' => 50,

    'cache' => [
        'prefix' => 'instagram',
        'ttl' => 60 * 60 * 24, // Refetch after 1 day.
        'stale_ttl' => 60 * 60 * 24 * 7, // If a refetch fails, serve the last good copy for up to 7 days.
    ],
];
