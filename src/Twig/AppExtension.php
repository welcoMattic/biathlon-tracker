<?php

namespace App\Twig;

use Symfony\Component\String\UnicodeString;
use Twig\Attribute\AsTwigFilter;
use Twig\Extension\AbstractExtension;

final class AppExtension extends AbstractExtension
{
    #[AsTwigFilter('nation_flag')]
    public function nationFlag(?string $nation): string
    {
        $nation = strtoupper(trim((string) $nation));
        if (3 !== strlen($nation) || !ctype_alpha($nation)) {
            return '';
        }

        $flag = '';
        foreach (str_split($nation) as $char) {
            $flag .= mb_chr(0x1F1E6 + (ord($char) - 65), 'UTF-8');
        }

        return $flag;
    }

    #[AsTwigFilter('medal')]
    public function medal(?int $rank): string
    {
        return match ($rank) {
            1 => '🥇',
            2 => '🥈',
            3 => '🥉',
            default => (string) ($rank ?? '—'),
        };
    }

    #[AsTwigFilter('status_label')]
    public function statusLabel(string $status): string
    {
        return match ($status) {
            'live' => 'En direct',
            'finished' => 'Terminée',
            'scheduled' => 'À venir',
            default => $status,
        };
    }
}
