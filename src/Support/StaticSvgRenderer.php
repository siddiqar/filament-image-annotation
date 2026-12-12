<?php

declare(strict_types=1);

namespace Siddiqar\FilamentImageAnnotation\Support;

use Siddiqar\FilamentImageAnnotation\Data\Annotation;
use Siddiqar\FilamentImageAnnotation\Enums\ShapeType;

/**
 * Pure server-side SVG overlay renderer for Infoboxes, Guest BAST pages, and
 * Gotenberg A4 PDFs. Renders pins, rectangles, and polygons over either an
 * inline `<svg viewBox="0 0 400 280">` or a raster image (`<image href="...">`).
 */
final class StaticSvgRenderer
{
    private const float WIDTH = 400.0;

    private const float HEIGHT = 280.0;

    /**
     * @param  list<array<string, mixed>>  $lockedAnnotations
     * @param  list<array<string, mixed>>  $annotations
     */
    public function render(
        ?string $baseSvg = null,
        ?string $imageUrl = null,
        array $lockedAnnotations = [],
        array $annotations = [],
        ?string $view = null,
    ): string {
        $canvas = $this->resolveCanvas($baseSvg, $imageUrl);

        if ($canvas === '') {
            return '';
        }

        $overlays = $this->renderGroup($lockedAnnotations, $view, locked: true)
            .$this->renderGroup($annotations, $view, locked: false);

        if ($overlays === '') {
            return $canvas;
        }

        return str_replace('</svg>', $overlays.'</svg>', $canvas);
    }

    public function imageToDataUri(string $absolutePath): ?string
    {
        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            return null;
        }

        $contents = file_get_contents($absolutePath);

        if ($contents === false || $contents === '') {
            return null;
        }

        $mime = mime_content_type($absolutePath) ?: 'image/jpeg';

        return 'data:'.$mime.';base64,'.base64_encode($contents);
    }

    private function resolveCanvas(?string $baseSvg, ?string $imageUrl): string
    {
        if (is_string($imageUrl) && $imageUrl !== '') {
            $safeUrl = htmlspecialchars($imageUrl, ENT_QUOTES | ENT_XML1, 'UTF-8');

            return '<svg xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Diagram anotasi gambar" viewBox="0 0 400 280">'
                .'<image href="'.$safeUrl.'" x="0" y="0" width="400" height="280" preserveAspectRatio="xMidYMid meet" />'
                .'</svg>';
        }

        return is_string($baseSvg) ? $baseSvg : '';
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function renderGroup(array $items, ?string $view, bool $locked): string
    {
        $svg = '';
        $lockedColor = (string) config('filament-image-annotation.locked_color', '#64748b');

        foreach ($items as $index => $raw) {
            $item = Annotation::normalize($raw);
            $itemView = $item['view'];

            if ($view !== null) {
                if ($itemView === null && $index >= 0) {
                    // Unscoped items render on the first/front view only when view === 'front'.
                    if ($view !== 'front') {
                        continue;
                    }
                } elseif ($itemView !== $view) {
                    continue;
                }
            }

            $color = $locked ? $lockedColor : $item['color'];
            $safeColor = htmlspecialchars($color, ENT_QUOTES | ENT_XML1, 'UTF-8');
            $shape = $item['shape'];
            $geometry = $item['geometry'];
            $number = $index + 1;

            if ($shape === ShapeType::Rectangle->value && is_array($geometry)) {
                $x = round(((float) ($geometry['x'] ?? 0)) * self::WIDTH, 2);
                $y = round(((float) ($geometry['y'] ?? 0)) * self::HEIGHT, 2);
                $w = round(((float) ($geometry['width'] ?? 0.1)) * self::WIDTH, 2);
                $h = round(((float) ($geometry['height'] ?? 0.1)) * self::HEIGHT, 2);

                $svg .= '<g>'
                    .'<rect x="'.$x.'" y="'.$y.'" width="'.$w.'" height="'.$h.'" fill="'.$safeColor.'" fill-opacity="0.18" stroke="'.$safeColor.'" stroke-width="2" rx="3" />'
                    .($locked ? '' : $this->numberBadge($x, $y, $safeColor, $number))
                    .'</g>';

                continue;
            }

            if ($shape === ShapeType::Polygon->value && is_array($geometry) && is_array($geometry['points'] ?? null)) {
                $pairs = [];

                foreach ($geometry['points'] as $pair) {
                    if (is_array($pair) && isset($pair[0], $pair[1])) {
                        $px = round(((float) $pair[0]) * self::WIDTH, 2);
                        $py = round(((float) $pair[1]) * self::HEIGHT, 2);
                        $pairs[] = $px.','.$py;
                    }
                }

                if ($pairs !== []) {
                    $cx = round(((float) ($item['position_x'] ?? 0.5)) * self::WIDTH, 2);
                    $cy = round(((float) ($item['position_y'] ?? 0.5)) * self::HEIGHT, 2);

                    $svg .= '<g>'
                        .'<polygon points="'.implode(' ', $pairs).'" fill="'.$safeColor.'" fill-opacity="0.2" stroke="'.$safeColor.'" stroke-width="2" stroke-linejoin="round" />'
                        .($locked ? '' : $this->numberBadge($cx, $cy, $safeColor, $number))
                        .'</g>';

                    continue;
                }
            }

            if ($item['position_x'] === null || $item['position_y'] === null) {
                continue;
            }

            $cx = round($item['position_x'] * self::WIDTH, 2);
            $cy = round($item['position_y'] * self::HEIGHT, 2);

            if ($locked) {
                $svg .= '<g><circle cx="'.$cx.'" cy="'.$cy.'" r="7" fill="'.$safeColor.'" stroke="#ffffff" stroke-width="2"/>'
                    .'<circle cx="'.$cx.'" cy="'.$cy.'" r="2.5" fill="#ffffff"/></g>';
            } else {
                $svg .= '<g>'.$this->numberBadge($cx, $cy, $safeColor, $number).'</g>';
            }
        }

        return $svg;
    }

    private function numberBadge(float $x, float $y, string $safeColor, int $number): string
    {
        return '<circle cx="'.$x.'" cy="'.$y.'" r="9" fill="'.$safeColor.'" stroke="#ffffff" stroke-width="2"/>'
            .'<text x="'.$x.'" y="'.$y.'" fill="#ffffff" font-size="10" font-weight="700" text-anchor="middle" dominant-baseline="central">'.$number.'</text>';
    }
}
