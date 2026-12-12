<?php

declare(strict_types=1);

namespace Siddiqar\FilamentImageAnnotation\Enums;

use Filament\Support\Contracts\HasLabel;

enum ShapeType: string implements HasLabel
{
    case Pin = 'pin';
    case Rectangle = 'rectangle';
    case Polygon = 'polygon';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pin => 'Titik',
            self::Rectangle => 'Kotak',
            self::Polygon => 'Poligon',
        };
    }
}
