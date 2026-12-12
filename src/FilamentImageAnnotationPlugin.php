<?php

declare(strict_types=1);

namespace Siddiqar\FilamentImageAnnotation;

use Filament\Contracts\Plugin;
use Filament\Panel;

final class FilamentImageAnnotationPlugin implements Plugin
{
    public static function make(): static
    {
        return new self;
    }

    public function getId(): string
    {
        return 'siddiqar-filament-image-annotation';
    }

    public function register(Panel $panel): void {}

    public function boot(Panel $panel): void {}
}
