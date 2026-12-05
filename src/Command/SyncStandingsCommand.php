<?php

namespace App\Command;

use App\Service\Ibu\SeasonResolver;
use App\Service\Importer\CupStandingImporter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:ibu:sync-standings',
    description: 'Importe les classements des coupes (Coupe du monde : total, sprint, poursuite, ...) d\'une saison.',
)]
final class SyncStandingsCommand
{
    public function __construct(
        private readonly CupStandingImporter $standingImporter,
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
        $io->title(sprintf('Synchronisation des classements - saison %s (niveau %d)', $season, $level));

        $result = $this->standingImporter->syncSeason($season, $level);
        $io->success(sprintf('%d coupes et %d lignes de classement importées.', $result['cups'], $result['standings']));

        return Command::SUCCESS;
    }
}
