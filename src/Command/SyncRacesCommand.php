<?php

namespace App\Command;

use App\Service\Ibu\SeasonResolver;
use App\Service\Importer\RaceImporter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:ibu:sync-races',
    description: 'Importe le calendrier des événements et des courses d\'une saison (Coupe du monde par défaut).',
)]
final class SyncRacesCommand
{
    public function __construct(
        private readonly RaceImporter $raceImporter,
        private readonly SeasonResolver $seasonResolver,
    ) {
    }

    public function __invoke(
        OutputInterface $output,
        #[Option(description: 'Saison IBU au format "2526"', shortcut: 's')] ?string $season = null,
        #[Option(description: 'Niveau IBU (1 = Coupe du monde BMW IBU)', shortcut: 'l')] int $level = 1,
    ): int {
        $io = new SymfonyStyle(new ArrayInput([]), $output);
        $season ??= $this->seasonResolver->current();
        $io->title(sprintf('Synchronisation du calendrier - saison %s (niveau %d)', $season, $level));

        $result = $this->raceImporter->syncSeason($season, $level);
        $io->success(sprintf('%d événements et %d courses importés.', $result['events'], $result['races']));

        return Command::SUCCESS;
    }
}
