<?php

namespace App\Service\Ibu;

/**
 * Résout la saison IBU courante au format "2526" (saison 2025/2026).
 *
 * Une saison de biathlon commence en novembre/décembre : à partir de juillet,
 * on considère que la saison suivante est en cours.
 */
final class SeasonResolver
{
    public function __construct(private readonly string $configuredSeason = '')
    {
    }

    public function current(): string
    {
        if ('' !== trim($this->configuredSeason)) {
            return $this->configuredSeason;
        }

        return $this->fromDate(new \DateTimeImmutable());
    }

    public function fromDate(\DateTimeInterface $date): string
    {
        $year = (int) $date->format('Y');
        $startYear = (int) $date->format('n') >= 7 ? $year : $year - 1;

        return sprintf('%s%s', substr((string) $startYear, -2), substr((string) ($startYear + 1), -2));
    }
}
