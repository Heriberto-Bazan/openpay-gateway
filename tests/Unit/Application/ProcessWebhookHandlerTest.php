<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\ProcessWebhook;

use App\Application\ProcessWebhook\ProcessWebhookHandler;
use App\Application\ProcessWebhook\ProcessWebhookMessage;
use App\Domain\Transaction\Entity\Transaction;
use App\Domain\Transaction\Repository\TransactionRepositoryInterface;
use App\Domain\Transaction\ValueObject\Money;
use App\Domain\Transaction\ValueObject\OpenpayTransactionId;
use App\Domain\Transaction\ValueObject\OrderId;
use App\Domain\Transaction\ValueObject\TransactionStatus;
use App\Infrastructure\Cache\IdempotencyStoreInterface;
use App\Infrastructure\Monitoring\CorrelationIdService;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

final class ProcessWebhookHandlerTest extends TestCase
{
    private TransactionRepositoryInterface $repository;
    private IdempotencyStoreInterface      $idempotencyStore;
    private MessageBusInterface            $messageBus;
    private ProcessWebhookHandler          $handler;

    protected function setUp(): void
    {
        $this->repository       = $this->createMock(TransactionRepositoryInterface::class);
        $this->idempotencyStore = $this->createMock(IdempotencyStoreInterface::class);
        $this->messageBus       = $this->createMock(MessageBusInterface::class);

        $this->handler = new ProcessWebhookHandler(
            repository:       $this->repository,
            idempotencyStore: $this->idempotencyStore,
            messageBus:       $this->messageBus,
            logger:           new NullLogger(),
            correlationId:    new CorrelationIdService(),
        );
    }

    public function test_charge_succeeded_updates_transaction_to_completed(): void
    {
        $transaction = $this->createPendingTransaction();

        $this->idempotencyStore->method('exists')->willReturn(false);
        $this->repository->method('findByOpenpayTransactionId')->willReturn($transaction);
        $this->repository->expects($this->once())->method('save');
        $this->messageBus->method('dispatch')->willReturn(new Envelope(new \stdClass()));

        $message = new ProcessWebhookMessage(
            eventId:    'evt-001',
            eventType:  'charge.succeeded',
            payload:    [
                'transaction' => [
                    'id'     => 'openpay-txn-001',
                    'status' => 'completed',
                ],
            ],
            receivedAt: '2026-06-24T10:00:00-06:00',
        );

        ($this->handler)($message);

        $this->assertEquals(TransactionStatus::COMPLETED, $transaction->status());
    }

    public function test_verification_event_is_handled_and_stored(): void
    {
        $this->idempotencyStore->method('exists')->willReturn(false);
        $this->idempotencyStore->expects($this->once())->method('store');
        $this->repository->expects($this->never())->method('save');

        $message = new ProcessWebhookMessage(
            eventId:    'evt-verification-001',
            eventType:  'verification',
            payload:    ['verification_code' => 'ABC123'],
            receivedAt: '2026-06-24T10:00:00-06:00',
        );

        ($this->handler)($message);
    }

    public function test_duplicate_event_is_skipped(): void
    {
        $this->idempotencyStore->method('exists')->willReturn(true);
        $this->repository->expects($this->never())->method('findByOpenpayTransactionId');

        $message = new ProcessWebhookMessage(
            eventId:    'evt-duplicate-001',
            eventType:  'charge.succeeded',
            payload:    [],
            receivedAt: '2026-06-24T10:00:00-06:00',
        );

        ($this->handler)($message);
    }

    private function createPendingTransaction(): Transaction
    {
        $transaction = Transaction::create(
            orderId:       OrderId::fromString('order-test-001'),
            money:         Money::fromFloat(100.00, 'MXN'),
            description:   'Cargo de prueba',
            customerEmail: 'test@example.com',
        );

        $transaction->confirmCreation(OpenpayTransactionId::fromString('openpay-txn-001'));

        return $transaction;
    }
}