<?php

declare(strict_types=1);

/**
 * Application routes
 */
return [
    [
        'method' => 'GET',
        'path' => '/webhook',
        'handler' => 'WebhookController@verify',
        'middleware' => []
    ],
    [
        'method' => 'POST',
        'path' => '/webhook',
        'handler' => 'WebhookController@receive',
        'middleware' => []
    ],
    [
        'method' => 'GET',
        'path' => '/',
        'handler' => 'WebhookController@index',
        'middleware' => []
    ],
];
