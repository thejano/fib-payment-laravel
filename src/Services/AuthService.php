<?php

namespace TheJano\FibPayment\Services;

use Illuminate\Support\Facades\Http;
use TheJano\FibPayment\Concerns\ResolvesBaseUrl;
use TheJano\FibPayment\Exceptions\FibPaymentException;

class AuthService
{
    use ResolvesBaseUrl;

    protected string $baseUrl;

    protected ?string $clientId;

    protected ?string $clientSecret;

    public function __construct()
    {
        $this->baseUrl = $this->resolveBaseUrl();
        $this->clientId = config('fib-payment.client_id');
        $this->clientSecret = config('fib-payment.client_secret');
    }

    /**
     * Request a fresh OAuth2 access token.
     *
     * The token is intentionally never cached or stored — every call performs a
     * new client-credentials request against FIB. Do not add caching here.
     */
    public function getAccessToken(): string
    {
        $response = Http::asForm()->post(
            $this->baseUrl . '/auth/realms/fib-online-shop/protocol/openid-connect/token',
            [
                'grant_type' => 'client_credentials',
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
            ]
        );

        if ($response->failed()) {
            throw new FibPaymentException(
                'FIB authentication failed.',
                $response->status(),
                $response->json()
            );
        }

        $token = $response->json('access_token');

        if ($token === null) {
            throw new FibPaymentException(
                'FIB authentication response missing access_token.',
                $response->status(),
                $response->json()
            );
        }

        return $token;
    }
}
