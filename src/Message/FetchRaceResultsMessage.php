<?php

namespace App\Message;

/**
 * Demande la récupération (asynchrone, via la queue PostgreSQL) des
 * résultats live d'une course.
 */
final class FetchRaceResultsMessage
{
    public function __construct(public readonly string $raceId)
    {
    }
}
