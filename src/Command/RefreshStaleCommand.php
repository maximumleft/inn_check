<?php

declare(strict_types=1);

namespace App\Command;

use App\Message\LookupInnMessage;
use App\Repository\OrganizationRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(name: 'app:inn:refresh-stale', description: 'Поставить в очередь обновление устаревших организаций')]
class RefreshStaleCommand extends Command
{
    public function __construct(
        private readonly OrganizationRepository $repository,
        private readonly MessageBusInterface $bus,
        private readonly string $defaultStaleAfter,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('older-than', null, InputOption::VALUE_REQUIRED, 'DateInterval relative spec', $this->defaultStaleAfter)
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Максимум сообщений за прогон', '100');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $threshold = new \DateTimeImmutable('-'.ltrim((string) $input->getOption('older-than'), '-'));
        $limit = max(1, (int) $input->getOption('limit'));

        $count = 0;
        foreach ($this->repository->streamStale($threshold) as $organization) {
            $this->bus->dispatch(new LookupInnMessage($organization->getInn()));
            ++$count;

            if ($count >= $limit) {
                break;
            }
        }

        $io->success(sprintf('Поставлено в очередь: %d', $count));

        return Command::SUCCESS;
    }
}
