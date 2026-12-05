<?php

namespace App\Controller;

use App\Entity\Race;
use App\Repository\CupRepository;
use App\Repository\CupStandingRepository;
use App\Repository\RaceRepository;
use App\Repository\RaceResultRepository;
use App\Service\Ibu\SeasonResolver;
use Symfony\Component\HttpKernel\Attribute\Serialize;
use Symfony\Component\Routing\Attribute\Route;

final class ApiController
{
    #[Route('/api/live', name: 'app_api_live', format: 'json')]
    #[Serialize(context: ['groups' => ['api']])]
    public function live(
        RaceRepository $races,
        RaceResultRepository $results,
        CupRepository $cups,
        CupStandingRepository $standings,
        SeasonResolver $seasonResolver,
    ): array {
        $now = new \DateTimeImmutable();
        $season = $seasonResolver->current();

        $live = array_values(array_filter(
            $races->findByStatus(Race::STATUS_LIVE),
            static fn (Race $race): bool => $race->getStartTime() <= $now->modify('+30 minutes')
        ));

        $payload = [];
        foreach ($live as $race) {
            $payload[] = [
                'raceId' => $race->getRaceId(),
                'name' => $race->getName(),
                'event' => $race->getEvent()?->getName(),
                'startTime' => $race->getStartTime()->format(\DateTimeInterface::ATOM),
                'status' => $race->getStatus(),
                'lastFetchedAt' => $race->getResultsLastFetchedAt()?->format(\DateTimeInterface::ATOM),
                'results' => array_map(static fn ($r): array => [
                    'rank' => $r->getRank(),
                    'bib' => $r->getBib(),
                    'athlete' => $r->getAthlete()->getFullName(),
                    'nation' => $r->getAthlete()->getNation(),
                    'time' => $r->getResultTime() ?? $r->getStatus(),
                    'behind' => $r->getBehind(),
                    'shooting' => $r->getShooting(),
                ], $results->findByRaceOrdered($race)),
            ];
        }

        $top = [];
        foreach ($cups->findTotalScoreCups($season) as $cup) {
            $top[$cup->getGender()] = array_map(
                static fn ($s): array => ['rank' => $s->getRank(), 'athlete' => $s->getAthlete()->getFullName(), 'nation' => $s->getAthlete()->getNation(), 'score' => $s->getScore()],
                array_slice($standings->findByCupOrdered($cup, 5), 0, 5)
            );
        }

        return [
            'season' => $season,
            'generatedAt' => $now->format(\DateTimeInterface::ATOM),
            'live' => $payload,
            'topStandings' => $top,
        ];
    }
}
