<?php

declare(strict_types=1);

namespace App\Application\CreateCharge;

final readonly class CreateChargeResult
{
    private function __construct(
        public bool    $success,
        public ?string $transactionId,
        public ?string $openpayTransactionId,
        public ?string $status,
        public ?string $errorCode,
        public ?string $errorMessage,
        public ?string $userMessage,
    ) {}

    public static function success(
        string $transactionId,
        string $openpayTransactionId,
        string $status,
    ): self {
        return new self(
            success:              true,
            transactionId:        $transactionId,
            openpayTransactionId: $openpayTransactionId,
            status:               $status,
            errorCode:            null,
            errorMessage:         null,
            userMessage:          null,
        );
    }

    public static function failure(
        string  $transactionId,
        ?string $errorCode,
        ?string $errorMessage,
        string  $userMessage,
    ): self {
        return new self(
            success:              false,
            transactionId:        $transactionId,
            openpayTransactionId: null,
            status:               'failed',
            errorCode:            $errorCode,
            errorMessage:         $errorMessage,
            userMessage:          $userMessage,
        );
    }
}