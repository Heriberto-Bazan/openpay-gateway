<?php

declare(strict_types=1);

namespace App\Infrastructure\Cache;

interface IdempotencyStoreInterface
{
    /**
     * Verifica si un evento ya fue procesado.
     */
    public function exists(string $eventId): bool;

    /**
     * Marca un evento como procesado.
     */
    public function store(string $eventId, int $ttlSeconds = 86400): void;
}