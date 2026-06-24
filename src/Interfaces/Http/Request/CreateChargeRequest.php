<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateChargeRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'El order_id es requerido.')]
        #[Assert\Length(max: 255, maxMessage: 'El order_id no puede exceder 255 caracteres.')]
        public readonly string $orderId,

        #[Assert\NotBlank(message: 'El monto es requerido.')]
        #[Assert\Positive(message: 'El monto debe ser mayor a cero.')]
        #[Assert\Type(type: 'float', message: 'El monto debe ser un número decimal.')]
        public readonly float $amount,

        #[Assert\NotBlank(message: 'La moneda es requerida.')]
        #[Assert\Choice(choices: ['MXN', 'USD'], message: 'La moneda debe ser MXN o USD.')]
        public readonly string $currency,

        #[Assert\NotBlank(message: 'La descripción es requerida.')]
        #[Assert\Length(max: 250, maxMessage: 'La descripción no puede exceder 250 caracteres.')]
        public readonly string $description,

        #[Assert\NotBlank(message: 'El email del cliente es requerido.')]
        #[Assert\Email(message: 'El email del cliente no es válido.')]
        public readonly string $customerEmail,

        #[Assert\NotBlank(message: 'El número de tarjeta es requerido.')]
        #[Assert\Length(min: 15, max: 16, exactMessage: 'El número de tarjeta debe tener entre 15 y 16 dígitos.')]
        public readonly string $cardNumber,

        #[Assert\NotBlank(message: 'El nombre del titular es requerido.')]
        public readonly string $cardHolderName,

        #[Assert\NotBlank(message: 'El año de expiración es requerido.')]
        #[Assert\Length(exactly: 2, exactMessage: 'El año de expiración debe tener 2 dígitos (YY).')]
        public readonly string $cardExpirationYear,

        #[Assert\NotBlank(message: 'El mes de expiración es requerido.')]
        #[Assert\Length(exactly: 2, exactMessage: 'El mes de expiración debe tener 2 dígitos (MM).')]
        public readonly string $cardExpirationMonth,

        #[Assert\NotBlank(message: 'El CVV2 es requerido.')]
        #[Assert\Length(min: 3, max: 4, exactMessage: 'El CVV2 debe tener 3 o 4 dígitos.')]
        public readonly string $cardCvv2,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            orderId:             $data['order_id'] ?? '',
            amount:              (float) ($data['amount'] ?? 0),
            currency:            $data['currency'] ?? 'MXN',
            description:         $data['description'] ?? '',
            customerEmail:       $data['customer_email'] ?? '',
            cardNumber:          $data['card']['card_number'] ?? '',
            cardHolderName:      $data['card']['holder_name'] ?? '',
            cardExpirationYear:  $data['card']['expiration_year'] ?? '',
            cardExpirationMonth: $data['card']['expiration_month'] ?? '',
            cardCvv2:            $data['card']['cvv2'] ?? '',
        );
    }
}