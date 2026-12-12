<?php

declare(strict_types=1);

namespace Siddiqar\FilamentImageAnnotation;

use Filament\Support\Assets\AlpineComponent;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

final class FilamentImageAnnotationServiceProvider extends PackageServiceProvider
{
    public static string $name = 'filament-image-annotation';

    public function configurePackage(Package $package): void
    {
        $package
            ->name(self::$name)
            ->hasConfigFile()
            ->hasViews()
            ->hasTranslations();
    }

    public function packageBooted(): void
    {
        FilamentAsset::register(
            [
                AlpineComponent::make('filament-image-annotation', __DIR__.'/../resources/dist/filament-image-annotation.js'),
                Css::make('filament-image-annotation', __DIR__.'/../resources/dist/filament-image-annotation.css'),
            ],
            'siddiqar/filament-image-annotation',
        );
    }
}
