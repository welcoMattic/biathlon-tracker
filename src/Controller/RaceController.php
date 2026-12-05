<?php

namespace App\Controller;

use App\Entity\Race;
use App\Repository\RaceEntrantRepository;
use App\Repository\RaceRepository;
use App\Repository\RaceResultRepository;
use App\Service\Ibu\SeasonResolver;
use App\Service\Importer\StartListImporter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class RaceController extends AbstractController
{
    #[Route('/races', name: 'app_races')]
    public function list(
        RaceRepository $races,
        SeasonResolver $seasonResolver,
        Request $request,
        #[MapQueryParameter(filter: \FILTER_VALIDATE_REGEXP, options: ['regexp' => '/^\d{4}$/'])] ?string $season = null,
    ): Response {
        $season ??= $seasonResolver->current();
        $status = $request->query->get('status', '');
        if (!in_array($status, ['scheduled', 'live', 'finished', ''], true)) {
            $status = '';
        }

        return $this->render('race/list.html.twig', [
            'races' => $races->findBySeason($season, '' === $status ? null : $status),
            'season' => $season,
            'status' => $status,
        ]);
    }

    #[Route('/race/{raceId}', name: 'app_race_show', requirements: ['raceId' => '[A-Za-z0-9_]+'])]
    public function show(
        string $raceId,
        RaceRepository $races,
        RaceResultRepository $results,
        RaceEntrantRepository $entrants,
        StartListImporter $startLists,
    ): Response {
        $race = $races->findOneByRaceId($raceId);
        if (null === $race) {
            throw new NotFoundHttpException(sprintf('Course "%s" introuvable.', $raceId));
        }

        if (Race::STATUS_SCHEDULED === $race->getStatus()) {
            $fetchedAt = $race->getStartListLastFetchedAt();
            if (null === $fetchedAt || $fetchedAt < new \DateTimeImmutable('-30 minutes')) {
                try {
                    $startLists->syncRace($race);
                } catch (\Throwable) {
                    // la start list n'est peut-\u00eatre pas publi\u00e9e : on affiche ce qu'on a
                }
            }
        }

        return $this->render('race/show.html.twig', [
            'race' => $race,
            'results' => $results->findByRaceOrdered($race),
            'entrants' => $entrants->findByRaceOrdered($race),
        ]);
    }
}
