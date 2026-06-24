<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Openpay;

use App\Infrastructure\Openpay\ErrorMapper;
use PHPUnit\Framework\TestCase;

final class ErrorMapperTest extends TestCase
{
    private ErrorMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = new ErrorMapper();
    }

    public function test_maps_3001_card_declined(): void
    {
        $result = $this->mapper->map(3001);
        $this->assertEquals('card_rejection', $result['internal_category']);
        $this->assertFalse($result['retryable']);
    }

    public function test_maps_3003_insufficient_funds(): void
    {
        $result = $this->mapper->map(3003);
        $this->assertEquals('card_rejection', $result['internal_category']);
        $this->assertStringContainsString('fondos', $result['user_message']);
    }

    public function test_maps_3004_stolen_card(): void
    {
        $result = $this->mapper->map(3004);
        $this->assertEquals('card_fraud', $result['internal_category']);
        $this->assertTrue($result['notify_support']);
    }

    public function test_maps_3005_fraud_detection(): void
    {
        $result = $this->mapper->map(3005);
        $this->assertEquals('card_fraud', $result['internal_category']);
    }

    public function test_unknown_error_returns_default(): void
    {
        $result = $this->mapper->map(9999);
        $this->assertEquals('unknown_error', $result['internal_category']);
    }

    public function test_is_retryable_helper(): void
    {
        $this->assertFalse($this->mapper->isRetryable(3001));
        $this->assertTrue($this->mapper->isRetryable(1004));
    }
}