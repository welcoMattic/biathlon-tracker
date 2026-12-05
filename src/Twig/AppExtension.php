<?php

namespace App\Twig;

use Symfony\Component\Asset\Packages;
use Twig\Attribute\AsTwigFilter;
use Twig\Extension\AbstractExtension;

final class AppExtension extends AbstractExtension
{
    public function __construct(private readonly Packages $packages)
    {
    }

    private const ALPHA3_TO_ALPHA2 = [
        'AUT' => 'at', 'BEL' => 'be', 'BUL' => 'bg', 'CAN' => 'ca', 'CHN' => 'cn',
        'CRO' => 'hr', 'CZE' => 'cz', 'DEN' => 'dk', 'ESP' => 'es', 'EST' => 'ee',
        'FIN' => 'fi', 'FRA' => 'fr', 'GBR' => 'gb', 'GER' => 'de', 'GRE' => 'gr',
        'GRL' => 'gl', 'ITA' => 'it', 'JPN' => 'jp', 'KAZ' => 'kz', 'KOR' => 'kr',
        'LAT' => 'lv', 'LTU' => 'lt', 'MDA' => 'md', 'NED' => 'nl', 'NOR' => 'no',
        'POL' => 'pl', 'ROU' => 'ro', 'SLO' => 'si', 'SUI' => 'ch', 'SVK' => 'sk',
        'SWE' => 'se', 'UKR' => 'ua', 'USA' => 'us',
    ];

    #[AsTwigFilter('nation_flag')]
    public function nationFlag(?string $nation): string
    {
        $nation = strtoupper(trim((string) $nation));
        if (3 !== strlen($nation) || !ctype_alpha($nation)) {
            return '';
        }

        $alpha2 = self::ALPHA3_TO_ALPHA2[$nation] ?? null;
        if (null === $alpha2) {
            return '';
        }

        return sprintf(
            '<img class="flag" src="%s" alt="" width="18" height="13" loading="lazy" decoding="async">',
            htmlspecialchars($this->packages->getUrl('icons/flags/'.$alpha2.'.svg'), \ENT_QUOTES)
        );
    }

    #[AsTwigFilter('relative_date')]
    public function relativeDate(\DateTimeInterface $date): string
    {
        $today = new \DateTimeImmutable('today');
        $day = \DateTimeImmutable::createFromInterface($date)->setTime(0, 0);
        $diff = (int) $today->diff($day)->format('%r%a');

        return match (true) {
            0 === $diff => "Aujourd'hui",
            1 === $diff => 'Demain',
            -1 === $diff => 'Hier',
            $diff > 1 && $diff <= 7 => 'Dans '.$diff.' j',
            $diff < -1 && $diff >= -7 => 'Il y a '.-$diff.' j',
            default => $date->format('d/m/Y'),
        };
    }

    #[AsTwigFilter('medal')]
    public function medal(?int $rank): string
    {
        return match ($rank) {
            1 => "\u{1F947}",
            2 => "\u{1F948}",
            3 => "\u{1F949}",
            default => (string) ($rank ?? '—'),
        };
    }

    #[AsTwigFilter('status_label')]
    public function statusLabel(string $status): string
    {
        return match ($status) {
            'live' => 'En direct',
            'finished' => 'Terminé',
            'scheduled' => 'À venir',
            default => $status,
        };
    }
}
