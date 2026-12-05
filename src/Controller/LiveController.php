<?php

namespace App\Controller;

use App\Entity\Race;
use App\Repository\RaceRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LiveController extends AbstractController
{
    #[Route('/live', name: 'app_live')]
    public function index(RaceRepository $races): Response
    {
        $now = new \DateTimeImmutable();
        $window = $races->findLiveWindow($now);

        $live = array_values(array_filter(
            $window,
            static fn (Race $race): bool => $race->getStartTime() <= $now->modify('+30 minutes')
        ));

        return $this->render('live/index.html.twig', [
            'races' => $live,
        ]);
    }
}
