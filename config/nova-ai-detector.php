<?php

return [

    /*
    | The AssetFeed API key. It stays on the server: the browser only talks to this package's
    | route inside Nova. Get a key at https://assetfeed.com/api-keys
    */
    'api_key' => env('ASSETFEED_API_KEY'),

    'endpoint' => env('ASSETFEED_AI_DETECTOR_ENDPOINT', 'https://api.assetfeed.com/api/v1/ai-detector/checks'),

    // Seconds to wait for the detector.
    'timeout' => 60,

    /*
    | The last result of every checked attribute is kept in the Laravel cache, so no table or
    | migration is needed. A null store means the default one; use a persistent store
    | (redis, database, file), not "array". ttl is in seconds.
    */
    'cache' => [
        'store' => env('ASSETFEED_AI_DETECTOR_CACHE_STORE'),
        'prefix' => 'nova-ai-detector',
        'ttl' => 60 * 60 * 24 * 90,
    ],

    // The most lines and characters a single check accepts from the browser.
    'limits' => [
        'lines' => 5000,
        'line_length' => 20000,
    ],

];
