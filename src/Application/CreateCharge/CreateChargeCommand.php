<?php

declare(strict_types=1);

namespace App\Application\CreateCharge;

final readonly class CreateChargeCommand
{
    public function __construct(
        public string $orderId,
        public float  $amount,
        public string $currency,
        public string $description,
        public string $customerEmail,
        public string $cardNumber,
        public string $cardHolderName,
        public string $cardExpirationYear,
        public string $cardExpirationMonth,
        public string $cardCvv2,
        public string $clientIp = '127.0.0.1',
    ) {}
}