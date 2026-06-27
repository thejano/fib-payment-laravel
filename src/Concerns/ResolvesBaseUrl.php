<?php

namespace TheJano\FibPayment\Concerns;

trait ResolvesBaseUrl
{
    protected function resolveBaseUrl(): string
    {
        return match (config('fib-payment.environment')) {
            'production' => config('fib-payment.prod_url'),
            'dev' => config('fib-payment.dev_url'),
            default => config('fib-payment.stage_url'),
        };
    }
}
