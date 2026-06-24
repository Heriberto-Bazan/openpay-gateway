<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Transaction\Entity;

use App\Domain\Transaction\Entity\Transaction;
use App\Domain\Transaction\ValueObject\Money;
use App\Domain\Transaction\ValueObject\OpenpayTransactionId;
use App\Domain\Transaction\ValueObject\OrderId;
use App\Domain\Transaction\ValueObject\TransactionStatus;
use PHPUnit\Framework\TestCase;

final class TransactionTest extends TestCase
{
    public function test_create_transaction_with_pending_status(): void
    {
        $transaction = Transaction::create(
            orderId:       OrderId::fromString('order-test-001'),
            money:         Money::fromFloat(100.00, 'MXN'),
            description:   'Cargo de prueba',
            customerEmail: 'test@example.com',
        );

        $this->assertNotEmpty($transaction->id());
        $this->assertEquals('order-test-001', $transaction->orderId()->value());
        $this->assertEquals(10000, $transaction->money()->amount());
        $this->assertEquals('MXN', $transaction->money()->currency());
        $this->assertEquals(TransactionStatus::PENDING, $transaction->status());
        $this->assertNull($transaction->openpayTransactionId());
        $this->assertEquals(0, $transaction->reconciliationAttempts());
    }

    public function test_confirm_creation_sets_openpay_transaction_id(): void
    {
        $transaction = $this->createTransaction();

        $transaction->confirmCreation(
            OpenpayTransactionId::fromString('openpay-123')
        );

        $this->assertEquals('openpay-123', $transaction->openpayTransactionId()->value());
    }

    public function test_update_status_to_completed(): void
    {
        $transaction = $this->createTransaction();
        $transaction->updateStatus(TransactionStatus::COMPLETED);

        $this->assertEquals(TransactionStatus::COMPLETED, $transaction->status());
        $this->assertTrue($transaction->status()->isFinal());
        $this->assertCount(1, $transaction->pullDomainEvents());
    }

    public function test_update_status_to_failed_with_error(): void
    {
        $transaction = $this->createTransaction();

        $transaction->updateStatus(
            newStatus:    TransactionStatus::FAILED,
            errorCode:    '3003',
            errorMessage: 'La tarjeta no tiene fondos suficientes.',
        );

        $this->assertEquals(TransactionStatus::FAILED, $transaction->status());
        $this->assertEquals('3003', $transaction->errorCode());
        $this->assertTrue($transaction->status()->isFinal());
    }

    public function test_cannot_update_status_when_final(): void
    {
        $transaction = $this->createTransaction();
        $transaction->updateStatus(TransactionStatus::COMPLETED);
        $transaction->updateStatus(TransactionStatus::FAILED);

        $this->assertEquals(TransactionStatus::COMPLETED, $transaction->status());
    }

    public function test_register_reconciliation_attempt(): void
    {
        $transaction = $this->createTransaction();
        $transaction->registerReconciliationAttempt();
        $transaction->registerReconciliationAttempt();

        $this->assertEquals(2, $transaction->reconciliationAttempts());
    }

    public function test_is_stuck_returns_false_when_completed(): void
    {
        $transaction = $this->createTransaction();
        $transaction->updateStatus(TransactionStatus::COMPLETED);

        $this->assertFalse($transaction->isStuck(15));
    }

    public function test_domain_events_cleared_after_pull(): void
    {
        $transaction = $this->createTransaction();
        $transaction->updateStatus(TransactionStatus::COMPLETED);

        $events = $transaction->pullDomainEvents();
        $this->assertCount(1, $events);
        $this->assertCount(0, $transaction->pullDomainEvents());
    }

    private function createTransaction(): Transaction
    {
        return Transaction::create(
            orderId:       OrderId::fromString('order-test-001'),
            money:         Money::fromFloat(100.00, 'MXN'),
            description:   'Cargo de prueba',
            customerEmail: 'test@example.com',
        );
    }
}