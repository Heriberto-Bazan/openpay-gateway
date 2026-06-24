<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exception;

final class InvalidArgumentException extends DomainException
{
    public static function forField(string $field, string $reason): self
    {
        return new self(sprintf('Invalid value for field "%s": %s', $field, $reason));
    }
}