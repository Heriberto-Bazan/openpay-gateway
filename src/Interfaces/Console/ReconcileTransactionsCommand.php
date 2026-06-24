<?php

declare(strict_types=1);

namespace App\Interfaces\Console;

use App\Application\ReconcileTransactions\ReconcileTransactionMessage;
use App\Domain\Transaction\Repository\TransactionRepositoryInterface;
use App\Domain\Transaction\Service\ReconciliationService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(
    name:        'app:reconcile-transactions',
    description: 'Detecta transacciones atascadas y las encola para reconciliación con Openpay.',
)]
final class ReconcileTransactionsCommand extends Command
{
    public function __construct(
        private readonly TransactionRepositoryInterface $repository,
        private readonly ReconciliationService          $reconciliationService,
        private readonly MessageBusInterface            $messageBus,
        private readonly LoggerInterface                $logger,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            'dry-run',
            null,
            InputOption::VALUE_NONE,
            'Ejecutar sin encolar mensajes (solo mostrar qué se reconciliaría)',
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io     = new SymfonyStyle($input, $output);
        $dryRun = $input->getOption('dry-run');

        $io->title('Reconciliación de transacciones');

        $this->logger->info('Starting reconciliation job', [
            'threshold_minutes' => $this->reconciliationService->thresholdMinutes(),
            'batch_size'        => $this->reconciliationService->batchSize(),
            'dry_run'           => $dryRun,
        ]);

        try {
            // Buscar transacciones atascadas con SELECT FOR UPDATE SKIP LOCKED
            $stuckTransactions = $this->repository->findStuckTransactions(
                thresholdMinutes: $this->reconciliationService->thresholdMinutes(),
                limit:            $this->reconciliationService->batchSize(),
            );

            $total = count($stuckTransactions);

            if ($total === 0) {
                $io->success('No hay transacciones atascadas.');
                $this->logger->info('No stuck transactions found');
                return Command::SUCCESS;
            }

            $io->info(sprintf('Se encontraron %d transacciones atascadas.', $total));
            $this->logger->info('Stuck transactions found', ['total' => $total]);

            $dispatched = 0;

            foreach ($stuckTransactions as $transaction) {
                $minutesStuck = (int) (
                    ((new \DateTimeImmutable())->getTimestamp()
                    - $transaction->updatedAt()->getTimestamp()) / 60
                );

                $io->writeln(sprintf(
                    '  → [%s] order_id=%s status=%s stuck=%dm attempts=%d',
                    $transaction->id(),
                    $transaction->orderId()->value(),
                    $transaction->status()->value,
                    $minutesStuck,
                    $transaction->reconciliationAttempts(),
                ));

                $this->logger->info('Enqueueing transaction for reconciliation', [
                    'transaction_id' => $transaction->id(),
                    'order_id'       => $transaction->orderId()->value(),
                    'status'         => $transaction->status()->value,
                    'minutes_stuck'  => $minutesStuck,
                    'attempts'       => $transaction->reconciliationAttempts(),
                ]);

                if (!$dryRun) {
                    $this->messageBus->dispatch(
                        new ReconcileTransactionMessage($transaction->id())
                    );
                    $dispatched++;
                }
            }

            if ($dryRun) {
                $io->warning(sprintf('DRY RUN: %d transacciones no fueron encoladas.', $total));
            } else {
                $io->success(sprintf('%d transacciones encoladas para reconciliación.', $dispatched));
            }

            $this->logger->info('Reconciliation job completed', [
                'total'      => $total,
                'dispatched' => $dispatched,
                'dry_run'    => $dryRun,
            ]);

            return Command::SUCCESS;

        } catch (\Throwable $e) {
            $io->error(sprintf('Error en el job de reconciliación: %s', $e->getMessage()));

            $this->logger->error('Reconciliation job failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return Command::FAILURE;
        }
    }
}