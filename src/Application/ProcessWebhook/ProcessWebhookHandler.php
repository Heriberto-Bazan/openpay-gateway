<?php

declare(strict_types=1);

namespace App\Application\ProcessWebhook;

use App\Application\Notification\SendNotificationMessage;
use App\Domain\Transaction\Repository\TransactionRepositoryInterface;
use App\Domain\Transaction\ValueObject\OpenpayTransactionId;
use App\Domain\Transaction\ValueObject\TransactionStatus;
use App\Infrastructure\Cache\IdempotencyStoreInterface;
use App\Infrastructure\Monitoring\CorrelationIdService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;

final class ProcessWebhookHandler implements MessageHandlerInterface
{
    public function __construct(
        private readonly TransactionRepositoryInterface $repository,
        private readonly IdempotencyStoreInterface      $idempotencyStore,
        private readonly MessageBusInterface            $messageBus,
        private readonly LoggerInterface                $logger,
        private readonly CorrelationIdService           $correlationId,
    ) {}

    public function __invoke(ProcessWebhookMessage $message): void
    {
        $correlationId = $this->correlationId->generate();

        $this->logger->info('Processing webhook', [
            'correlation_id' => $correlationId,
            'event_id'       => $message->eventId,
            'event_type'     => $message->eventType,
        ]);

        // 1. Verificar idempotencia — ¿ya procesamos este evento?
        if ($this->idempotencyStore->exists($message->eventId)) {
            $this->logger->info('Webhook already processed, skipping', [
                'correlation_id' => $correlationId,
                'event_id'       => $message->eventId,
            ]);
            return;
        }

        // 2. Manejar evento de verificación de Openpay
        if ($message->eventType === 'verification') {
            $this->logger->info('Webhook verification received', [
                'correlation_id'    => $correlationId,
                'event_id'          => $message->eventId,
                'verification_code' => $message->payload['verification_code'] ?? null,
            ]);
            $this->idempotencyStore->store($message->eventId);
            return;
        }

        // 3. Extraer datos del payload de Openpay
        $transaction = $message->payload['transaction'] ?? null;

        if (!$transaction) {
            $this->logger->warning('Webhook payload missing transaction data', [
                'event_id' => $message->eventId,
                'payload'  => $message->payload,
            ]);
            return;
        }

        $openpayTransactionId = $transaction['id'] ?? null;
        $openpayStatus        = $transaction['status'] ?? null;
        $errorCode            = $transaction['error_code'] ?? null;
        $errorMessage         = $transaction['error_message'] ?? null;

        if (!$openpayTransactionId || !$openpayStatus) {
            $this->logger->warning('Webhook missing transaction id or status', [
                'event_id'    => $message->eventId,
                'transaction' => $transaction,
            ]);
            return;
        }

        // 4. Buscar la transacción local
        $localTransaction = $this->repository->findByOpenpayTransactionId(
            OpenpayTransactionId::fromString($openpayTransactionId)
        );

        if (!$localTransaction) {
            $this->logger->warning('Transaction not found locally', [
                'event_id'              => $message->eventId,
                'openpay_transaction_id' => $openpayTransactionId,
            ]);
            return;
        }

        $previousStatus = $localTransaction->status();

        // 5. Actualizar el estatus local
        try {
            $newStatus = TransactionStatus::fromOpenpay($openpayStatus);
            $localTransaction->updateStatus($newStatus, $errorCode, $errorMessage);
            $this->repository->save($localTransaction);
        } catch (\InvalidArgumentException $e) {
            $this->logger->error('Unknown Openpay status received', [
                'event_id'       => $message->eventId,
                'openpay_status' => $openpayStatus,
                'error'          => $e->getMessage(),
            ]);
            return;
        }

        $this->logger->info('Transaction status updated via webhook', [
            'correlation_id'         => $correlationId,
            'transaction_id'         => $localTransaction->id(),
            'openpay_transaction_id' => $openpayTransactionId,
            'previous_status'        => $previousStatus->value,
            'new_status'             => $localTransaction->status()->value,
        ]);

        // 6. Marcar como procesado en el store de idempotencia
        $this->idempotencyStore->store($message->eventId);

        // 7. Si el estatus cambió a uno final, disparar notificación
        if ($localTransaction->status()->isFinal() && $previousStatus !== $localTransaction->status()) {
            $this->messageBus->dispatch(new SendNotificationMessage(
                transactionId:  $localTransaction->id(),
                orderId:        $localTransaction->orderId()->value(),
                previousStatus: $previousStatus->value,
                newStatus:      $localTransaction->status()->value,
                customerEmail:  $localTransaction->customerEmail(),
                errorCode:      $localTransaction->errorCode(),
                errorMessage:   $localTransaction->errorMessage(),
            ));
        }
    }
}