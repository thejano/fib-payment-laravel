<?php

namespace TheJano\FibPayment\Exceptions;

use Exception;

class FibPaymentException extends Exception
{
    protected int $statusCode;

    protected mixed $responseBody;

    public function __construct(string $message, int $statusCode = 0, mixed $responseBody = null)
    {
        parent::__construct($message, $statusCode);

        $this->statusCode = $statusCode;
        $this->responseBody = $responseBody;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getResponseBody(): mixed
    {
        return $this->responseBody;
    }
}
