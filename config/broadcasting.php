<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Broadcaster
    |--------------------------------------------------------------------------
    |
    | This option controls the default broadcaster that will be used by the
    | framework when an event needs to be broadcast. You may set this to
    | any of the connections defined in the "connections" array below.
    |
    | Supported: "pusher", "ably", "redis", "log", "null"
    |
    */

    'default' => env('BROADCAST_DRIVER', 'null'),

    /*
    |--------------------------------------------------------------------------
    | Broadcast Connections
    |--------------------------------------------------------------------------
    |
    | Here you may define all of the broadcast connections that will be used
    | to broadcast events to other systems or over websockets. Samples of
    | each available type of connection are provided inside this array.
    |
    */

    'connections' => [
        'pusher' => [
            'driver'  => 'pusher',
            'key'     => env('PUSHER_APP_KEY'),
            'secret'  => env('PUSHER_APP_SECRET'),
            'app_id'  => env('PUSHER_APP_ID'),
            'options' => array_filter([
                'cluster'   => env('PUSHER_APP_CLUSTER'),
                'encrypted' => true,
                // Self-hosted Pusher-compatible server (Soketi). Unset PUSHER_HOST = hosted Pusher.
                'host'      => env('PUSHER_HOST'),
                'port'      => env('PUSHER_HOST') ? (int) env('PUSHER_PORT', 443) : null,
                'scheme'    => env('PUSHER_HOST') ? env('PUSHER_SCHEME', 'https') : null,
                'useTLS'    => env('PUSHER_HOST') ? env('PUSHER_SCHEME', 'https') === 'https' : null,
            ], fn ($v) => $v !== null),
            // Extra pusher-js options for browsers (empty for hosted Pusher).
            'client' => env('PUSHER_HOST') ? [
                'wsHost'            => env('PUSHER_HOST'),
                'wsPort'            => (int) env('PUSHER_PORT', 443),
                'wssPort'           => (int) env('PUSHER_PORT', 443),
                'forceTLS'          => env('PUSHER_SCHEME', 'https') === 'https',
                'enabledTransports' => ['ws', 'wss'],
                'disableStats'      => true,
            ] : [],
        ],
        'ably' => [
            'driver' => 'ably',
            'key'    => env('ABLY_KEY'),
        ],

        'redis' => [
            'driver'     => 'redis',
            'connection' => 'default',
        ],

        'log' => [
            'driver' => 'log',
        ],

        'null' => [
            'driver' => 'null',
        ],

    ],

];
