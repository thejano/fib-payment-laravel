<?php

namespace TheJano\FibPayment\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use TheJano\FibPayment\Concerns\ResolvesBaseUrl;
use TheJano\FibPayment\Exceptions\FibPaymentException;

class PaymentService
{
    use ResolvesBaseUrl;

    protected AuthService $authService;

    protected string $baseUrl;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
        $this->baseUrl = $this->resolveBaseUrl();
    }

    public function create(int $amount, string $description = '', array $options = []): array
    {
        $payload = array_filter([
            'expiresIn' => $options['expiresIn'] ?? null,
            'refundableFor' => $options['refundableFor'] ?? null,
            'category' => $options['category'] ?? null,
            'redirectUri' => $options['redirectUri'] ?? null,
        ], fn ($value) => $value !== null);

        $payload['monetaryValue'] = [
            'amount' => $amount,
            'currency' => $options['currency'] ?? config('fib-payment.currency'),
        ];
        $payload['statusCallbackUrl'] = $options['callbackUrl'] ?? config('fib-payment.callback_url');
        $payload['description'] = $this->trimDescription($description);

        $response = Http::withToken($this->authService->getAccessToken())
            ->post($this->baseUrl . '/protected/v1/payments', $payload);

        return $this->handle($response);
    }

    public function status(string $paymentId): array
    {
        $response = Http::withToken($this->authService->getAccessToken())
            ->get($this->baseUrl . '/protected/v1/payments/' . $paymentId . '/status');

        return $this->handle($response);
    }

    public function cancel(string $paymentId): array
    {
        $response = Http::withToken($this->authService->getAccessToken())
            ->post($this->baseUrl . '/protected/v1/payments/' . $paymentId . '/cancel');

        return $this->handle($response);
    }

    public function refund(string $paymentId): array
    {
        $response = Http::withToken($this->authService->getAccessToken())
            ->post($this->baseUrl . '/protected/v1/payments/' . $paymentId . '/refund');

        return $this->handle($response);
    }

    protected function handle(Response $response): array
    {
        if ($response->failed()) {
            throw new FibPaymentException(
                'FIB payment request failed.',
                $response->status(),
                $response->json()
            );
        }

        return $response->json() ?? [];
    }

    protected function trimDescription(string $description): string
    {
        if (mb_strlen($description) > 50) {
            return mb_substr($description, 0, 47, 'UTF-8') . '...';
        }

        return $description;
    }
}
