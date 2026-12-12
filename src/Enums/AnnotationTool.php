<?php

declare(strict_types=1);

namespace Siddiqar\FilamentImageAnnotation\Enums;

use Filament\Support\Contracts\HasLabel;

enum AnnotationTool: string implements HasLabel
{
    case Select = 'select';
    case Pin = 'pin';
    case Rectangle = 'rectangle';
    case Polygon = 'polygon';

    public function getLabel(): string
    {
        return match ($this) {
            self::Select => __('filament-image-annotation::annotation.tools.select'),
            self::Pin => __('filament-image-annotation::annotation.tools.pin'),
            self::Rectangle => __('filament-image-annotation::annotation.tools.rectangle'),
            self::Polygon => __('filament-image-annotation::annotation.tools.polygon'),
        };
    }
}
