<?php

declare(strict_types=1);

namespace App\Domain\Transaction\Event;

use App\Domain\Transaction\ValueObject\TransactionStatus;

final class TransactionStuck
{
    public function __construct(
        public readonly string             $transactionId,
        public readonly string             $orderId,
        public readonly TransactionStatus  $currentStatus,
        public readonly \DateTimeImmutable $stuckSince,
        public readonly int                $minutesStuck,
        public readonly \DateTimeImmutable $detectedAt,
    ) {}

    public static function detect(
        string             $transactionId,
        string             $orderId,
        TransactionStatus  $currentStatus,
        \DateTimeImmutable $stuckSince,
    ): self {
        $now         = new \DateTimeImmutable();
        $minutesStuck = (int) (($now->getTimestamp() - $stuckSince->getTimestamp()) / 60);

        return new self(
            transactionId: $transactionId,
            orderId:       $orderId,
            currentStatus: $currentStatus,
            stuckSince:    $stuckSince,
            minutesStuck:  $minutesStuck,
            detectedAt:    $now,
        );
    }
}s