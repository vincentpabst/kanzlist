<?php

declare(strict_types=1);

/*
 * Kanzlist – lokale Transkription für die öffentliche Verwaltung
 * Copyright (c) 2026 Vincent Pabst. Alle Rechte vorbehalten.
 */

namespace App\Twig;

use App\Export\Exporter;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class AppExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('timecode', static fn (mixed $sec): string => Exporter::ts((float) $sec)),
            new TwigFilter('human_size', self::humanSize(...)),
        ];
    }

    public static function humanSize(mixed $bytes): string
    {
        $u = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        $n = (float) $bytes;
        while ($n >= 1024 && $i < 3) {
            $n /= 1024;
            ++$i;
        }

        return number_format($n, $i ? 1 : 0, ',', '.') . ' ' . $u[$i];
    }
}
