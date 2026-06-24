<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Transaction\ValueObject;

use App\Domain\Transaction\ValueObject\Money;
use App\Domain\Shared\Exception\InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function test_from_float_converts_to_cents(): void
    {
        $money = Money::fromFloat(100.00, 'MXN');

        $this->assertEquals(10000, $money->amount());
        $this->assertEquals('MXN', $money->currency());
        $this->assertEquals(100.00, $money->toOpenpayAmount());
    }

    public function test_from_cents(): void
    {
        $money = Money::fromCents(10000, 'MXN');

        $this->assertEquals(10000, $money->amount());
        $this->assertEquals(100.00, $money->toOpenpayAmount());
    }

    public function test_throws_on_zero_amount(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::fromFloat(0, 'MXN');
    }

    public function test_throws_on_negative_amount(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::fromFloat(-100, 'MXN');
    }

    public function test_throws_on_unsupported_currency(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::fromFloat(100, 'EUR');
    }

    public function test_supports_usd(): void
    {
        $money = Money::fromFloat(50.00, 'USD');
        $this->assertEquals('USD', $money->currency());
    }
}