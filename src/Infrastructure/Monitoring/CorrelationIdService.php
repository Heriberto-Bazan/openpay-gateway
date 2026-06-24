<?php

declare(strict_types=1);

namespace App\Infrastructure\Monitoring;

final class CorrelationIdService
{
    private ?string $correlationId = null;

    public function generate(): string
    {
        $this->correlationId = 'req-' . bin2hex(random_bytes(8));
        return $this->correlationId;
    }

    public function set(string $correlationId): void
    {
        $this->correlationId = $correlationId;
    }

    public function get(): string
    {
        if (!$this->correlationId) {
            $this->generate();
        }
        return $this->correlationId;
    }

    public function reset(): void
    {
        $this->correlationId = null;
    }
}