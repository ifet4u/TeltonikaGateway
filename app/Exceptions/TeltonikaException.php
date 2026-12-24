<?php

namespace App\Exceptions;

use RuntimeException;

class TeltonikaException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $category = 'unknown',
        public readonly ?int $statusCode = null,
        public readonly ?int $apiCode = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function validation(string $message, ?int $apiCode = null, ?int $statusCode = null): self
    {
        return new self($message, 'validation', $statusCode, $apiCode);
    }

    public static function auth(string $message, ?int $statusCode = 401, ?int $apiCode = 120): self
    {
        return new self($message, 'auth', $statusCode, $apiCode);
    }

    public static function connection(string $message, ?\Throwable $previous = null): self
    {
        return new self($message, 'connection', null, null, $previous);
    }

    public static function uncertain(string $message, ?\Throwable $previous = null): self
    {
        return new self($message, 'uncertain', null, null, $previous);
    }

    public function isRetryable(): bool
    {
        return in_array($this->category, ['connection', 'auth'], true);
    }
}
