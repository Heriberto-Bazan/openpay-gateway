<?php

declare(strict_types=1);

namespace App\Domain\Transaction\Service;

use App\Domain\Transaction\Entity\Transaction;
use App\Domain\Transaction\ValueObject\TransactionStatus;

final class ReconciliationService
{
    public function __construct(
        private readonly int $thresholdMinutes,
        private readonly int $maxRetries,
        private readonly int $batchSize,
    ) {}

    /**
     * Determina si una transacción necesita reconciliación.
     */
    public function needsReconciliation(Transaction $transaction): bool
    {
        // Ya tiene estatus final — no necesita reconciliación
        if ($transaction->status()->isFinal()) {
            return false;
        }

        // Excedió el máximo de intentos — requiere intervención manual
        if ($transaction->reconciliationAttempts() >= $this->maxRetries) {
            return false;
        }

        // Está atascada según el umbral de tiempo
        return $transaction->isStuck($this->thresholdMinutes);
    }

    /**
     * Determina si una transacción excedió el límite de reintentos
     * y requiere intervención manual de soporte.
     */
    public function requiresManualIntervention(Transaction $transaction): bool
    {
        return !$transaction->status()->isFinal()
            && $transaction->reconciliationAttempts() >= $this->maxRetries;
    }

    /**
     * Aplica el resultado de la consulta a Openpay sobre la transacción local.
     * Retorna true si el estatus cambió.
     */
    public function applyOpenpayResult(
        Transaction $transaction,
        string      $openpayStatus,
        ?string     $errorCode = null,
        ?string     $errorMessage = null,
    ): bool {
        $newStatus = TransactionStatus::fromOpenpay($openpayStatus);

        // El estatus no cambió — registrar intento y salir
        if ($transaction->status() === $newStatus) {
            $transaction->registerReconciliationAttempt();
            return false;
        }

        // El estatus cambió — actualizar
        $transaction->updateStatus($newStatus, $errorCode, $errorMessage);
        $transaction->registerReconciliationAttempt();

        return true;
    }

    public function thresholdMinutes(): int
    {
        return $this->thresholdMinutes;
    }

    public function maxRetries(): int
    {
        return $this->maxRetries;
    }

    public function batchSize(): int
    {
        return $this->batchSize;
    }
}