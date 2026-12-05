<?php

namespace App\Controller;

use App\Repository\AthleteRepository;
use App\Repository\CupStandingRepository;
use App\Repository\RaceResultRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class AthleteController extends AbstractController
{
    #[Route('/athletes', name: 'app_athletes')]
    public function list(Request $request, AthleteRepository $athletes): Response
    {
        $gender = $request->query->get('gender', '');
        if (!in_array($gender, ['M', 'F', ''], true)) {
            $gender = '';
        }

        return $this->render('athlete/list.html.twig', [
            'athletes' => $athletes->search('' === $gender ? null : $gender, $request->query->get('q', '')),
            'gender' => $gender,
            'q' => $request->query->get('q', ''),
        ]);
    }

    #[Route('/athlete/{ibuId}', name: 'app_athlete_show', requirements: ['ibuId' => '[A-Z0-9]+'])]
    public function show(
        string $ibuId,
        AthleteRepository $athletes,
        RaceResultRepository $results,
        CupStandingRepository $standings,
    ): Response {
        $athlete = $athletes->findOneByIbuId($ibuId);
        if (null === $athlete) {
            throw new NotFoundHttpException(sprintf('Athlète "%s" introuvable.', $ibuId));
        }

        return $this->render('athlete/show.html.twig', [
            'athlete' => $athlete,
            'recentResults' => $results->findRecentByAthlete((int) $athlete->getId(), 15),
            'cupStandings' => $standings->findByAthlete((int) $athlete->getId()),
        ]);
    }
}
