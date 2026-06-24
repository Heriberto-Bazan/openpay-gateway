<?php

declare(strict_types=1);

namespace App\Domain\Transaction\ValueObject;

use App\Domain\Shared\Exception\InvalidArgumentException;

final class OrderId
{
    private readonly string $value;

    public function __construct(string $value)
    {
        $this->ensureIsNotEmpty($value);
        $this->ensureValidLength($value);
        $this->value = $value;
    }

    public static function generate(): self
    {
        return new self('order-' . uniqid('', true));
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
            throw InvalidArgumentException::forField('order_id', 'cannot be empty');
        }
    }

    private function ensureValidLength(string $value): void
    {
        // Openpay acepta order_id de máximo 255 caracteres
        if (strlen($value) > 255) {
            throw InvalidArgumentException::forField('order_id', 'cannot exceed 255 characters');
        }
    }
}