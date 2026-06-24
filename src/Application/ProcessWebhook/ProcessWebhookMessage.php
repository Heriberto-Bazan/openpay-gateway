<?php

declare(strict_types=1);

namespace App\Application\ProcessWebhook;

final readonly class ProcessWebhookMessage
{
    public function __construct(
        public string $eventId,
        public string $eventType,
        public array  $payload,
        public string $receivedAt,
    ) {}
}