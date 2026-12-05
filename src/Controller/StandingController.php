<?php

namespace App\Controller;

use App\Repository\CupRepository;
use App\Repository\CupStandingRepository;
use App\Service\Ibu\SeasonResolver;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class StandingController extends AbstractController
{
    #[Route('/standings', name: 'app_standings')]
    public function index(
        CupRepository $cups,
        CupStandingRepository $standings,
        SeasonResolver $seasonResolver,
        Request $request,
        #[MapQueryParameter(filter: \FILTER_VALIDATE_REGEXP, options: ['regexp' => '/^\d{4}$/'])] ?string $season = null,
    ): Response {
        $season ??= $seasonResolver->current();
        $cupId = $request->query->get('cup', '');

        $allCups = $cups->findBySeason($season, 1);

        $cup = null;
        if ('' !== $cupId) {
            $cup = $cups->findOneByCupId($cupId);
            if (null === $cup) {
                throw new NotFoundHttpException(sprintf('Coupe "%s" introuvable.', $cupId));
            }
        } else {
            $total = $cups->findTotalScoreCups($season);
            $cup = $total[0] ?? ($allCups[0] ?? null);
        }

        return $this->render('standing/index.html.twig', [
            'season' => $season,
            'cups' => $allCups,
            'cup' => $cup,
            'standings' => null !== $cup ? $standings->findByCupOrdered($cup, 100) : [],
        ]);
    }
}
