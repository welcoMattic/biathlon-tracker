<?php

namespace App\MessageHandler;

use App\Message\FetchRaceResultsMessage;
use App\Service\Importer\RaceResultImporter;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class FetchRaceResultsHandler
{
    public function __construct(private readonly RaceResultImporter $importer)
    {
    }

    public function __invoke(FetchRaceResultsMessage $message): void
    {
        $this->importer->syncByRaceId($message->raceId);
    }
}
