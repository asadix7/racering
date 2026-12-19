<?php

// The public WebSocket endpoint can differ from the internal publishing endpoint.
$apiHost = env('PUSHER_API_HOST') ?: env('PUSHER_HOST');
$apiPort = (int) env('PUSHER_API_PORT', env('PUSHER_PORT', 443));
$apiScheme = env('PUSHER_API_SCHEME', env('PUSHER_SCHEME', 'https'));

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
                // Pusher-compatible servers, including Reverb. No host = hosted Pusher.
                'host'      => $apiHost,
                'port'      => $apiHost ? $apiPort : null,
                'scheme'    => $apiHost ? $apiScheme : null,
                'useTLS'    => $apiHost ? $apiScheme === 'https' : null,
            ], fn ($v) => $v !== null),
            // Bound failures of the local realtime service; hosted Pusher keeps its existing defaults.
            'client_options' => env('PUSHER_API_HOST') ? [
                'connect_timeout' => (float) env('PUSHER_API_CONNECT_TIMEOUT', 1),
                'timeout'         => (float) env('PUSHER_API_TIMEOUT', 3),
            ] : [],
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
