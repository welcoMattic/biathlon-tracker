<?php

namespace App\Twig\Components;

use App\Entity\Race;
use App\Repository\RaceRepository;
use App\Repository\RaceResultRepository;
use App\Service\Importer\RaceResultImporter;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\Attribute\PreReRender;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent('race_live_board', template: 'components/RaceLiveBoard.html.twig')]
final class RaceLiveBoard
{
    use DefaultActionTrait;

    private const STALE_SECONDS = 45;

    #[LiveProp]
    public string $raceId;

    public function __construct(
        private readonly RaceRepository $races,
        private readonly RaceResultRepository $results,
        private readonly RaceResultImporter $resultImporter,
    ) {
    }

    public function mount(string $raceId): void
    {
        $this->raceId = $raceId;
    }

    #[PreReRender]
    public function refreshLiveData(): void
    {
        $race = $this->getRace();
        if (null === $race) {
            return;
        }

        $now = new \DateTimeImmutable();
        $this->resultImporter->refreshStatus($race, $now);

        $lastFetch = $race->getResultsLastFetchedAt();
        $stale = null === $lastFetch || $lastFetch < $now->modify(sprintf('-%d seconds', self::STALE_SECONDS));
        $inWindow = $race->getStartTime() <= $now->modify('+30 minutes') && $now <= $race->getStartTime()->modify('+4 hours');

        if ($stale && $inWindow) {
            $this->resultImporter->syncRace($race);
        }
    }

    public function getRace(): ?Race
    {
        return $this->races->findOneByRaceId($this->raceId);
    }

    /**
     * @return list<\App\Entity\RaceResult>
     */
    public function getResults(): array
    {
        $race = $this->getRace();

        return null !== $race ? $this->results->findByRaceOrdered($race) : [];
    }
}
