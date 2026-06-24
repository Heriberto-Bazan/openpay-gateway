<?php

declare(strict_types=1);

namespace App\Domain\Transaction\Repository;

use App\Domain\Transaction\Entity\Transaction;
use App\Domain\Transaction\ValueObject\OrderId;
use App\Domain\Transaction\ValueObject\OpenpayTransactionId;

interface TransactionRepositoryInterface
{
    public function save(Transaction $transaction): void;

    public function findById(string $id): ?Transaction;

    public function findByOrderId(OrderId $orderId): ?Transaction;

    public function findByOpenpayTransactionId(OpenpayTransactionId $openpayTransactionId): ?Transaction;

    /**
     * Retorna transacciones atascadas en estatus no final
     * con más de $thresholdMinutes minutos sin actualización.
     *
     * Usa SELECT FOR UPDATE SKIP LOCKED para evitar condiciones de carrera
     * entre el job de reconciliación y el webhook processor.
     *
     * @return Transaction[]
     */
    public function findStuckTransactions(int $thresholdMinutes, int $limit): array;

    /**
     * Retorna transacciones por estatus para reportes.
     *
     * @return Transaction[]
     */
    public function findByStatus(string $status, int $limit = 100): array;
}