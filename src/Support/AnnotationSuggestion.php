<?php

declare(strict_types=1);

namespace Siddiqar\FilamentImageAnnotation\Support;

use Siddiqar\FilamentImageAnnotation\Data\Annotation;
use Siddiqar\FilamentImageAnnotation\Enums\ShapeType;

/**
 * Immutable suggestion DTO returned by auto-annotation callbacks / AI vision
 * detectors (`::pin`, `::box`, `::polygon`, or `::fromArray`).
 */
final readonly class AnnotationSuggestion
{
    /**
     * @param  array<string, mixed>  $geometry
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public string $label,
        public string $shape,
        public array $geometry,
        public ?string $view = null,
        public ?string $color = null,
        public ?float $confidence = null,
        public array $metadata = [],
    ) {}

    /**
     * @param  array<string, mixed>  $metadata
     */
    public static function pin(
        string $label,
        float $x,
        float $y,
        ?string $view = null,
        ?string $color = null,
        ?float $confidence = null,
        array $metadata = [],
    ): self {
        return new self(
            label: $label,
            shape: ShapeType::Pin->value,
            geometry: [
                'shape' => ShapeType::Pin->value,
                'x' => Annotation::unit($x) ?? 0.5,
                'y' => Annotation::unit($y) ?? 0.5,
            ],
            view: $view,
            color: $color,
            confidence: $confidence,
            metadata: $metadata,
        );
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public static function box(
        string $label,
        float $x,
        float $y,
        float $width,
        float $height,
        ?string $view = null,
        ?string $color = null,
        ?float $confidence = null,
        array $metadata = [],
    ): self {
        return new self(
            label: $label,
            shape: ShapeType::Rectangle->value,
            geometry: [
                'shape' => ShapeType::Rectangle->value,
                'x' => Annotation::unit($x) ?? 0.0,
                'y' => Annotation::unit($y) ?? 0.0,
                'width' => Annotation::unit($width) ?? 0.1,
                'height' => Annotation::unit($height) ?? 0.1,
            ],
            view: $view,
            color: $color,
            confidence: $confidence,
            metadata: $metadata,
        );
    }

    /**
     * @param  list<array{0: float, 1: float}>  $points
     * @param  array<string, mixed>  $metadata
     */
    public static function polygon(
        string $label,
        array $points,
        ?string $view = null,
        ?string $color = null,
        ?float $confidence = null,
        array $metadata = [],
    ): self {
        return new self(
            label: $label,
            shape: ShapeType::Polygon->value,
            geometry: [
                'shape' => ShapeType::Polygon->value,
                'points' => array_values(array_map(
                    static fn (array $pair): array => [
                        Annotation::unit($pair[0]) ?? 0.0,
                        Annotation::unit($pair[1]) ?? 0.0,
                    ],
                    $points,
                )),
            ],
            view: $view,
            color: $color,
            confidence: $confidence,
            metadata: $metadata,
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromArray(array $payload): self
    {
        $label = is_string($payload['label'] ?? null) ? $payload['label'] : '';
        $view = is_string($payload['view'] ?? null) ? $payload['view'] : null;
        $color = is_string($payload['color'] ?? null) ? $payload['color'] : null;
        $confidence = is_numeric($payload['confidence'] ?? null) ? (float) $payload['confidence'] : null;
        $metadata = is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [];

        if (is_array($payload['box'] ?? null)) {
            $box = $payload['box'];

            return self::box(
                label: $label,
                x: (float) ($box['x'] ?? $box[0] ?? 0.0),
                y: (float) ($box['y'] ?? $box[1] ?? 0.0),
                width: (float) ($box['width'] ?? $box['w'] ?? $box[2] ?? 0.1),
                height: (float) ($box['height'] ?? $box['h'] ?? $box[3] ?? 0.1),
                view: $view,
                color: $color,
                confidence: $confidence,
                metadata: $metadata,
            );
        }

        if (is_array($payload['polygon'] ?? null)) {
            /** @var list<array{0: float, 1: float}> $points */
            $points = $payload['polygon'];

            return self::polygon(
                label: $label,
                points: $points,
                view: $view,
                color: $color,
                confidence: $confidence,
                metadata: $metadata,
            );
        }

        if (is_array($payload['geometry'] ?? null)) {
            $normalized = Annotation::normalizeGeometry($payload['geometry']);

            if ($normalized !== null) {
                return new self(
                    label: $label,
                    shape: (string) $normalized['shape'],
                    geometry: $normalized,
                    view: $view,
                    color: $color,
                    confidence: $confidence,
                    metadata: $metadata,
                );
            }
        }

        return self::pin(
            label: $label,
            x: (float) ($payload['x'] ?? $payload['position_x'] ?? 0.5),
            y: (float) ($payload['y'] ?? $payload['position_y'] ?? 0.5),
            view: $view,
            color: $color,
            confidence: $confidence,
            metadata: $metadata,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toAnnotation(): array
    {
        return Annotation::normalize([
            'label' => $this->label,
            'shape' => $this->shape,
            'geometry' => $this->geometry,
            'view' => $this->view,
            'color' => $this->color,
            'confidence' => $this->confidence,
            'metadata' => $this->metadata,
            'ai_suggested' => true,
        ]);
    }
}
