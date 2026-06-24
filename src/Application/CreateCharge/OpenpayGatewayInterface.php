<?php

declare(strict_types=1);

namespace App\Application\CreateCharge;

use App\Domain\Transaction\Entity\Transaction;

interface OpenpayGatewayInterface
{
    /**
     * Crea un cargo en Openpay y retorna el ID de transacción generado.
     */
    public function createCharge(Transaction $transaction, array $cardData): string;

    /**
     * Consulta el estatus real de una transacción en Openpay.
     * Retorna un array con 'status', 'error_code', 'error_message'.
     */
    public function getChargeStatus(string $openpayTransactionId): array;
}