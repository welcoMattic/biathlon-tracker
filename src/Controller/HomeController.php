<?php

namespace App\Controller;

use App\Repository\AthleteRepository;
use App\Repository\BiathlonEventRepository;
use App\Repository\CupRepository;
use App\Repository\CupStandingRepository;
use App\Repository\RaceRepository;
use App\Service\Ibu\SeasonResolver;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        RaceRepository $races,
        BiathlonEventRepository $events,
        CupRepository $cups,
        CupStandingRepository $standings,
        AthleteRepository $athletes,
        SeasonResolver $seasonResolver,
    ): Response {
        $season = $seasonResolver->current();
        $now = new \DateTimeImmutable();

        // Le healthcheck Clever Cloud tape "/" par défaut : ne jamais renvoyer 500 si la base est
        // temporairement injoignable (add-on non lié, démarrage), afficher un état vide à la place.
        try {
            $totalCups = $cups->findTotalScoreCups($season);
            $topStandings = [];
            foreach ($totalCups as $cup) {
                $topStandings[$cup->getGender()] = array_slice($standings->findByCupOrdered($cup, 5), 0, 5);
            }

            $data = [
                'liveRaces' => array_values(array_filter($races->findByStatus('live'), static fn ($r) => $r->getStartTime() <= $now->modify('+30 minutes'))),
                'upcomingRaces' => $races->findUpcoming(8),
                'currentEvent' => $events->findCurrentOrNext($now),
                'topStandings' => $topStandings,
                'athleteCount' => $athletes->countActive(),
            ];
        } catch (\Throwable) {
            $data = [
                'liveRaces' => [],
                'upcomingRaces' => [],
                'currentEvent' => null,
                'topStandings' => [],
                'athleteCount' => 0,
            ];
        }

        return $this->render('home/index.html.twig', ['season' => $season] + $data);
    }
}
