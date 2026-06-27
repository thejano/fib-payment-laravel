<?php

namespace TheJano\FibPayment;

use TheJano\FibPayment\Services\AuthService;
use TheJano\FibPayment\Services\PaymentService;

class FibPayment
{
    private static ?FibPayment $instance = null;

    protected AuthService $authService;

    protected PaymentService $paymentService;

    public function __construct()
    {
        $this->authService = app(AuthService::class);
        $this->paymentService = app(PaymentService::class);
    }

    public static function make(): FibPayment
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function getToken(): string
    {
        return $this->authService->getAccessToken();
    }

    public function create(int $amount, string $description = '', array $options = []): array
    {
        return $this->paymentService->create($amount, $description, $options);
    }

    public function status(string $paymentId): array
    {
        return $this->paymentService->status($paymentId);
    }

    public function cancel(string $paymentId): array
    {
        return $this->paymentService->cancel($paymentId);
    }

    public function refund(string $paymentId): array
    {
        return $this->paymentService->refund($paymentId);
    }
}
