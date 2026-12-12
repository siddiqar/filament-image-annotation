<?php

declare(strict_types=1);

namespace Siddiqar\FilamentImageAnnotation\Infolists\Components;

use Closure;
use Filament\Infolists\Components\Entry;
use Siddiqar\FilamentImageAnnotation\Data\Annotation;
use Siddiqar\FilamentImageAnnotation\Support\Concerns\HasImageAnnotationConfig;
use Siddiqar\FilamentImageAnnotation\Support\StaticSvgRenderer;

/**
 * Read-only Filament v5 Infolist Entry for displaying single-image or
 * multi-view annotations (pins, rectangles, polygons) rendered server-side
 * over custom images or fallback SVGs.
 */
final class ImageAnnotationEntry extends Entry
{
    use HasImageAnnotationConfig;

    protected string $view = 'filament-image-annotation::infolists.image-annotation-entry';

    /** @var array<int, array<string, mixed>>|Closure|null */
    protected array|Closure|null $annotations = null;

    protected string|Closure $layoutMode = 'tabs';

    /**
     * @param  array<int, array<string, mixed>>|Closure|null  $annotations
     */
    public function annotations(array|Closure|null $annotations): static
    {
        $this->annotations = $annotations;

        return $this;
    }

    public function layoutMode(string|Closure $mode): static
    {
        $this->layoutMode = $mode;

        return $this;
    }

    public function getLayoutMode(): string
    {
        return $this->evaluate($this->layoutMode) === 'grid' ? 'grid' : 'tabs';
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getAnnotations(): array
    {
        $items = $this->annotations !== null
            ? $this->evaluate($this->annotations)
            : $this->getState();

        return array_values(array_map(
            static fn (mixed $item): array => Annotation::normalize(is_array($item) ? $item : []),
            is_array($items) ? $items : [],
        ));
    }

    /**
     * @return array<string, array{label: string, svg: string}>
     */
    public function getRenderedViews(): array
    {
        $renderer = new StaticSvgRenderer;
        $locked = $this->getLockedAnnotations();
        $editable = $this->getAnnotations();
        $views = $this->getResolvedViews();
        $rendered = [];

        foreach ($views as $key => $config) {
            $viewFilter = $key === 'default' ? null : $key;
            $svg = $renderer->render(
                baseSvg: $config['svg'],
                imageUrl: $config['image_url'],
                lockedAnnotations: $locked,
                annotations: $editable,
                view: $viewFilter,
            );

            $rendered[$key] = [
                'label' => $config['label'],
                'svg' => $svg,
            ];
        }

        return $rendered;
    }
}
