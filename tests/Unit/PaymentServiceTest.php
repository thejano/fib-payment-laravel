<?php

use Illuminate\Support\Facades\Http;
use TheJano\FibPayment\Exceptions\FibPaymentException;
use TheJano\FibPayment\Services\PaymentService;

beforeEach(function () {
    Http::fake([
        '*/auth/realms/fib-online-shop/protocol/openid-connect/token' => Http::response([
            'access_token' => 'fake_access_token',
        ], 200),
        '*/protected/v1/payments' => Http::response([
            'paymentId' => 'pay_123',
            'readableCode' => 'ABC123',
            'qrCode' => 'data:image/png;base64,xxx',
        ], 200),
        '*/protected/v1/payments/pay_123/status' => Http::response([
            'paymentId' => 'pay_123',
            'status' => 'PAID',
        ], 200),
        '*/protected/v1/payments/pay_123/cancel' => Http::response(null, 204),
        '*/protected/v1/payments/pay_123/refund' => Http::response(null, 202),
    ]);
});

it('creates a payment and sends the full payload incl. optional params', function () {
    $result = app(PaymentService::class)->create(1000, 'Order #5', [
        'expiresIn' => 'PT12H',
        'refundableFor' => 'P7D',
        'category' => 'ECOMMERCE',
        'redirectUri' => 'https://example.test/done',
    ]);

    expect($result)->toHaveKey('paymentId', 'pay_123');

    Http::assertSent(function ($request) {
        return $request->url() === 'https://fib.stage.fib.iq/protected/v1/payments'
            && $request['monetaryValue']['amount'] === 1000
            && $request['monetaryValue']['currency'] === 'IQD'
            && $request['statusCallbackUrl'] === 'https://example.test/callback'
            && $request['description'] === 'Order #5'
            && $request['expiresIn'] === 'PT12H'
            && $request['refundableFor'] === 'P7D'
            && $request['category'] === 'ECOMMERCE'
            && $request['redirectUri'] === 'https://example.test/done';
    });
});

it('omits optional create params when not provided', function () {
    app(PaymentService::class)->create(500, 'Simple');

    Http::assertSent(function ($request) {
        $data = $request->data();

        return $request->url() === 'https://fib.stage.fib.iq/protected/v1/payments'
            && ! array_key_exists('expiresIn', $data)
            && ! array_key_exists('refundableFor', $data)
            && ! array_key_exists('category', $data)
            && ! array_key_exists('redirectUri', $data);
    });
});

it('honors a per-call currency and callbackUrl override', function () {
    app(PaymentService::class)->create(700, 'X', [
        'currency' => 'USD',
        'callbackUrl' => 'https://override.test/cb',
    ]);

    Http::assertSent(function ($request) {
        return $request->url() === 'https://fib.stage.fib.iq/protected/v1/payments'
            && $request['monetaryValue']['currency'] === 'USD'
            && $request['statusCallbackUrl'] === 'https://override.test/cb';
    });
});

it('trims description to 50 characters', function () {
    app(PaymentService::class)->create(500, str_repeat('a', 80));

    Http::assertSent(function ($request) {
        return $request->url() === 'https://fib.stage.fib.iq/protected/v1/payments'
            && strlen($request['description']) === 50
            && str_ends_with($request['description'], '...');
    });
});

it('trims multibyte description to exactly 50 characters and appends ellipsis', function () {
    // 80 Arabic letters × 2 bytes each = 160 bytes; byte-based code cuts at 50 bytes = 25 chars
    app(PaymentService::class)->create(500, str_repeat('ا', 80));

    Http::assertSent(function ($request) {
        return $request->url() === 'https://fib.stage.fib.iq/protected/v1/payments'
            && mb_strlen($request['description']) === 50
            && str_ends_with($request['description'], '...');
    });
});

it('passes through a 50-character ASCII description unchanged', function () {
    $description = str_repeat('a', 50);
    app(PaymentService::class)->create(500, $description);

    Http::assertSent(function ($request) use ($description) {
        return $request->url() === 'https://fib.stage.fib.iq/protected/v1/payments'
            && $request['description'] === $description;
    });
});

it('checks payment status', function () {
    expect(app(PaymentService::class)->status('pay_123'))
        ->toHaveKey('status', 'PAID');
});

it('cancels a payment and returns an empty array', function () {
    expect(app(PaymentService::class)->cancel('pay_123'))->toBe([]);

    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/protected/v1/payments/pay_123/cancel'));
});

it('refunds a payment and returns an empty array', function () {
    expect(app(PaymentService::class)->refund('pay_123'))->toBe([]);

    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/protected/v1/payments/pay_123/refund'));
});

it('throws FibPaymentException on a failed request', function () {
    Http::fake([
        '*/auth/realms/fib-online-shop/protocol/openid-connect/token' => Http::response(['access_token' => 'fake_access_token'], 200),
        '*/protected/v1/payments/pay_500/status' => Http::response(['error' => 'boom'], 500),
    ]);

    app(PaymentService::class)->status('pay_500');
})->throws(FibPaymentException::class);

it('exception carries correct status code and response body', function () {
    Http::fake([
        '*/auth/realms/fib-online-shop/protocol/openid-connect/token' => Http::response(['access_token' => 'fake_access_token'], 200),
        '*/protected/v1/payments/pay_500/status' => Http::response(['error' => 'boom'], 500),
    ]);

    try {
        app(PaymentService::class)->status('pay_500');
        expect(true)->toBeFalse('Expected FibPaymentException was not thrown.');
    } catch (FibPaymentException $e) {
        expect($e->getStatusCode())->toBe(500);
        expect($e->getResponseBody())->toBe(['error' => 'boom']);
    }
});
