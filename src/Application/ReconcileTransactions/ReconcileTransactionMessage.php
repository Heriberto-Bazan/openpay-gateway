<?php

declare(strict_types=1);

namespace App\Application\ReconcileTransactions;

final readonly class ReconcileTransactionMessage
{
    public function __construct(
        public string $transactionId,
    ) {}
}