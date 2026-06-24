<?php

declare(strict_types=1);

namespace App\Domain\Transaction\Event;

use App\Domain\Transaction\ValueObject\TransactionStatus;

final class TransactionStatusChanged
{
    public function __construct(
        public readonly string            $transactionId,
        public readonly string            $orderId,
        public readonly TransactionStatus $previousStatus,
        public readonly TransactionStatus $newStatus,
        public readonly \DateTimeImmutable $occurredAt,
        public readonly ?string           $errorCode = null,
        public readonly ?string           $errorMessage = null,
    ) {}

    public static function occur(
        string            $transactionId,
        string            $orderId,
        TransactionStatus $previousStatus,
        TransactionStatus $newStatus,
        ?string           $errorCode = null,
        ?string           $errorMessage = null,
    ): self {
        return new self(
            transactionId:  $transactionId,
            orderId:        $orderId,
            previousStatus: $previousStatus,
            newStatus:      $newStatus,
            occurredAt:     new \DateTimeImmutable(),
            errorCode:      $errorCode,
            errorMessage:   $errorMessage,
        );
    }

    public function wasSuccessful(): bool
    {
        return $this->newStatus === TransactionStatus::COMPLETED;
    }

    public function wasFailed(): bool
    {
        return $this->newStatus === TransactionStatus::FAILED;
    }
}