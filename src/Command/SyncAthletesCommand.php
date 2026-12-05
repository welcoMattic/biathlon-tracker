<?php

namespace App\Command;

use App\Service\Ibu\SeasonResolver;
use App\Service\Importer\AthleteImporter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:ibu:sync-athletes',
    description: 'Importe les athlètes (hommes/femmes) de la Coupe du monde IBU pour une saison.',
)]
final class SyncAthletesCommand extends Command
{
    public function __construct(
        private readonly AthleteImporter $athleteImporter,
        private readonly SeasonResolver $seasonResolver,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('season', 's', InputOption::VALUE_OPTIONAL, 'Saison IBU au format "2526"', null);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $season = $input->getOption('season') ?? $this->seasonResolver->current();
        $io->title(sprintf('Synchronisation des athlètes - saison %s', $season));

        $result = $this->athleteImporter->syncFromWorldCup($season);
        $io->success(sprintf('%d athlètes importés depuis %d classements.', $result['athletes'], $result['cups']));

        return Command::SUCCESS;
    }
}
