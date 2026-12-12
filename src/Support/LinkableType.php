<?php

declare(strict_types=1);

namespace Siddiqar\FilamentImageAnnotation\Support;

use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * Configures an optional inline record linker for annotations without
 * requiring a package-owned database table.
 */
final class LinkableType
{
    /** @var list<string>|null */
    protected ?array $searchColumns = null;

    protected ?Closure $displayUsing = null;

    protected ?string $typeLabel = null;

    /** @var (Closure(Model): ?string)|null */
    protected ?Closure $urlUsing = null;

    /**
     * @param  class-string<Model>  $modelClass
     */
    public function __construct(public readonly string $modelClass) {}

    /**
     * @param  class-string<Model>  $modelClass
     */
    public static function make(string $modelClass): self
    {
        return new self($modelClass);
    }

    /**
     * @param  list<string>  $columns
     */
    public function searchBy(array $columns): self
    {
        $this->searchColumns = $columns;

        return $this;
    }

    /**
     * @param  Closure(Model): string  $callback
     */
    public function display(Closure $callback): self
    {
        $this->displayUsing = $callback;

        return $this;
    }

    public function typeLabel(string $label): self
    {
        $this->typeLabel = $label;

        return $this;
    }

    /**
     * @param  Closure(Model): ?string  $callback
     */
    public function url(Closure $callback): self
    {
        $this->urlUsing = $callback;

        return $this;
    }

    public function resolveTypeLabel(): string
    {
        return $this->typeLabel ?? class_basename($this->modelClass);
    }

    /**
     * @return list<array{entity_type: string, entity_id: string, entity_label: string, entity_url: ?string}>
     */
    public function search(string $query = '', int $limit = 15): array
    {
        $columns = $this->searchColumns ?? ['name', 'title'];
        $builder = $this->modelClass::query();

        if ($query !== '') {
            $builder->where(function ($q) use ($columns, $query): void {
                foreach ($columns as $column) {
                    $q->orWhere($column, 'like', '%'.$query.'%');
                }
            });
        }

        return $builder
            ->limit($limit)
            ->get()
            ->map(function (Model $record): array {
                $label = $this->displayUsing instanceof Closure
                    ? (string) ($this->displayUsing)($record)
                    : (string) ($record->getAttribute('name')
                        ?? $record->getAttribute('title')
                        ?? '#'.$record->getKey());

                return [
                    'entity_type' => $this->modelClass,
                    'entity_id' => (string) $record->getKey(),
                    'entity_label' => $label,
                    'entity_url' => $this->urlUsing instanceof Closure ? ($this->urlUsing)($record) : null,
                ];
            })
            ->values()
            ->all();
    }
}
