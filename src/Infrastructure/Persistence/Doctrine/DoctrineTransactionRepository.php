<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine;

use App\Domain\Transaction\Entity\Transaction;
use App\Domain\Transaction\Repository\TransactionRepositoryInterface;
use App\Domain\Transaction\ValueObject\Money;
use App\Domain\Transaction\ValueObject\OpenpayTransactionId;
use App\Domain\Transaction\ValueObject\OrderId;
use App\Domain\Transaction\ValueObject\TransactionStatus;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrineTransactionRepository implements TransactionRepositoryInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    private function conn(): \Doctrine\DBAL\Connection
    {
        return $this->entityManager->getConnection();
    }

    public function save(Transaction $transaction): void
    {
        $conn = $this->conn();

        $existing = $conn->fetchOne(
            'SELECT id FROM transactions WHERE id = ?',
            [$transaction->id()]
        );

        $data = [
            'id'                      => $transaction->id(),
            'order_id'                => $transaction->orderId()->value(),
            'amount'                  => $transaction->money()->amount(),
            'currency'                => $transaction->money()->currency(),
            'description'             => $transaction->description(),
            'customer_email'          => $transaction->customerEmail(),
            'status'                  => $transaction->status()->value,
            'openpay_transaction_id'  => $transaction->openpayTransactionId()?->value(),
            'error_code'              => $transaction->errorCode(),
            'error_message'           => $transaction->errorMessage(),
            'reconciliation_attempts' => $transaction->reconciliationAttempts(),
            'updated_at'              => $transaction->updatedAt()->format('Y-m-d H:i:s'),
        ];

        if ($existing) {
            $conn->update('transactions', $data, ['id' => $transaction->id()]);
        } else {
            $data['created_at'] = $transaction->createdAt()->format('Y-m-d H:i:s');
            $conn->insert('transactions', $data);
        }
    }

    public function findById(string $id): ?Transaction
    {
        $conn = $this->conn();

        $row = $conn->fetchAssociative(
            'SELECT * FROM transactions WHERE id = ?',
            [$id]
        );

        return $row ? $this->hydrate($row) : null;
    }

    public function findByOrderId(OrderId $orderId): ?Transaction
    {
        $conn = $this->conn();

        $row = $conn->fetchAssociative(
            'SELECT * FROM transactions WHERE order_id = ?',
            [$orderId->value()]
        );

        return $row ? $this->hydrate($row) : null;
    }

    public function findByOpenpayTransactionId(OpenpayTransactionId $openpayTransactionId): ?Transaction
    {
        $conn = $this->conn();

        $row = $conn->fetchAssociative(
            'SELECT * FROM transactions WHERE openpay_transaction_id = ?',
            [$openpayTransactionId->value()]
        );

        return $row ? $this->hydrate($row) : null;
    }

    /**
     * Busca transacciones atascadas usando SELECT FOR UPDATE SKIP LOCKED.
     * Esto previene condiciones de carrera entre el webhook processor
     * y el job de reconciliación.
     *
     * @return Transaction[]
     */
    public function findStuckTransactions(int $thresholdMinutes, int $limit): array
    {
        $conn = $this->conn();

        $sql = "
            SELECT * FROM transactions
            WHERE status IN ('pending', 'in_progress')
            AND updated_at < NOW() - INTERVAL '{$thresholdMinutes} minutes'
            AND reconciliation_attempts < 3
            LIMIT {$limit}
            FOR UPDATE SKIP LOCKED
        ";

        $rows = $conn->fetchAllAssociative($sql);

        return array_map(fn(array $row) => $this->hydrate($row), $rows);
    }

    /**
     * @return Transaction[]
     */
    public function findByStatus(string $status, int $limit = 100): array
    {
        $conn = $this->conn();

        $rows = $conn->fetchAllAssociative(
            'SELECT * FROM transactions WHERE status = ? ORDER BY created_at DESC LIMIT ?',
            [$status, $limit]
        );

        return array_map(fn(array $row) => $this->hydrate($row), $rows);
    }

    /**
     * Reconstruye la entidad Transaction desde una fila de la base de datos.
     */
    private function hydrate(array $row): Transaction
    {
        return Transaction::reconstitute(
            id:                     $row['id'],
            orderId:                OrderId::fromString($row['order_id']),
            money:                  Money::fromCents((int) $row['amount'], $row['currency']),
            description:            $row['description'],
            customerEmail:          $row['customer_email'],
            status:                 TransactionStatus::from($row['status']),
            openpayTransactionId:   $row['openpay_transaction_id'],
            errorCode:              $row['error_code'],
            errorMessage:           $row['error_message'],
            reconciliationAttempts: (int) $row['reconciliation_attempts'],
            createdAt:              new \DateTimeImmutable($row['created_at']),
            updatedAt:              new \DateTimeImmutable($row['updated_at']),
        );
    }
}