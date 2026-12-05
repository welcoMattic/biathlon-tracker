<?php

namespace App\Service\Importer;

use App\Entity\Race;
use App\Entity\RaceEntrant;
use App\Repository\AthleteRepository;
use App\Repository\RaceEntrantRepository;
use App\Repository\RaceRepository;
use App\Service\Ibu\IbuClient;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Importe la liste des engag\u00e9s (start list) des courses \u00e0 venir.
 * L'API IBU ne la publie g\u00e9n\u00e9ralement que 24-48 h avant le d\u00e9part :
 * on resynchronise donc r\u00e9guli\u00e8rement les courses programm\u00e9es.
 */
final class StartListImporter
{
    public function __construct(
        private readonly IbuClient $ibu,
        private readonly RaceRepository $races,
        private readonly RaceEntrantRepository $entrants,
        private readonly AthleteRepository $athletes,
        private readonly AthleteImporter $athleteImporter,
        private readonly EntityManagerInterface $em,
        #[Target('monolog.logger.ibu')]
        private readonly LoggerInterface $ibuLogger,
    ) {
    }

    public function syncByRaceId(string $raceId): ?Race
    {
        $race = $this->races->findOneByRaceId($raceId);
        if (null === $race) {
            return null;
        }

        return $this->syncRace($race);
    }

    public function syncRace(Race $race): ?Race
    {
        $data = $this->ibu->startList($race->getRaceId());
        $rows = $data['Results'] ?? [];
        if (!is_array($rows)) {
            $rows = [];
        }
        $rows = array_values(array_filter($rows, 'is_array'));

        $race->setStartListLastFetchedAt(new \DateTimeImmutable());
        $this->entrants->deleteByRace($race);

        $count = 0;
        foreach ($rows as $row) {
            $bib = trim((string) ($row['Bib'] ?? $row['BibNumber'] ?? ''));
            if ('' === $bib) {
                continue;
            }

            $athlete = $this->athleteImporter->upsertAthlete($row, $race->getGender());

            $entrant = new RaceEntrant();
            $entrant->setRace($race);
            $entrant->setAthlete($athlete);
            $entrant->setBib($bib);
            $entrant->setLeg($this->intOrNull($row['Leg'] ?? null));
            $entrant->setStartOrder($this->intOrNull($row['StartOrder'] ?? null));
            $entrant->setStartTime($this->dateOrNull((string) ($row['StartTime'] ?? '')));
            $entrant->setName((string) ($row['Name'] ?? $row['ShortName'] ?? ''));
            $entrant->setNation((string) ($row['Nat'] ?? $row['Nation'] ?? 'UNK'));
            $this->em->persist($entrant);
            ++$count;
        }

        $this->em->flush();

        $this->ibuLogger->info('IBU: liste des engag\u00e9s {raceId} import\u00e9e ({count} engag\u00e9s)', [
            'raceId' => $race->getRaceId(),
            'count' => $count,
        ]);

        return $race;
    }

    /**
     * Courses \u00e0 venir dont la start list peut \u00eatre publi\u00e9e (fen\u00eatre de 10 jours).
     *
     * @return list<Race>
     */
    public function upcomingRaces(int $withinDays = 10): array
    {
        $now = new \DateTimeImmutable();

        return $this->races->createQueryBuilder('r')
            ->andWhere('r.status = :scheduled')
            ->andWhere('r.startTime >= :from')
            ->andWhere('r.startTime <= :to')
            ->setParameter('scheduled', Race::STATUS_SCHEDULED)
            ->setParameter('from', $now->modify('-1 day'))
            ->setParameter('to', $now->modify(sprintf('+%d days', $withinDays)))
            ->orderBy('r.startTime', 'ASC')
            ->getQuery()
            ->getResult();
    }

    private function intOrNull(mixed $value): ?int
    {
        if (null === $value || '' === trim((string) $value) || !is_numeric(trim((string) $value))) {
            return null;
        }

        return (int) $value;
    }

    private function dateOrNull(string $raw): ?\DateTimeImmutable
    {
        if ('' === trim($raw)) {
            return null;
        }

        try {
            $date = new \DateTimeImmutable($raw);

            return $date->format('Y') >= 2000 ? $date : null;
        } catch (\Exception) {
            return null;
        }
    }
}
