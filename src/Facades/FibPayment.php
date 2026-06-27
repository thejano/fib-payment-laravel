<?php

namespace TheJano\FibPayment\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static string getToken()
 * @method static array create(int $amount, string $description = '', array $options = [])
 * @method static array status(string $paymentId)
 * @method static array cancel(string $paymentId)
 * @method static array refund(string $paymentId)
 *
 * @see \TheJano\FibPayment\FibPayment
 */
class FibPayment extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \TheJano\FibPayment\FibPayment::class;
    }
}
