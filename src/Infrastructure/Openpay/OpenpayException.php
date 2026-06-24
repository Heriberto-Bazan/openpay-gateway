<?php

declare(strict_types=1);

namespace App\Infrastructure\Openpay;

final class OpenpayException extends \RuntimeException
{
    private function __construct(
        string                   $message,
        private readonly int     $errorCode,
        private readonly string  $internalCategory,
        private readonly string  $userMessage,
        private readonly bool    $retryable,
        private readonly bool    $notifySupport,
        ?\Throwable              $previous = null,
    ) {
        parent::__construct($message, $errorCode, $previous);
    }

    public static function fromOpenpayError(
        array        $openpayError,
        ErrorMapper  $mapper,
        ?\Throwable  $previous = null,
    ): self {
        $errorCode = (int) ($openpayError['error_code'] ?? 0);
        $mapped    = $mapper->map($errorCode);

        return new self(
            message:          $openpayError['description'] ?? 'Unknown Openpay error',
            errorCode:        $errorCode,
            internalCategory: $mapped['internal_category'],
            userMessage:      $mapped['user_message'],
            retryable:        $mapped['retryable'],
            notifySupport:    $mapped['notify_support'],
            previous:         $previous,
        );
    }

    public static function connectionError(string $message, ?\Throwable $previous = null): self
    {
        return new self(
            message:          $message,
            errorCode:        0,
            internalCategory: 'connection_error',
            userMessage:      'Error de conexión con el procesador de pagos. Intenta más tarde.',
            retryable:        true,
            notifySupport:    true,
            previous:         $previous,
        );
    }

    public function openpayErrorCode(): int
    {
        return $this->errorCode;
    }

    public function internalCategory(): string
    {
        return $this->internalCategory;
    }

    public function userMessage(): string
    {
        return $this->userMessage;
    }

    public function isRetryable(): bool
    {
        return $this->retryable;
    }

    public function shouldNotifySupport(): bool
    {
        return $this->notifySupport;
    }
}