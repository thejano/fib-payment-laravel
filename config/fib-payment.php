<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Environment
    |--------------------------------------------------------------------------
    | One of: dev | stage | production
    */
    'environment' => env('FIB_PAYMENT_ENV', 'stage'),

    'dev_url' => env('FIB_PAYMENT_DEV_URL', 'https://fib.dev.fib.iq'),
    'stage_url' => env('FIB_PAYMENT_STAGE_URL', 'https://fib.stage.fib.iq'),
    'prod_url' => env('FIB_PAYMENT_PROD_URL', 'https://fib.prod.fib.iq'),

    'client_id' => env('FIB_PAYMENT_CLIENT_ID'),
    'client_secret' => env('FIB_PAYMENT_CLIENT_SECRET'),

    'callback_url' => env('FIB_PAYMENT_CALLBACK_URL'),

    'currency' => env('FIB_PAYMENT_CURRENCY', 'IQD'),
];
