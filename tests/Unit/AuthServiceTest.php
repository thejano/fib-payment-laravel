<?php

use Illuminate\Support\Facades\Http;
use TheJano\FibPayment\Exceptions\FibPaymentException;
use TheJano\FibPayment\Services\AuthService;

it('retrieves an access token via client_credentials', function () {
    Http::fake([
        '*/auth/realms/fib-online-shop/protocol/openid-connect/token' => Http::response([
            'access_token' => 'fake_access_token',
            'expires_in' => 3600,
        ], 200),
    ]);

    $token = app(AuthService::class)->getAccessToken();

    expect($token)->toBe('fake_access_token');

    Http::assertSent(function ($request) {
        return $request->url() === 'https://fib.stage.fib.iq/auth/realms/fib-online-shop/protocol/openid-connect/token'
            && $request['grant_type'] === 'client_credentials'
            && $request['client_id'] === 'test-client-id'
            && $request['client_secret'] === 'test-client-secret';
    });
});

it('throws FibPaymentException when authentication fails', function () {
    Http::fake([
        '*/auth/realms/fib-online-shop/protocol/openid-connect/token' => Http::response([
            'error' => 'invalid_client',
        ], 401),
    ]);

    app(AuthService::class)->getAccessToken();
})->throws(FibPaymentException::class);

it('throws FibPaymentException when 200 response lacks access_token key', function () {
    Http::fake([
        '*/auth/realms/fib-online-shop/protocol/openid-connect/token' => Http::response([
            'unexpected' => 'shape',
        ], 200),
    ]);

    app(AuthService::class)->getAccessToken();
})->throws(FibPaymentException::class);

it('uses the production base URL when environment is production', function () {
    config([
        'fib-payment.environment' => 'production',
        'fib-payment.prod_url' => 'https://fib.prod.fib.iq',
    ]);

    Http::fake([
        '*/auth/realms/*' => Http::response(['access_token' => 'fake_token'], 200),
    ]);

    $authService = new AuthService();
    $authService->getAccessToken();

    Http::assertSent(function ($request) {
        return str_starts_with($request->url(), 'https://fib.prod.fib.iq');
    });
});

it('uses the dev base URL when environment is dev', function () {
    config([
        'fib-payment.environment' => 'dev',
        'fib-payment.dev_url' => 'https://fib.dev.fib.iq',
    ]);

    Http::fake([
        '*/auth/realms/*' => Http::response(['access_token' => 'fake_token'], 200),
    ]);

    $authService = new AuthService();
    $authService->getAccessToken();

    Http::assertSent(function ($request) {
        return str_starts_with($request->url(), 'https://fib.dev.fib.iq');
    });
});
