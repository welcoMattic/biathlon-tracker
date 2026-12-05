<?php

namespace App\Service\Importer;

use App\Entity\Athlete;
use App\Repository\AthleteRepository;
use App\Service\Ibu\IbuClient;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Importe les athlètes depuis les classements Coupe du monde (total score),
 * qui couvrent l'élite masculine et féminine de la saison.
 */
final class AthleteImporter
{
    public function __construct(
        private readonly IbuClient $ibu,
        private readonly AthleteRepository $athletes,
        private readonly EntityManagerInterface $em,
        #[Target('monolog.logger.ibu')]
        private readonly LoggerInterface $ibuLogger,
    ) {
    }

    /**
     * @return array{athletes: int, cups: int}
     */
    public function syncFromWorldCup(string $season): array
    {
        $cups = array_filter(
            $this->ibu->cups($season),
            static fn (array $cup): bool => 1 === (int) ($cup['Level'] ?? 0)
                && str_contains(strtoupper((string) ($cup['Description'] ?? '')), 'TOTAL SCORE')
        );

        $count = 0;
        foreach ($cups as $cup) {
            $gender = $this->genderFromName((string) ($cup['Description'] ?? ''));
            $data = $this->ibu->cupResults((string) $cup['CupId']);
            foreach ($this->extractRows($data) as $row) {
                $athlete = $this->upsertAthlete($row, $gender);
                if (null !== $athlete) {
                    ++$count;
                }
            }
            $this->em->flush();
        }

        $this->ibuLogger->info('IBU: {count} athlètes importés depuis {cups} classements (saison {season})', [
            'count' => $count,
            'cups' => count($cups),
            'season' => $season,
        ]);

        return ['athletes' => $count, 'cups' => count($cups)];
    }

    /**
     * @param array<string, mixed> $row
     */
    public function upsertAthlete(array $row, string $defaultGender = 'X'): ?Athlete
    {
        $ibuId = trim((string) ($row['IBUId'] ?? ''));
        if ('' === $ibuId) {
            return null;
        }

        [$familyName, $givenName] = $this->splitName((string) ($row['Name'] ?? ''));
        if ('' === $familyName && '' !== (string) ($row['Name'] ?? '')) {
            $familyName = (string) $row['Name'];
        }

        $athlete = $this->athletes->findOrCreate($ibuId);
        $athlete->setIbuId($ibuId);
        $athlete->setFamilyName($familyName);
        $athlete->setGivenName($givenName);
        $athlete->setNation((string) ($row['Nat'] ?? $row['Nation'] ?? 'UNK'));
        $rowGender = $this->genderFromName((string) ($row['Gender'] ?? ''));
        $athlete->setGender('X' !== $rowGender ? $rowGender : $defaultGender);
        $athlete->setActive(true);

        $this->em->persist($athlete);

        return $athlete;
    }

    /**
     * @param array<int|string, mixed> $data
     *
     * @return list<array<string, mixed>>
     */
    public function extractRows(array $data): array
    {
        $rows = $data['Rows'] ?? $data['Results'] ?? $data['Athletes'] ?? null;
        if (is_array($rows) && array_is_list($rows)) {
            return array_values(array_filter($rows, 'is_array'));
        }

        return [];
    }

    /**
     * "BOE Johannes Thingnes" => ["BOE", "Johannes Thingnes"]
     *
     * @return array{0: string, 1: string}
     */
    public function splitName(string $name): array
    {
        $name = trim(preg_replace('/\s+/', ' ', $name) ?? '');
        if ('' === $name) {
            return ['', ''];
        }
        $pos = strpos($name, ' ');
        if (false === $pos) {
            return [$name, ''];
        }

        return [substr($name, 0, $pos), substr($name, $pos + 1)];
    }

    public function genderFromName(string $name): string
    {
        $upper = strtoupper($name);
        if (str_contains($upper, 'WOMEN') || str_contains($upper, "FEMMES")) {
            return 'F';
        }
        if (str_contains($upper, 'MEN') || str_contains($upper, 'HOMMES')) {
            return 'M';
        }

        return 'X';
    }
}
