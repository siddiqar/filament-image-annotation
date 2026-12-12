<?php

declare(strict_types=1);

namespace Siddiqar\FilamentImageAnnotation\Support\Concerns;

use Closure;
use Siddiqar\FilamentImageAnnotation\Data\Annotation;
use Siddiqar\FilamentImageAnnotation\Support\AnnotationColor;

trait HasImageAnnotationConfig
{
    protected string|Closure|null $imageUrl = null;

    /** @var array<string, array<string, mixed>>|Closure */
    protected array|Closure $views = [];

    protected string|Closure $aspectRatio = '400 / 280';

    /** @var array<int, array<string, mixed>>|Closure */
    protected array|Closure $lockedAnnotations = [];

    /** @var list<string>|Closure|null */
    protected array|Closure|null $palette = null;

    /** @var array<string, string>|Closure */
    protected array|Closure $labelOptions = [];

    /** @var list<array<string, mixed>>|Closure */
    protected array|Closure $metadataFields = [];

    public function image(string|Closure|null $url): static
    {
        $this->imageUrl = $url;

        return $this;
    }

    /**
     * @param  array<string, array<string, mixed>>|Closure  $views
     */
    public function views(array|Closure $views): static
    {
        $this->views = $views;

        return $this;
    }

    public function aspectRatio(string|Closure $ratio): static
    {
        $this->aspectRatio = $ratio;

        return $this;
    }

    /**
     * @param  array<int, array<string, mixed>>|Closure  $annotations
     */
    public function lockedAnnotations(array|Closure $annotations): static
    {
        $this->lockedAnnotations = $annotations;

        return $this;
    }

    /**
     * @param  list<string>|Closure|null  $palette
     */
    public function colors(array|Closure|null $palette): static
    {
        $this->palette = $palette;

        return $this;
    }

    /**
     * @param  array<string, string>|Closure  $options
     */
    public function labelOptions(array|Closure $options): static
    {
        $this->labelOptions = $options;

        return $this;
    }

    /**
     * @param  list<array<string, mixed>>|Closure  $fields
     */
    public function metadataFields(array|Closure $fields): static
    {
        $this->metadataFields = $fields;

        return $this;
    }

    public function getImageUrl(): ?string
    {
        $url = $this->evaluate($this->imageUrl);

        return is_string($url) && $url !== '' ? $url : null;
    }

    /**
     * @return array<string, array{label: string, image_url: ?string, svg: ?string}>
     */
    public function getResolvedViews(): array
    {
        $views = $this->evaluate($this->views);

        if (is_array($views) && $views !== []) {
            $resolved = [];

            foreach ($views as $key => $config) {
                $resolved[(string) $key] = [
                    'label' => is_string($config['label'] ?? null) ? $config['label'] : (string) $key,
                    'image_url' => is_string($config['image_url'] ?? null) && $config['image_url'] !== '' ? $config['image_url'] : null,
                    'svg' => is_string($config['svg'] ?? null) && $config['svg'] !== '' ? $config['svg'] : null,
                ];
            }

            return $resolved;
        }

        $imageUrl = $this->getImageUrl();

        if ($imageUrl !== null) {
            return [
                'default' => [
                    'label' => '',
                    'image_url' => $imageUrl,
                    'svg' => null,
                ],
            ];
        }

        return [];
    }

    public function getAspectRatio(): string
    {
        $ratio = $this->evaluate($this->aspectRatio);

        return is_string($ratio) && $ratio !== ''
            ? $ratio
            : (string) config('filament-image-annotation.aspect_ratio', '400 / 280');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getLockedAnnotations(): array
    {
        $items = $this->evaluate($this->lockedAnnotations);

        return array_values(array_map(
            static function (mixed $item): array {
                $raw = is_array($item) ? $item : [];
                $raw['locked'] = true;

                return Annotation::normalize($raw);
            },
            is_array($items) ? $items : [],
        ));
    }

    /**
     * @return list<string>
     */
    public function getPalette(): array
    {
        $evaluated = $this->evaluate($this->palette);

        return is_array($evaluated) && $evaluated !== []
            ? array_values($evaluated)
            : AnnotationColor::defaultPalette();
    }

    /**
     * @return array<string, string>
     */
    public function getLabelOptions(): array
    {
        $options = $this->evaluate($this->labelOptions);

        return is_array($options) ? $options : [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getMetadataFields(): array
    {
        $fields = $this->evaluate($this->metadataFields);

        return is_array($fields) ? array_values($fields) : [];
    }
}
