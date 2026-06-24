<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification;

use App\Application\Notification\NotificationChannelInterface;
use App\Application\Notification\SendNotificationMessage;
use App\Domain\Transaction\ValueObject\TransactionStatus;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class SlackNotificationAdapter implements NotificationChannelInterface
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface     $logger,
        private readonly string              $webhookUrl,
    ) {}

    public function notify(SendNotificationMessage $message): void
    {
        $newStatus = TransactionStatus::from($message->newStatus);

        $slackMessage = $this->buildSlackMessage($message, $newStatus);

        $this->logger->info('Sending Slack notification', [
            'transaction_id' => $message->transactionId,
            'new_status'     => $message->newStatus,
        ]);

        try {
            $response = $this->httpClient->request('POST', $this->webhookUrl, [
                'json'    => $slackMessage,
                'timeout' => 10,
            ]);

            if ($response->getStatusCode() !== 200) {
                throw new \RuntimeException(
                    sprintf('Slack returned status %d', $response->getStatusCode())
                );
            }

        } catch (\Throwable $e) {
            $this->logger->error('Slack notification failed', [
                'transaction_id' => $message->transactionId,
                'error'          => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    private function buildSlackMessage(SendNotificationMessage $message, TransactionStatus $status): array
    {
        $emoji = match($status) {
            TransactionStatus::COMPLETED  => '✅',
            TransactionStatus::FAILED     => '❌',
            TransactionStatus::CANCELLED  => '🚫',
            TransactionStatus::REFUNDED   => '↩️',
            TransactionStatus::CHARGEBACK => '⚠️',
            default                       => 'ℹ️',
        };

        $color = match($status) {
            TransactionStatus::COMPLETED  => '#36a64f',
            TransactionStatus::FAILED     => '#e01e5a',
            TransactionStatus::CANCELLED  => '#ff9800',
            TransactionStatus::REFUNDED   => '#2196f3',
            TransactionStatus::CHARGEBACK => '#ff5722',
            default                       => '#607d8b',
        };

        $text = match(true) {
            $message->errorCode === 'MANUAL_INTERVENTION_REQUIRED' =>
                "🚨 *Transacción requiere intervención manual*",
            default =>
                sprintf('%s *Transacción %s*', $emoji, $status->label()),
        };

        return [
            'attachments' => [
                [
                    'color'  => $color,
                    'title'  => $text,
                    'fields' => [
                        [
                            'title' => 'Order ID',
                            'value' => $message->orderId,
                            'short' => true,
                        ],
                        [
                            'title' => 'Transaction ID',
                            'value' => $message->transactionId,
                            'short' => true,
                        ],
                        [
                            'title' => 'Cliente',
                            'value' => $message->customerEmail,
                            'short' => true,
                        ],
                        [
                            'title' => 'Estatus anterior',
                            'value' => $message->previousStatus,
                            'short' => true,
                        ],
                        [
                            'title' => 'Estatus nuevo',
                            'value' => $message->newStatus,
                            'short' => true,
                        ],
                        ...($message->errorCode ? [[
                            'title' => 'Código de error',
                            'value' => $message->errorCode,
                            'short' => true,
                        ]] : []),
                        ...($message->errorMessage ? [[
                            'title' => 'Mensaje de error',
                            'value' => $message->errorMessage,
                            'short' => false,
                        ]] : []),
                    ],
                    'footer' => 'openpay-gateway',
                    'ts'     => time(),
                ],
            ],
        ];
    }
}