<?php

declare(strict_types=1);

namespace App\Application\Notification;

use App\Domain\Transaction\ValueObject\TransactionStatus;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;

final class SendNotificationHandler implements MessageHandlerInterface
{
    public function __construct(
        private readonly NotificationChannelInterface $channel,
        private readonly LoggerInterface              $logger,
    ) {}

    public function __invoke(SendNotificationMessage $message): void
    {
        $this->logger->info('Sending notification', [
            'transaction_id'  => $message->transactionId,
            'order_id'        => $message->orderId,
            'previous_status' => $message->previousStatus,
            'new_status'      => $message->newStatus,
            'customer_email'  => $message->customerEmail,
        ]);

        try {
            $this->channel->notify($message);

            $this->logger->info('Notification sent successfully', [
                'transaction_id' => $message->transactionId,
                'new_status'     => $message->newStatus,
                'channel'        => get_class($this->channel),
                'customer_email' => $message->customerEmail,
            ]);

        } catch (\Throwable $e) {
            $this->logger->error('Failed to send notification', [
                'transaction_id' => $message->transactionId,
                'error'          => $e->getMessage(),
            ]);

            // Re-lanzar para que Messenger aplique el backoff y reintente
            throw $e;
        }
    }
}