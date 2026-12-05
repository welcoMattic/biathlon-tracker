<?php

namespace App\Command;

use App\Service\Ibu\SeasonResolver;
use App\Service\Importer\AthleteImporter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:ibu:sync-athletes',
    description: 'Importe les athlètes (hommes/femmes) de la Coupe du monde IBU pour une saison.',
)]
final class SyncAthletesCommand
{
    public function __construct(
        private readonly AthleteImporter $athleteImporter,
        private readonly SeasonResolver $seasonResolver,
    ) {
    }

    public function __invoke(
        OutputInterface $output,
        #[Option(description: 'Saison IBU au format "2526"', shortcut: 's')] ?string $season = null,
    ): int {
        $io = new SymfonyStyle(new \Symfony\Component\Console\Input\ArrayInput([]), $output);
        $season ??= $this->seasonResolver->current();
        $io->title(sprintf('Synchronisation des athlètes - saison %s', $season));

        $result = $this->athleteImporter->syncFromWorldCup($season);
        $io->success(sprintf('%d athlètes importés depuis %d classements.', $result['athletes'], $result['cups']));

        return Command::SUCCESS;
    }
}
