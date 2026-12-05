<?php

namespace App\Command;

use App\Service\Ibu\SeasonResolver;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:ibu:sync-all',
    description: 'Lance toutes les synchronisations IBU : athlètes, calendrier, classements, puis fenêtre live en direct.',
)]
final class SyncAllCommand extends Command
{
    public function __construct(private readonly SeasonResolver $seasonResolver)
    {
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
        $io->title(sprintf('Synchronisation complète IBU - saison %s', $season));

        $seasonOption = ['--season' => $season];

        foreach (['app:ibu:sync-athletes', 'app:ibu:sync-races', 'app:ibu:sync-standings', 'app:ibu:sync-startlists'] as $commandName) {
            $command = $this->getApplication()->find($commandName);
            $code = $command->run(new ArrayInput($seasonOption), $output);
            if (Command::SUCCESS !== $code) {
                $io->error(sprintf('Échec de la commande %s', $commandName));

                return $code;
            }
        }

        $live = $this->getApplication()->find('app:ibu:sync-live');
        $code = $live->run(new ArrayInput(['--direct' => true]), $output);
        if (Command::SUCCESS !== $code) {
            $io->error('Échec de la commande app:ibu:sync-live');

            return $code;
        }

        $io->success('Synchronisation complète terminée.');

        return Command::SUCCESS;
    }
}
