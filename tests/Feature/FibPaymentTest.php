<?php

use Illuminate\Support\Facades\Http;
use TheJano\FibPayment\Facades\FibPayment;

beforeEach(function () {
    Http::fake([
        '*/auth/realms/fib-online-shop/protocol/openid-connect/token' => Http::response([
            'access_token' => 'fake_access_token',
        ], 200),
        '*/protected/v1/payments' => Http::response(['paymentId' => 'pay_123'], 200),
        '*/protected/v1/payments/pay_123/status' => Http::response([
            'paymentId' => 'pay_123',
            'status' => 'PAID',
        ], 200),
        '*/protected/v1/payments/pay_123/cancel' => Http::response(null, 204),
        '*/protected/v1/payments/pay_123/refund' => Http::response(null, 202),
    ]);
});

it('gets a token through the facade', function () {
    expect(FibPayment::getToken())->toBe('fake_access_token');
});

it('creates a payment through the facade', function () {
    expect(FibPayment::create(1000, 'Order'))->toHaveKey('paymentId', 'pay_123');
});

it('checks status through the facade', function () {
    expect(FibPayment::status('pay_123'))->toHaveKey('status', 'PAID');
});

it('cancels a payment through the facade', function () {
    expect(FibPayment::cancel('pay_123'))->toBe([]);

    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/protected/v1/payments/pay_123/cancel'));
});

it('refunds a payment through the facade', function () {
    expect(FibPayment::refund('pay_123'))->toBe([]);

    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/protected/v1/payments/pay_123/refund'));
});
