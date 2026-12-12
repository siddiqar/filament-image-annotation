<?php

declare(strict_types=1);

namespace Siddiqar\FilamentImageAnnotation\Data;

use Illuminate\Support\Str;
use Siddiqar\FilamentImageAnnotation\Enums\ShapeType;
use Siddiqar\FilamentImageAnnotation\Support\AnnotationColor;

/**
 * Canonical zero-migration annotation payload. Every coordinate is stored
 * normalized as 0..1 relative to the image/SVG viewport, while 0..100 inputs
 * are accepted and converted automatically.
 *
 * @phpstan-type AnnotationArray array{
 *     id: string,
 *     shape: string,
 *     label: string,
 *     color: string,
 *     view: ?string,
 *     position_x: ?float,
 *     position_y: ?float,
 *     geometry: ?array<string, mixed>,
 *     metadata: array<string, mixed>,
 *     entity_type: ?string,
 *     entity_id: ?string,
 *     entity_label: ?string,
 *     entity_url: ?string,
 *     locked: bool,
 *     ai_suggested: bool,
 *     confidence: ?float
 * }
 */
final class Annotation
{
    /**
     * @param  array<string, mixed>  $raw
     * @return AnnotationArray
     */
    public static function normalize(array $raw): array
    {
        $geometry = self::normalizeGeometry($raw['geometry'] ?? null);
        $shape = self::resolveShape($raw['shape'] ?? ($geometry['shape'] ?? null));

        $positionX = self::unit($raw['position_x'] ?? null);
        $positionY = self::unit($raw['position_y'] ?? null);

        if (($positionX === null || $positionY === null) && $geometry !== null) {
            [$cx, $cy] = self::centroid($geometry);
            $positionX ??= $cx;
            $positionY ??= $cy;
        }

        if ($geometry === null && $positionX !== null && $positionY !== null && $shape === ShapeType::Pin->value) {
            $geometry = [
                'shape' => ShapeType::Pin->value,
                'x' => $positionX,
                'y' => $positionY,
            ];
        }

        $label = is_string($raw['label'] ?? null) ? trim($raw['label']) : '';
        $locked = (bool) ($raw['locked'] ?? false);
        $defaultColor = $locked
            ? (string) config('filament-image-annotation.locked_color', '#64748b')
            : AnnotationColor::forLabel($label);

        $color = is_string($raw['color'] ?? null) && $raw['color'] !== ''
            ? $raw['color']
            : $defaultColor;

        $metadata = is_array($raw['metadata'] ?? null) ? $raw['metadata'] : [];
        $view = is_string($raw['view'] ?? null) && $raw['view'] !== '' ? $raw['view'] : null;

        return [
            'id' => is_string($raw['id'] ?? null) && $raw['id'] !== '' ? $raw['id'] : (string) Str::uuid(),
            'shape' => $shape,
            'label' => $label,
            'color' => $color,
            'view' => $view,
            'position_x' => $positionX,
            'position_y' => $positionY,
            'geometry' => $geometry,
            'metadata' => $metadata,
            'entity_type' => is_string($raw['entity_type'] ?? null) && $raw['entity_type'] !== '' ? $raw['entity_type'] : null,
            'entity_id' => isset($raw['entity_id']) && $raw['entity_id'] !== '' ? (string) $raw['entity_id'] : null,
            'entity_label' => is_string($raw['entity_label'] ?? null) && $raw['entity_label'] !== '' ? $raw['entity_label'] : null,
            'entity_url' => is_string($raw['entity_url'] ?? null) && $raw['entity_url'] !== '' ? $raw['entity_url'] : null,
            'locked' => $locked,
            'ai_suggested' => (bool) ($raw['ai_suggested'] ?? false),
            'confidence' => is_numeric($raw['confidence'] ?? null)
                ? max(0.0, min(1.0, (float) $raw['confidence']))
                : null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function normalizeGeometry(mixed $geometry): ?array
    {
        if (! is_array($geometry)) {
            return null;
        }

        $shape = self::resolveShape($geometry['shape'] ?? null);

        if ($shape === ShapeType::Rectangle->value) {
            $x = self::unit($geometry['x'] ?? null);
            $y = self::unit($geometry['y'] ?? null);
            $width = self::unit($geometry['width'] ?? ($geometry['w'] ?? null));
            $height = self::unit($geometry['height'] ?? ($geometry['h'] ?? null));

            if ($x === null || $y === null || $width === null || $height === null) {
                return null;
            }

            return [
                'shape' => ShapeType::Rectangle->value,
                'x' => $x,
                'y' => $y,
                'width' => max(0.01, min(1.0 - $x, $width)),
                'height' => max(0.01, min(1.0 - $y, $height)),
            ];
        }

        if ($shape === ShapeType::Polygon->value && is_array($geometry['points'] ?? null)) {
            $points = [];

            foreach ($geometry['points'] as $pair) {
                if (! is_array($pair) || count($pair) < 2) {
                    continue;
                }

                $px = self::unit($pair[0] ?? null);
                $py = self::unit($pair[1] ?? null);

                if ($px !== null && $py !== null) {
                    $points[] = [$px, $py];
                }
            }

            if (count($points) < 3) {
                return null;
            }

            return [
                'shape' => ShapeType::Polygon->value,
                'points' => $points,
            ];
        }

        $x = self::unit($geometry['x'] ?? null);
        $y = self::unit($geometry['y'] ?? null);

        if ($x === null || $y === null) {
            return null;
        }

        return [
            'shape' => ShapeType::Pin->value,
            'x' => $x,
            'y' => $y,
        ];
    }

    /**
     * @param  array<string, mixed>  $geometry
     * @return array{0: ?float, 1: ?float}
     */
    public static function centroid(array $geometry): array
    {
        $shape = $geometry['shape'] ?? ShapeType::Pin->value;

        if ($shape === ShapeType::Rectangle->value) {
            $x = (float) ($geometry['x'] ?? 0.0);
            $y = (float) ($geometry['y'] ?? 0.0);
            $w = (float) ($geometry['width'] ?? 0.0);
            $h = (float) ($geometry['height'] ?? 0.0);

            return [round($x + ($w / 2), 4), round($y + ($h / 2), 4)];
        }

        if ($shape === ShapeType::Polygon->value && is_array($geometry['points'] ?? null) && $geometry['points'] !== []) {
            $sumX = 0.0;
            $sumY = 0.0;
            $count = 0;

            foreach ($geometry['points'] as $point) {
                if (is_array($point) && isset($point[0], $point[1])) {
                    $sumX += (float) $point[0];
                    $sumY += (float) $point[1];
                    $count++;
                }
            }

            return $count > 0
                ? [round($sumX / $count, 4), round($sumY / $count, 4)]
                : [null, null];
        }

        return [
            isset($geometry['x']) ? round((float) $geometry['x'], 4) : null,
            isset($geometry['y']) ? round((float) $geometry['y'], 4) : null,
        ];
    }

    public static function unit(mixed $value): ?float
    {
        if (! is_numeric($value)) {
            return null;
        }

        $number = max(0.0, (float) $value);
        $ratio = $number > 1.0 ? min(100.0, $number) / 100.0 : $number;

        return round(min(1.0, $ratio), 4);
    }

    private static function resolveShape(mixed $shape): string
    {
        $resolved = is_string($shape) ? ShapeType::tryFrom(strtolower($shape)) : null;

        return ($resolved ?? ShapeType::Pin)->value;
    }
}
