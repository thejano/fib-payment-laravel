<?php

namespace TheJano\FibPayment\Providers;

use Illuminate\Support\ServiceProvider;

class FibPaymentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/fib-payment.php', 'fib-payment');

        $this->app->singleton(\TheJano\FibPayment\FibPayment::class, function () {
            return \TheJano\FibPayment\FibPayment::make();
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../../config/fib-payment.php' => config_path('fib-payment.php'),
        ], 'fib-payment');
    }
}
