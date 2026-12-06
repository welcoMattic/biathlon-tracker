<?php

namespace App\Service\Importer;

use App\Entity\Race;
use App\Repository\AthleteRepository;
use App\Repository\RaceRepository;
use App\Repository\RaceResultRepository;
use App\Service\Ibu\IbuClient;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Importe les résultats (officiels ou live) d'une course et met à jour
 * son statut : live pendant la fenêtre de course, finished ensuite.
 */
final class RaceResultImporter
{
    private const MAX_RACE_DURATION_HOURS = 4;

    public function __construct(
        private readonly IbuClient $ibu,
        private readonly RaceRepository $races,
        private readonly RaceResultRepository $results,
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
            $this->ibuLogger->warning('IBU: course inconnue en base {raceId}', ['raceId' => $raceId]);

            return null;
        }

        return $this->syncRace($race);
    }

    public function syncRace(Race $race): ?Race
    {
        $data = $this->ibu->results($race->getRaceId());
        $rows = $this->athleteImporter->extractRows($data);

        $now = new \DateTimeImmutable();
        $race->setResultsLastFetchedAt($now);

        if ([] === $rows) {
            $this->refreshStatus($race, $now, hasResults: false);
            $this->em->flush();

            return $race;
        }

        foreach ($rows as $row) {
            if (!empty($row['IsTeam'])) {
                continue;
            }
            $athlete = $this->athleteImporter->upsertAthlete($row, $race->getGender());
            if (null === $athlete) {
                continue;
            }
            $this->em->flush();

            $result = $this->results->findOneByRaceAndAthlete($race, (int) $athlete->getId()) ?? new \App\Entity\RaceResult();
            $result->setRace($race);
            $result->setAthlete($athlete);
            $result->setRank($this->intOrNull($row['Rank'] ?? null));
            $result->setBib($this->intOrNull($row['Bib'] ?? $row['BibNumber'] ?? null));
            $result->setResultTime($this->strOrNull($row, ['Result', 'TotalTime', 'Time', 'RaceTime']));
            $result->setBehind($this->strOrNull($row, ['Behind', 'Diff', 'Gap']));
            $result->setShooting($this->strOrNull($row, ['Shootings', 'Shooting', 'Shots']));
            $result->setShootingMisses($this->intOrNull($row['ShootingTotal'] ?? null));
            $result->setRunTime($this->strOrNull($row, ['RunTime']));
            $result->setLeg($this->intOrNull($row['Leg'] ?? null));
            $result->setLegRank($this->intOrNull($row['LegRank'] ?? null));
            $result->setStatus($this->strOrNull($row, ['Status', 'ResultStatus']));
            $result->touch();
            $this->em->persist($result);
        }

        $this->refreshStatus($race, $now, hasResults: true);
        $this->em->flush();

        $this->ibuLogger->info('IBU: résultats course {raceId} importés ({count} lignes, statut {status})', [
            'raceId' => $race->getRaceId(),
            'count' => count($rows),
            'status' => $race->getStatus(),
        ]);

        return $race;
    }

    public function refreshStatus(Race $race, ?\DateTimeImmutable $now = null, ?bool $hasResults = null): void
    {
        $now ??= new \DateTimeImmutable();
        $hasResults ??= count($race->getResults()) > 0;
        $end = $race->getStartTime()->modify(sprintf('+%d hours', self::MAX_RACE_DURATION_HOURS));

        if ($now > $end) {
            $race->setStatus(Race::STATUS_FINISHED);
        } elseif ($now >= $race->getStartTime() && $hasResults) {
            $race->setStatus(Race::STATUS_LIVE);
        } elseif ($now >= $race->getStartTime()->modify('-30 minutes') && $now < $end) {
            $race->setStatus(Race::STATUS_LIVE);
        } else {
            $race->setStatus(Race::STATUS_SCHEDULED);
        }
    }

    private function intOrNull(mixed $value): ?int
    {
        if (null === $value || '' === trim((string) $value) || !is_numeric(trim((string) $value))) {
            return null;
        }

        return (int) $value;
    }

    /**
     * @param array<string, mixed> $row
     * @param list<string>        $keys
     */
    private function strOrNull(array $row, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (isset($row[$key]) && '' !== trim((string) $row[$key]) && !in_array(strtoupper((string) $row[$key]), ['DNS', 'DNF', 'DSQ'], true)) {
                return trim((string) $row[$key]);
            }
        }

        return null;
    }
}
