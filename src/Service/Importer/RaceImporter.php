<?php

namespace App\Service\Importer;

use App\Entity\BiathlonEvent;
use App\Entity\Race;
use App\Repository\BiathlonEventRepository;
use App\Repository\RaceRepository;
use App\Service\Ibu\IbuClient;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Importe le calendrier des compétitions (événements + courses) d'une saison.
 */
final class RaceImporter
{
    public function __construct(
        private readonly IbuClient $ibu,
        private readonly BiathlonEventRepository $events,
        private readonly RaceRepository $races,
        private readonly AthleteImporter $athleteImporter,
        private readonly EntityManagerInterface $em,
        #[Target('monolog.logger.ibu')]
        private readonly LoggerInterface $ibuLogger,
    ) {
    }

    /**
     * @return array{events: int, races: int}
     */
    public function syncSeason(string $season, int $level = 1): array
    {
        $eventCount = 0;
        $raceCount = 0;

        foreach ($this->ibu->events($season, $level) as $eventData) {
            $eventId = (string) ($eventData['EventId'] ?? '');
            if ('' === $eventId) {
                continue;
            }

            $event = $this->events->findOneByEventId($eventId) ?? new BiathlonEvent();
            $event->setEventId($eventId);
            $event->setSeason($season);
            $event->setName((string) ($eventData['ShortDescription'] ?? $eventData['Description'] ?? $eventData['Name'] ?? $eventId));
            $event->setLocation($this->str($eventData, ['Location', 'City', 'Venue']));
            $event->setCountry($this->str($eventData, ['Country', 'Nation']));
            $event->setLevel((int) ($eventData['Level'] ?? $level));
            $event->setStartDate($this->date($eventData, ['StartDate', 'StartTime', 'StartDateTime']) ?? new \DateTimeImmutable());
            $event->setEndDate($this->date($eventData, ['EndDate', 'EndTime', 'EndDateTime']) ?? $event->getStartDate());
            $this->em->persist($event);
            ++$eventCount;

            foreach ($this->ibu->competitions($eventId) as $raceData) {
                $race = $this->syncRace($raceData, $event, $season);
                if (null !== $race) {
                    ++$raceCount;
                }
            }

            $this->em->flush();
        }

        $this->ibuLogger->info('IBU: saison {season} synchronisée ({events} événements, {races} courses)', [
            'season' => $season,
            'events' => $eventCount,
            'races' => $raceCount,
        ]);

        return ['events' => $eventCount, 'races' => $raceCount];
    }

    /**
     * @param array<string, mixed> $raceData
     */
    public function syncRace(array $raceData, BiathlonEvent $event, string $season): ?Race
    {
        $raceId = (string) ($raceData['RaceId'] ?? '');
        if ('' === $raceId) {
            return null;
        }

        $name = (string) ($raceData['ShortDescription'] ?? $raceData['Description'] ?? $raceData['Name'] ?? $raceId);
        $startTime = $this->date($raceData, ['StartTime', 'StartDateTime', 'StartDate']);
        if (null === $startTime) {
            $this->ibuLogger->warning('IBU: course {raceId} ignorée, date de départ inconnue', ['raceId' => $raceId]);

            return null;
        }

        $race = $this->races->findOneByRaceId($raceId) ?? new Race();
        $race->setRaceId($raceId);
        $race->setEvent($event);
        $race->setName($name);
        $race->setDiscipline($this->str($raceData, ['Discipline', 'DisciplineName']));
        $race->setGender($this->athleteImporter->genderFromName($name));
        $race->setStartTime($startTime);
        if (Race::STATUS_SCHEDULED === $race->getStatus() && $startTime < (new \DateTimeImmutable())->modify('-4 hours')) {
            $race->setStatus(Race::STATUS_FINISHED);
        }
        $this->em->persist($race);

        return $race;
    }

    /**
     * @param array<string, mixed>  $data
     * @param list<string>         $keys
     */
    private function str(array $data, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (isset($data[$key]) && '' !== trim((string) $data[$key])) {
                return trim((string) $data[$key]);
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string>        $keys
     */
    private function date(array $data, array $keys): ?\DateTimeImmutable
    {
        $raw = $this->str($data, $keys);
        if (null === $raw) {
            return null;
        }

        try {
            return new \DateTimeImmutable($raw);
        } catch (\Exception) {
            return null;
        }
    }
}
