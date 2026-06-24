<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\CreateCharge;

use App\Application\CreateCharge\CreateChargeCommand;
use App\Application\CreateCharge\CreateChargeHandler;
use App\Application\CreateCharge\OpenpayGatewayInterface;
use App\Domain\Transaction\Repository\TransactionRepositoryInterface;
use App\Infrastructure\Openpay\ErrorMapper;
use App\Infrastructure\Openpay\OpenpayException;
use App\Infrastructure\Monitoring\CorrelationIdService;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class CreateChargeHandlerTest extends TestCase
{
    private TransactionRepositoryInterface $repository;
    private OpenpayGatewayInterface        $gateway;
    private CreateChargeHandler            $handler;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(TransactionRepositoryInterface::class);
        $this->gateway    = $this->createMock(OpenpayGatewayInterface::class);

        $this->handler = new CreateChargeHandler(
            repository:    $this->repository,
            gateway:       $this->gateway,
            logger:        new NullLogger(),
            correlationId: new CorrelationIdService(),
        );
    }

    public function test_successful_charge_returns_success_result(): void
    {
        $this->repository->expects($this->exactly(2))->method('save');
        $this->gateway->expects($this->once())->method('createCharge')->willReturn('openpay-txn-123');

        $result = $this->handler->handle($this->createCommand());

        $this->assertTrue($result->success);
        $this->assertNotNull($result->transactionId);
        $this->assertEquals('openpay-txn-123', $result->openpayTransactionId);
        $this->assertEquals('pending', $result->status); // El webhook actualizará a completed
    }

    public function test_insufficient_funds_returns_failure_result(): void
    {
        $this->repository->expects($this->exactly(2))->method('save');
        $this->gateway->expects($this->once())->method('createCharge')
            ->willThrowException(
                OpenpayException::fromOpenpayError(
                    ['error_code' => 3003, 'description' => 'Card insufficient funds'],
                    new ErrorMapper()
                )
            );

        $result = $this->handler->handle($this->createCommand());

        $this->assertFalse($result->success);
        $this->assertEquals('3003', $result->errorCode);
    }

    public function test_stolen_card_returns_failure_result(): void
    {
        $this->repository->expects($this->exactly(2))->method('save');
        $this->gateway->expects($this->once())->method('createCharge')
            ->willThrowException(
                OpenpayException::fromOpenpayError(
                    ['error_code' => 3004, 'description' => 'Card reported as stolen'],
                    new ErrorMapper()
                )
            );

        $result = $this->handler->handle($this->createCommand());

        $this->assertFalse($result->success);
        $this->assertEquals('3004', $result->errorCode);
    }

    private function createCommand(): CreateChargeCommand
    {
        return new CreateChargeCommand(
            orderId:            'order-test-001',
            amount:             100.00,
            currency:           'MXN',
            description:        'Cargo de prueba',
            customerEmail:      'test@example.com',
            cardNumber:         '4111111111111111',
            cardHolderName:     'Juan Perez',
            cardExpirationYear: '26',
            cardExpirationMonth:'12',
            cardCvv2:           '123',
            clientIp:           '127.0.0.1',
        );
    }
}