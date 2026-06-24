<?php

declare(strict_types=1);

namespace App\Infrastructure\Cache;

use Psr\Log\LoggerInterface;

final class RedisIdempotencyStore implements IdempotencyStoreInterface
{
    private const KEY_PREFIX = 'idempotency:webhook:';

    public function __construct(
        private readonly \Redis          $redis,
        private readonly LoggerInterface $logger,
        private readonly int             $ttl = 86400, // 24 horas
    ) {}

    public function exists(string $eventId): bool
    {
        $key    = self::KEY_PREFIX . $eventId;
        $exists = (bool) $this->redis->exists($key);

        $this->logger->debug('Idempotency check', [
            'event_id' => $eventId,
            'exists'   => $exists,
        ]);

        return $exists;
    }

    public function store(string $eventId, int $ttlSeconds = 86400): void
    {
        $key = self::KEY_PREFIX . $eventId;
        $ttl = $ttlSeconds > 0 ? $ttlSeconds : $this->ttl;

        $this->redis->setex($key, $ttl, '1');

        $this->logger->debug('Idempotency key stored', [
            'event_id' => $eventId,
            'ttl'      => $ttl,
        ]);
    }
}