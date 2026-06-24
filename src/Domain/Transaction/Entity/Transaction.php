<?php

declare(strict_types=1);

namespace App\Domain\Transaction\Entity;

use App\Domain\Transaction\Event\TransactionStatusChanged;
use App\Domain\Transaction\Event\TransactionStuck;
use App\Domain\Transaction\ValueObject\Money;
use App\Domain\Transaction\ValueObject\OpenpayTransactionId;
use App\Domain\Transaction\ValueObject\OrderId;
use App\Domain\Transaction\ValueObject\TransactionId;
use App\Domain\Transaction\ValueObject\TransactionStatus;

final class Transaction
{
    private array $domainEvents = [];

    private function __construct(
        private readonly string              $id,
        private readonly OrderId             $orderId,
        private readonly Money               $money,
        private readonly string              $description,
        private readonly string              $customerEmail,
        private TransactionStatus            $status,
        private ?OpenpayTransactionId        $openpayTransactionId,
        private ?string                      $errorCode,
        private ?string                      $errorMessage,
        private int                          $reconciliationAttempts,
        private readonly \DateTimeImmutable  $createdAt,
        private \DateTimeImmutable           $updatedAt,
    ) {}

    // ─── Factory methods ───────────────────────────────────────────────────

    public static function create(
        OrderId $orderId,
        Money   $money,
        string  $description,
        string  $customerEmail,
    ): self {
        return new self(
            id:                     (string) TransactionId::generate(),
            orderId:                $orderId,
            money:                  $money,
            description:            $description,
            customerEmail:          $customerEmail,
            status:                 TransactionStatus::PENDING,
            openpayTransactionId:   null,
            errorCode:              null,
            errorMessage:           null,
            reconciliationAttempts: 0,
            createdAt:              new \DateTimeImmutable(),
            updatedAt:              new \DateTimeImmutable(),
        );
    }

    public static function reconstitute(
        string             $id,
        OrderId            $orderId,
        Money              $money,
        string             $description,
        string             $customerEmail,
        TransactionStatus  $status,
        ?string            $openpayTransactionId,
        ?string            $errorCode,
        ?string            $errorMessage,
        int                $reconciliationAttempts,
        \DateTimeImmutable $createdAt,
        \DateTimeImmutable $updatedAt,
    ): self {
        return new self(
            id:                     $id,
            orderId:                $orderId,
            money:                  $money,
            description:            $description,
            customerEmail:          $customerEmail,
            status:                 $status,
            openpayTransactionId:   $openpayTransactionId
                ? OpenpayTransactionId::fromString($openpayTransactionId)
                : null,
            errorCode:              $errorCode,
            errorMessage:           $errorMessage,
            reconciliationAttempts: $reconciliationAttempts,
            createdAt:              $createdAt,
            updatedAt:              $updatedAt,
        );
    }

    // ─── Comportamiento del dominio ────────────────────────────────────────

    /**
     * Cuando Openpay confirma que el cargo fue creado exitosamente.
     */
    public function confirmCreation(OpenpayTransactionId $openpayTransactionId): void
    {
        $this->openpayTransactionId = $openpayTransactionId;
        $this->updatedAt            = new \DateTimeImmutable();
    }

    /**
     * Actualiza el estatus de la transacción.
     * Solo permite transiciones válidas y registra el evento de dominio.
     */
    public function updateStatus(
        TransactionStatus $newStatus,
        ?string           $errorCode = null,
        ?string           $errorMessage = null,
    ): void {
        // No actualizar si ya está en un estatus final
        if ($this->status->isFinal()) {
            return;
        }

        // No actualizar si el estatus es el mismo
        if ($this->status === $newStatus) {
            return;
        }

        $previousStatus = $this->status;

        $this->status       = $newStatus;
        $this->errorCode    = $errorCode;
        $this->errorMessage = $errorMessage;
        $this->updatedAt    = new \DateTimeImmutable();

        // Registrar evento de dominio
        $this->domainEvents[] = TransactionStatusChanged::occur(
            transactionId:  $this->id,
            orderId:        $this->orderId->value(),
            previousStatus: $previousStatus,
            newStatus:      $newStatus,
            errorCode:      $errorCode,
            errorMessage:   $errorMessage,
        );
    }

    /**
     * Registra un intento de reconciliación.
     */
    public function registerReconciliationAttempt(): void
    {
        $this->reconciliationAttempts++;
        $this->updatedAt = new \DateTimeImmutable();
    }

    /**
     * Detecta si esta transacción está atascada según el umbral de minutos.
     */
    public function isStuck(int $thresholdMinutes): bool
    {
        if (!$this->status->isStuck()) {
            return false;
        }

        $minutesElapsed = (int) (
            ((new \DateTimeImmutable())->getTimestamp() - $this->updatedAt->getTimestamp()) / 60
        );

        return $minutesElapsed >= $thresholdMinutes;
    }

    /**
     * Emite el evento de transacción atascada.
     */
    public function markAsStuck(): void
    {
        $this->domainEvents[] = TransactionStuck::detect(
            transactionId: $this->id,
            orderId:       $this->orderId->value(),
            currentStatus: $this->status,
            stuckSince:    $this->updatedAt,
        );
    }

    // ─── Getters ───────────────────────────────────────────────────────────

    public function id(): string
    {
        return $this->id;
    }

    public function orderId(): OrderId
    {
        return $this->orderId;
    }

    public function money(): Money
    {
        return $this->money;
    }

    public function description(): string
    {
        return $this->description;
    }

    public function customerEmail(): string
    {
        return $this->customerEmail;
    }

    public function status(): TransactionStatus
    {
        return $this->status;
    }

    public function openpayTransactionId(): ?OpenpayTransactionId
    {
        return $this->openpayTransactionId;
    }

    public function errorCode(): ?string
    {
        return $this->errorCode;
    }

    public function errorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function reconciliationAttempts(): int
    {
        return $this->reconciliationAttempts;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function updatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    // ─── Domain Events ─────────────────────────────────────────────────────

    public function pullDomainEvents(): array
    {
        $events            = $this->domainEvents;
        $this->domainEvents = [];

        return $events;
    }

    public function hasDomainEvents(): bool
    {
        return !empty($this->domainEvents);
    }
}