<?php

declare(strict_types=1);

namespace App\Domain\Transaction\ValueObject;

use App\Domain\Shared\Exception\InvalidArgumentException;

final class Money
{
    private readonly int $amount;
    private readonly string $currency;

    // Openpay soporta estas monedas en sandbox
    private const SUPPORTED_CURRENCIES = ['MXN', 'USD'];

    public function __construct(int $amount, string $currency)
    {
        $this->ensurePositiveAmount($amount);
        $this->ensureSupportedCurrency($currency);
        $this->amount   = $amount;
        $this->currency = strtoupper($currency);
    }

    /**
     * Crea un Money desde un valor en pesos (float).
     * Openpay trabaja en centavos internamente.
     * Ej: 100.50 MXN → 10050 centavos
     */
    public static function fromFloat(float $amount, string $currency = 'MXN'): self
    {
        return new self((int) round($amount * 100), $currency);
    }

    public static function fromCents(int $cents, string $currency = 'MXN'): self
    {
        return new self($cents, $currency);
    }

    /**
     * Retorna el monto en la unidad que Openpay espera (pesos con 2 decimales).
     */
    public function toOpenpayAmount(): float
    {
        return $this->amount / 100;
    }

    public function amount(): int
    {
        return $this->amount;
    }

    public function currency(): string
    {
        return $this->currency;
    }

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount
            && $this->currency === $other->currency;
    }

    public function __toString(): string
    {
        return sprintf('%s %.2f', $this->currency, $this->toOpenpayAmount());
    }

    private function ensurePositiveAmount(int $amount): void
    {
        if ($amount <= 0) {
            throw InvalidArgumentException::forField('amount', 'must be greater than zero');
        }
    }

    private function ensureSupportedCurrency(string $currency): void
    {
        if (!in_array(strtoupper($currency), self::SUPPORTED_CURRENCIES, true)) {
            throw InvalidArgumentException::forField(
                'currency',
                sprintf('"%s" is not supported. Supported: %s', $currency, implode(', ', self::SUPPORTED_CURRENCIES))
            );
        }
    }
}