<?php

namespace TheJano\FibPayment\Tests;

use Orchestra\Testbench\TestCase as BaseTestCase;
use TheJano\FibPayment\Providers\FibPaymentServiceProvider;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [FibPaymentServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('fib-payment.environment', 'stage');
        $app['config']->set('fib-payment.stage_url', 'https://fib.stage.fib.iq');
        $app['config']->set('fib-payment.client_id', 'test-client-id');
        $app['config']->set('fib-payment.client_secret', 'test-client-secret');
        $app['config']->set('fib-payment.callback_url', 'https://example.test/callback');
        $app['config']->set('fib-payment.currency', 'IQD');
    }
}
