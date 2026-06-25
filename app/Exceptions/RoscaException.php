<?php

namespace App\Exceptions;

use RuntimeException;

class RoscaException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly string $errorCode = 'ROSCA_ERROR',
        private readonly int $statusCode = 400,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}
