<?php

declare(strict_types=1);

namespace App\Application\ReconcileTransactions;

use App\Application\CreateCharge\OpenpayGatewayInterface;
use App\Application\Notification\SendNotificationMessage;
use App\Domain\Transaction\Repository\TransactionRepositoryInterface;
use App\Domain\Transaction\Service\ReconciliationService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;

final class ReconcileTransactionHandler implements MessageHandlerInterface
{
    public function __construct(
        private readonly TransactionRepositoryInterface $repository,
        private readonly OpenpayGatewayInterface        $gateway,
        private readonly ReconciliationService          $reconciliationService,
        private readonly MessageBusInterface            $messageBus,
        private readonly LoggerInterface                $logger,
    ) {}

    public function __invoke(ReconcileTransactionMessage $message): void
    {
        $transaction = $this->repository->findById($message->transactionId);

        if (!$transaction) {
            $this->logger->warning('Transaction not found for reconciliation', [
                'transaction_id' => $message->transactionId,
            ]);
            return;
        }

        // Verificar que aún necesita reconciliación
        if (!$this->reconciliationService->needsReconciliation($transaction)) {
            $this->logger->info('Transaction no longer needs reconciliation', [
                'transaction_id' => $transaction->id(),
                'status'         => $transaction->status()->value,
                'attempts'       => $transaction->reconciliationAttempts(),
            ]);
            return;
        }

        // Verificar si excedió el límite de reintentos
        if ($this->reconciliationService->requiresManualIntervention($transaction)) {
            $this->logger->critical('Transaction requires manual intervention', [
                'transaction_id' => $transaction->id(),
                'order_id'       => $transaction->orderId()->value(),
                'status'         => $transaction->status()->value,
                'attempts'       => $transaction->reconciliationAttempts(),
            ]);

            $this->messageBus->dispatch(new SendNotificationMessage(
                transactionId:  $transaction->id(),
                orderId:        $transaction->orderId()->value(),
                previousStatus: $transaction->status()->value,
                newStatus:      $transaction->status()->value,
                customerEmail:  $transaction->customerEmail(),
                errorCode:      'MANUAL_INTERVENTION_REQUIRED',
                errorMessage:   'Transaction exceeded max reconciliation attempts',
            ));
            return;
        }

        $openpayTransactionId = $transaction->openpayTransactionId();

        if (!$openpayTransactionId) {
            $this->logger->warning('Transaction has no Openpay ID, cannot reconcile', [
                'transaction_id' => $transaction->id(),
            ]);
            $transaction->registerReconciliationAttempt();
            $this->repository->save($transaction);
            return;
        }

        $this->logger->info('Reconciling transaction', [
            'transaction_id'         => $transaction->id(),
            'openpay_transaction_id' => $openpayTransactionId->value(),
            'current_status'         => $transaction->status()->value,
            'attempt'                => $transaction->reconciliationAttempts() + 1,
        ]);

        try {
            // Consultar el estatus real en Openpay
            $openpayResult = $this->gateway->getChargeStatus($openpayTransactionId->value());

            $previousStatus = $transaction->status();

            // Aplicar el resultado
            $statusChanged = $this->reconciliationService->applyOpenpayResult(
                transaction:    $transaction,
                openpayStatus:  $openpayResult['status'],
                errorCode:      $openpayResult['error_code'] ?? null,
                errorMessage:   $openpayResult['error_message'] ?? null,
            );

            $this->repository->save($transaction);

            $this->logger->info('Reconciliation completed', [
                'transaction_id'  => $transaction->id(),
                'status_changed'  => $statusChanged,
                'previous_status' => $previousStatus->value,
                'new_status'      => $transaction->status()->value,
            ]);

            // Si el estatus cambió a uno final, notificar
            if ($statusChanged && $transaction->status()->isFinal()) {
                $this->messageBus->dispatch(new SendNotificationMessage(
                    transactionId:  $transaction->id(),
                    orderId:        $transaction->orderId()->value(),
                    previousStatus: $previousStatus->value,
                    newStatus:      $transaction->status()->value,
                    customerEmail:  $transaction->customerEmail(),
                    errorCode:      $transaction->errorCode(),
                    errorMessage:   $transaction->errorMessage(),
                ));
            }

        } catch (\Throwable $e) {
            $this->logger->error('Reconciliation failed', [
                'transaction_id' => $transaction->id(),
                'error'          => $e->getMessage(),
            ]);

            $transaction->registerReconciliationAttempt();
            $this->repository->save($transaction);

            throw $e;
        }
    }
}