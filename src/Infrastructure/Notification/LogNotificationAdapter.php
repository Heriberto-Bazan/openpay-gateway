<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification;

use App\Application\Notification\NotificationChannelInterface;
use App\Application\Notification\SendNotificationMessage;
use Psr\Log\LoggerInterface;

final class LogNotificationAdapter implements NotificationChannelInterface
{
    public function __construct(
        private readonly LoggerInterface $logger,
    ) {}

    public function notify(SendNotificationMessage $message): void
    {
        $this->logger->info('[NOTIFICATION] Transaction status changed', [
            'transaction_id'  => $message->transactionId,
            'order_id'        => $message->orderId,
            'customer_email'  => $message->customerEmail,
            'previous_status' => $message->previousStatus,
            'new_status'      => $message->newStatus,
            'error_code'      => $message->errorCode,
            'error_message'   => $message->errorMessage,
            'channel'         => 'log',
            'notified_at'     => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
        ]);
    }
}