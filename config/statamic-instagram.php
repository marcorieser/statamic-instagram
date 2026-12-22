<?php

declare(strict_types=1);

return [
    'limit' => 12,

    'include_child_posts' => false,

    'cache' => [
        'key_prefix' => 'instagram',
        'duration' => 60 * 60 * 24, // 1 day
    ],

    'accounts' => [
        [
            'handle' => 'default',
            'login_method' => env('INSTAGRAM_LOGIN_METHOD', 'unified'), // 'unified' (Unified login / system user token) or 'instagram' (Instagram login)
            'access_token' => env('INSTAGRAM_ACCESS_TOKEN'), // System user token when login_method is "unified", or an Instagram login token when it is "instagram"
            'user_id' => env('INSTAGRAM_USER_ID'), // Optional. Skips the user id lookup. Needed if a unified token has several Instagram accounts assigned.
        ],
    ],
];
