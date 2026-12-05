<?php

namespace App\Service\Importer;

use App\Entity\Cup;
use App\Repository\AthleteRepository;
use App\Repository\CupRepository;
use App\Repository\CupStandingRepository;
use App\Service\Ibu\IbuClient;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Importe les classements des différentes coupes (Coupe du monde notamment) :
 * total, sprint, poursuite, etc. pour les hommes et les femmes.
 */
final class CupStandingImporter
{
    public function __construct(
        private readonly IbuClient $ibu,
        private readonly CupRepository $cups,
        private readonly CupStandingRepository $standings,
        private readonly AthleteRepository $athletes,
        private readonly AthleteImporter $athleteImporter,
        private readonly EntityManagerInterface $em,
        #[Target('monolog.logger.ibu')]
        private readonly LoggerInterface $ibuLogger,
    ) {
    }

    /**
     * @return array{cups: int, standings: int}
     */
    public function syncSeason(string $season, int $level = 1): array
    {
        $cupCount = 0;
        $standingCount = 0;

        foreach ($this->ibu->cups($season) as $cupData) {
            $cupId = (string) ($cupData['CupId'] ?? '');
            if ('' === $cupId || (int) ($cupData['Level'] ?? 0) !== $level) {
                continue;
            }

            $name = (string) ($cupData['Description'] ?? $cupData['Name'] ?? $cupId);
            $cup = $this->cups->findOneByCupId($cupId) ?? new Cup();
            $cup->setCupId($cupId);
            $cup->setSeason($season);
            $cup->setName($name);
            $cup->setLevel($level);
            $cup->setGender($this->athleteImporter->genderFromName($name));
            $this->em->persist($cup);
            ++$cupCount;

            $data = $this->ibu->cupResults($cupId);
            foreach ($this->athleteImporter->extractRows($data) as $row) {
                $athlete = $this->athleteImporter->upsertAthlete($row, $cup->getGender());
                if (null === $athlete) {
                    continue;
                }
                $this->em->flush();

                $standing = $this->standings->findOneByCupAndAthlete($cup, (int) $athlete->getId()) ?? new \App\Entity\CupStanding();
                $standing->setCup($cup);
                $standing->setAthlete($athlete);
                $standing->setRank((int) ($row['Rank'] ?? 0));
                $standing->setScore((int) ($row['Score'] ?? $row['Points'] ?? 0));
                $standing->touch();
                $this->em->persist($standing);
                ++$standingCount;
            }

            $this->em->flush();
        }

        $this->ibuLogger->info('IBU: classements saison {season} importés ({cups} coupes, {standings} lignes)', [
            'season' => $season,
            'cups' => $cupCount,
            'standings' => $standingCount,
        ]);

        return ['cups' => $cupCount, 'standings' => $standingCount];
    }
}
