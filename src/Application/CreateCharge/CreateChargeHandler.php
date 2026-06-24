<?php

declare(strict_types=1);

namespace App\Application\CreateCharge;

use App\Domain\Transaction\Entity\Transaction;
use App\Domain\Transaction\Repository\TransactionRepositoryInterface;
use App\Domain\Transaction\ValueObject\Money;
use App\Domain\Transaction\ValueObject\OpenpayTransactionId;
use App\Domain\Transaction\ValueObject\OrderId;
use App\Infrastructure\Monitoring\CorrelationIdService;
use Psr\Log\LoggerInterface;

final class CreateChargeHandler
{
    public function __construct(
        private readonly TransactionRepositoryInterface $repository,
        private readonly OpenpayGatewayInterface        $gateway,
        private readonly LoggerInterface                $logger,
        private readonly CorrelationIdService           $correlationId,
    ) {}

    public function handle(CreateChargeCommand $command): CreateChargeResult
    {
        $correlationId = $this->correlationId->generate();

        $this->logger->info('Creating charge', [
            'correlation_id' => $correlationId,
            'order_id'       => $command->orderId,
            'amount'         => $command->amount,
            'currency'       => $command->currency,
            'customer_email' => $command->customerEmail,
        ]);

        // 1. Crear la transacción en estado pending
        $transaction = Transaction::create(
            orderId:       OrderId::fromString($command->orderId),
            money:         Money::fromFloat($command->amount, $command->currency),
            description:   $command->description,
            customerEmail: $command->customerEmail,
        );

        // 2. Persistir antes de llamar a Openpay
        $this->repository->save($transaction);

        $this->logger->info('Transaction saved locally', [
            'correlation_id' => $correlationId,
            'transaction_id' => $transaction->id(),
            'order_id'       => $command->orderId,
            'status'         => $transaction->status()->value,
        ]);

        try {
            // 3. Crear el cargo en Openpay — medir tiempo de respuesta
            $start = microtime(true);

            $openpayTransactionId = $this->gateway->createCharge(
                transaction: $transaction,
                cardData: [
                    'card_number'      => $command->cardNumber,
                    'holder_name'      => $command->cardHolderName,
                    'expiration_year'  => $command->cardExpirationYear,
                    'expiration_month' => $command->cardExpirationMonth,
                    'cvv2'             => $command->cardCvv2,
                    'client_ip'        => $command->clientIp,
                ],
            );

            $elapsedMs = round((microtime(true) - $start) * 1000);

            // 4. Confirmar el ID de Openpay en la transacción
            $transaction->confirmCreation(
                OpenpayTransactionId::fromString($openpayTransactionId)
            );

            $this->repository->save($transaction);

            $this->logger->info('Charge created successfully in Openpay', [
                'correlation_id'         => $correlationId,
                'transaction_id'         => $transaction->id(),
                'openpay_transaction_id' => $openpayTransactionId,
                'elapsed_ms'             => $elapsedMs,
            ]);

            return CreateChargeResult::success(
                transactionId:        $transaction->id(),
                openpayTransactionId: $openpayTransactionId,
                status:               $transaction->status()->value,
            );

        } catch (\App\Infrastructure\Openpay\OpenpayException $e) {
            // Cargo rechazado por Openpay — actualizar estatus y retornar resultado
            $transaction->updateStatus(
                newStatus:    \App\Domain\Transaction\ValueObject\TransactionStatus::FAILED,
                errorCode:    (string) $e->openpayErrorCode(),
                errorMessage: $e->getMessage(),
            );
            $this->repository->save($transaction);

            $this->logger->warning('Charge rejected by Openpay', [
                'order_id'          => $command->orderId,
                'error_code'        => $e->openpayErrorCode(),
                'internal_category' => $e->internalCategory(),
                'retryable'         => $e->isRetryable(),
            ]);

            return CreateChargeResult::failure(
                transactionId: $transaction->id(),
                errorCode:     (string) $e->openpayErrorCode(),
                errorMessage:  $e->getMessage(),
                userMessage:   $e->userMessage(),
            );

        } catch (\Throwable $e) {
            $this->logger->error('Unexpected error creating charge', [
                'order_id' => $command->orderId,
                'error'    => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}