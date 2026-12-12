<?php

declare(strict_types=1);

namespace Siddiqar\FilamentImageAnnotation\Contracts;

use Siddiqar\FilamentImageAnnotation\Support\AnnotationSuggestion;

interface AutoAnnotator
{
    /**
     * @param  array{
     *     view: ?string,
     *     image_url: ?string,
     *     image_path: ?string,
     *     existing: list<array<string, mixed>>,
     *     record: mixed
     * }  $context
     * @return list<AnnotationSuggestion|array<string, mixed>>
     */
    public function annotate(array $context): array;
}
