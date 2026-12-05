<?php

namespace App\Command;

use App\Service\Ibu\SeasonResolver;
use App\Service\Importer\CupStandingImporter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:ibu:sync-standings',
    description: 'Importe les classements des coupes (Coupe du monde : total, sprint, poursuite, ...) d\'une saison.',
)]
final class SyncStandingsCommand extends Command
{
    public function __construct(
        private readonly CupStandingImporter $standingImporter,
        private readonly SeasonResolver $seasonResolver,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('season', 's', InputOption::VALUE_OPTIONAL, 'Saison IBU au format "2526"', null);
        $this->addOption('level', 'l', InputOption::VALUE_OPTIONAL, 'Niveau IBU (1 = Coupe du monde BMW IBU)', 1);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $season = $input->getOption('season') ?? $this->seasonResolver->current();
        $level = (int) $input->getOption('level');
        $io->title(sprintf('Synchronisation des classements - saison %s (niveau %d)', $season, $level));

        $result = $this->standingImporter->syncSeason($season, $level);
        $io->success(sprintf('%d coupes et %d lignes de classement importées.', $result['cups'], $result['standings']));

        return Command::SUCCESS;
    }
}
