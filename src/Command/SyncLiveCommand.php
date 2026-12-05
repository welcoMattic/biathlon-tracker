<?php

namespace App\Command;

use App\Entity\Race;
use App\Message\FetchRaceResultsMessage;
use App\Repository\RaceRepository;
use App\Service\Importer\RaceResultImporter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(
    name: 'app:ibu:sync-live',
    description: 'Récupère les résultats des courses en cours (fenêtre live) et met à jour leur statut. À exécuter régulièrement (cron).',
)]
final class SyncLiveCommand extends Command
{
    public function __construct(
        private readonly RaceRepository $races,
        private readonly RaceResultImporter $resultImporter,
        private readonly EntityManagerInterface $em,
        private readonly MessageBusInterface $bus,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('direct', 'd', InputOption::VALUE_NONE, 'Synchronise directement sans passer par la queue Messenger');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $now = new \DateTimeImmutable();
        $direct = (bool) $input->getOption('direct');

        $window = $this->races->findLiveWindow($now);
        if ([] === $window) {
            $io->info('Aucune course dans la fenêtre live.');

            return Command::SUCCESS;
        }

        $io->title(sprintf('%d course(s) dans la fenêtre live', count($window)));

        foreach ($window as $race) {
            $this->resultImporter->refreshStatus($race, $now);
            $this->em->flush();

            if ($direct) {
                $this->resultImporter->syncRace($race);
                $io->writeln(sprintf('  [sync] %s - %s (%s)', $race->getRaceId(), $race->getName(), $race->getStatus()));
            } else {
                $this->bus->dispatch(new FetchRaceResultsMessage($race->getRaceId()));
                $io->writeln(sprintf('  [queue] %s - %s', $race->getRaceId(), $race->getName()));
            }
        }

        $io->success('Fenêtre live traitée.');

        return Command::SUCCESS;
    }
}
