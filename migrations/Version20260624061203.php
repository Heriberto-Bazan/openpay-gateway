<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260624061203 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Crea las tablas transactions y messenger_messages';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("
            CREATE TABLE IF NOT EXISTS transactions (
                id                      VARCHAR(36)     NOT NULL,
                order_id                VARCHAR(255)    NOT NULL,
                amount                  INTEGER         NOT NULL,
                currency                VARCHAR(3)      NOT NULL DEFAULT 'MXN',
                description             VARCHAR(250)    NOT NULL,
                customer_email          VARCHAR(255)    NOT NULL,
                status                  VARCHAR(20)     NOT NULL DEFAULT 'pending',
                openpay_transaction_id  VARCHAR(255)    NULL,
                error_code              VARCHAR(10)     NULL,
                error_message           VARCHAR(500)    NULL,
                reconciliation_attempts INTEGER         NOT NULL DEFAULT 0,
                created_at              TIMESTAMP       NOT NULL DEFAULT NOW(),
                updated_at              TIMESTAMP       NOT NULL DEFAULT NOW(),
                CONSTRAINT pk_transactions PRIMARY KEY (id)
            )
        ");

        $this->addSql('CREATE UNIQUE INDEX idx_transactions_order_id ON transactions (order_id)');
        $this->addSql('CREATE INDEX idx_transactions_openpay_id ON transactions (openpay_transaction_id)');
        $this->addSql('CREATE INDEX idx_transactions_status ON transactions (status)');
        $this->addSql('CREATE INDEX idx_transactions_updated_at ON transactions (updated_at)');
        $this->addSql('CREATE INDEX idx_transactions_reconciliation ON transactions (status, updated_at, reconciliation_attempts)');

        $this->addSql("
            CREATE TABLE IF NOT EXISTS messenger_messages (
                id               BIGSERIAL       NOT NULL,
                body             TEXT            NOT NULL,
                headers          TEXT            NOT NULL,
                queue_name       VARCHAR(190)    NOT NULL,
                created_at       TIMESTAMP       NOT NULL,
                available_at     TIMESTAMP       NOT NULL,
                delivered_at     TIMESTAMP       NULL,
                CONSTRAINT pk_messenger_messages PRIMARY KEY (id)
            )
        ");

        $this->addSql('CREATE INDEX idx_messenger_queue_name ON messenger_messages (queue_name)');
        $this->addSql('CREATE INDEX idx_messenger_available_at ON messenger_messages (available_at)');
        $this->addSql('CREATE INDEX idx_messenger_delivered_at ON messenger_messages (delivered_at)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS transactions');
        $this->addSql('DROP TABLE IF EXISTS messenger_messages');
    }
}