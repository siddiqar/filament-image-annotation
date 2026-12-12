<?php

declare(strict_types=1);

namespace Siddiqar\FilamentImageAnnotation\Support;

final class AnnotationColor
{
    /**
     * @param  list<string>|null  $palette
     */
    public static function forLabel(string $label, ?array $palette = null): string
    {
        $colors = $palette !== null && $palette !== []
            ? array_values($palette)
            : self::defaultPalette();

        $trimmed = trim($label);

        if ($trimmed === '') {
            return $colors[0];
        }

        $index = abs(crc32(strtolower($trimmed))) % count($colors);

        return $colors[$index];
    }

    /**
     * @return list<string>
     */
    public static function defaultPalette(): array
    {
        /** @var list<string> $configured */
        $configured = config('filament-image-annotation.palette', [
            '#e11d48',
            '#d97706',
            '#0369a1',
            '#059669',
            '#7c3aed',
            '#db2777',
            '#0891b2',
            '#4f46e5',
        ]);

        return $configured;
    }
}
