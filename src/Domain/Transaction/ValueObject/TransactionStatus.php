<?php

declare(strict_types=1);

namespace App\Domain\Transaction\ValueObject;

enum TransactionStatus: string
{
    case PENDING     = 'pending';
    case IN_PROGRESS = 'in_progress';
    case COMPLETED   = 'completed';
    case FAILED      = 'failed';
    case CANCELLED   = 'cancelled';
    case REFUNDED    = 'refunded';
    case CHARGEBACK  = 'chargeback';

    /**
     * Estatus que Openpay puede enviar via webhook
     * mapeados a nuestros valores internos.
     */
    public static function fromOpenpay(string $openpayStatus): self
    {
        return match(strtolower($openpayStatus)) {
            'completed'         => self::COMPLETED,
            'failed'            => self::FAILED,
            'cancelled'         => self::CANCELLED,
            'refunded'          => self::REFUNDED,
            'charge_pending'    => self::PENDING,
            'in_progress'       => self::IN_PROGRESS,
            'chargeback_pending',
            'chargeback_accepted',
            'chargeback_adjustment' => self::CHARGEBACK,
            default => throw new \InvalidArgumentException(
                sprintf('Unknown Openpay status: "%s"', $openpayStatus)
            ),
        };
    }

    /**
     * Un estatus es final cuando no puede cambiar a otro.
     */
    public function isFinal(): bool
    {
        return match($this) {
            self::COMPLETED,
            self::FAILED,
            self::CANCELLED,
            self::REFUNDED,
            self::CHARGEBACK => true,
            self::PENDING,
            self::IN_PROGRESS => false,
        };
    }

    /**
     * Un estatus está atascado cuando lleva demasiado tiempo sin cambiar.
     */
    public function isStuck(): bool
    {
        return match($this) {
            self::PENDING,
            self::IN_PROGRESS => true,
            default           => false,
        };
    }

    public function label(): string
    {
        return match($this) {
            self::PENDING     => 'Pendiente',
            self::IN_PROGRESS => 'En proceso',
            self::COMPLETED   => 'Completado',
            self::FAILED      => 'Fallido',
            self::CANCELLED   => 'Cancelado',
            self::REFUNDED    => 'Reembolsado',
            self::CHARGEBACK  => 'Contracargo',
        };
    }
}