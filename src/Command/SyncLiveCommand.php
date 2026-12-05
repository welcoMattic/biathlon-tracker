<?php

namespace App\Command;

use App\Entity\Race;
use App\Message\FetchRaceResultsMessage;
use App\Repository\RaceRepository;
use App\Service\Importer\RaceResultImporter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Scheduler\Attribute\AsCronTask;

#[AsCommand(
    name: 'app:ibu:sync-live',
    description: 'Récupère les résultats des courses en cours (fenêtre live) et met à jour leur statut. Tâche planifiée toutes les minutes via le Scheduler.',
)]
#[AsCronTask('* * * * *', method: '__invoke')]
final class SyncLiveCommand
{
    public function __construct(
        private readonly RaceRepository $races,
        private readonly RaceResultImporter $resultImporter,
        private readonly EntityManagerInterface $em,
        private readonly MessageBusInterface $bus,
    ) {
    }

    public function __invoke(
        OutputInterface $output,
        #[Option(description: 'Synchronise directement sans passer par la queue Messenger', shortcut: 'd')] bool $direct = false,
    ): int {
        $io = new SymfonyStyle(new ArrayInput([]), $output);
        $now = new \DateTimeImmutable();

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
