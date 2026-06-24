<?php

declare(strict_types=1);

namespace App\Application\Notification;

final readonly class SendNotificationMessage
{
    public function __construct(
        public string  $transactionId,
        public string  $orderId,
        public string  $previousStatus,
        public string  $newStatus,
        public string  $customerEmail,
        public ?string $errorCode = null,
        public ?string $errorMessage = null,
    ) {}
}