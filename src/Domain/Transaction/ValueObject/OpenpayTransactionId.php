<?php

declare(strict_types=1);

namespace App\Domain\Transaction\ValueObject;

use App\Domain\Shared\Exception\InvalidArgumentException;

final class OpenpayTransactionId
{
    private readonly string $value;

    public function __construct(string $value)
    {
        $this->ensureIsNotEmpty($value);
        $this->value = $value;
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }

    private function ensureIsNotEmpty(string $value): void
    {
        if (empty(trim($value))) {
            throw InvalidArgumentException::forField('openpay_transaction_id', 'cannot be empty');
        }
    }
}