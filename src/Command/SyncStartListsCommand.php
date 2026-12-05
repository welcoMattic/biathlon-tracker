<?php

namespace App\Command;

use App\Entity\Race;
use App\Service\Importer\StartListImporter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:ibu:sync-startlists',
    description: 'Importe les listes des engag\u00e9s (start lists) des courses \u00e0 venir (fen\u00eatre de 10 jours).',
)]
final class SyncStartListsCommand
{
    public function __construct(
        private readonly StartListImporter $startListImporter,
    ) {
    }

    public function __invoke(
        OutputInterface $output,
        #[Option(description: 'Nombre de jours \u00e0 venir concern\u00e9s par la fen\u00eatre')] int $withinDays = 10,
    ): int {
        $io = new SymfonyStyle(new ArrayInput([]), $output);
        $io->title('Synchronisation des listes des engag\u00e9s');

        $races = $this->startListImporter->upcomingRaces($withinDays);
        $io->info(sprintf('%d course(s) \u00e0 venir dans la fen\u00eatre.', count($races)));

        $imported = 0;
        foreach ($races as $race) {
            $this->startListImporter->syncRace($race);
            ++$imported;
        }

        $io->success(sprintf('%d liste(s) d\u2019engag\u00e9s synchronis\u00e9e(s) (statut des courses : %s).', $imported, Race::STATUS_SCHEDULED));

        return Command::SUCCESS;
    }
}
