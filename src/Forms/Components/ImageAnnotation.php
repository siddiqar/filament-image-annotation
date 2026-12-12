<?php

declare(strict_types=1);

namespace Siddiqar\FilamentImageAnnotation\Forms\Components;

use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Notifications\Notification;
use Siddiqar\FilamentImageAnnotation\Contracts\AutoAnnotator;
use Siddiqar\FilamentImageAnnotation\Data\Annotation;
use Siddiqar\FilamentImageAnnotation\Enums\AnnotationTool;
use Siddiqar\FilamentImageAnnotation\Support\AnnotationSuggestion;
use Siddiqar\FilamentImageAnnotation\Support\Concerns\HasImageAnnotationConfig;
use Siddiqar\FilamentImageAnnotation\Support\LinkableType;
use Throwable;

/**
 * Interactive image annotation form field supporting Select, Pin, Rectangle,
 * Polygon, Undo/Redo, Labels & Label Details panels, per-annotation locking,
 * optional Entity Links, and AI auto-annotation — without any DB migrations.
 */
final class ImageAnnotation extends Field
{
    use HasImageAnnotationConfig;

    protected string $view = 'filament-image-annotation::forms.image-annotation';

    /** @var list<AnnotationTool|string>|Closure */
    protected array|Closure $tools = [
        AnnotationTool::Select,
        AnnotationTool::Pin,
        AnnotationTool::Rectangle,
        AnnotationTool::Polygon,
    ];

    protected AnnotationTool|string|Closure $defaultTool = AnnotationTool::Pin;

    protected bool|Closure $multiple = true;

    protected bool|Closure $readOnly = false;

    protected bool|Closure $allowManualAdd = false;

    protected bool|Closure $enableClear = true;

    /** @var list<string>|Closure */
    protected array|Closure $preventDuplicateBy = [];

    /** @var list<LinkableType>|Closure */
    protected array|Closure $linkableTo = [];

    protected Action|Closure|null $entityAction = null;

    protected Closure|AutoAnnotator|null $autoAnnotator = null;

    protected bool|Closure $autoAnnotateOnLoad = false;

    protected bool|Closure $autoAnnotateButton = true;

    protected bool|Closure $enablePhotoAutoAnnotate = true;

    protected bool|Closure $enableDictationAutoAnnotate = true;

    protected string|Closure|null $autoAnnotateButtonLabel = null;

    protected string|Closure|null $autoAnnotateButtonIcon = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->default([]);

        $this->registerActions([
            fn (): Action => $this->makeAutoAnnotateAction(),
        ]);
    }

    /**
     * @param  list<AnnotationTool|string>|Closure  $tools
     */
    public function tools(array|Closure $tools): static
    {
        $this->tools = $tools;

        return $this;
    }

    public function defaultTool(AnnotationTool|string|Closure $tool): static
    {
        $this->defaultTool = $tool;

        return $this;
    }

    public function enableSquare(bool|Closure $condition = true): static
    {
        $this->toggleTool(AnnotationTool::Rectangle, $condition);

        return $this;
    }

    public function enablePolygon(bool|Closure $condition = true): static
    {
        $this->toggleTool(AnnotationTool::Polygon, $condition);

        return $this;
    }

    public function enableClear(bool|Closure $condition = true): static
    {
        $this->enableClear = $condition;

        return $this;
    }

    public function multiple(bool|Closure $condition = true): static
    {
        $this->multiple = $condition;

        return $this;
    }

    public function readOnly(bool|Closure $condition = true): static
    {
        $this->readOnly = $condition;

        return $this;
    }

    public function allowManualAdd(bool|Closure $condition = true): static
    {
        $this->allowManualAdd = $condition;

        return $this;
    }

    /**
     * @param  list<string>|Closure  $keys
     */
    public function preventDuplicateBy(array|Closure $keys): static
    {
        $this->preventDuplicateBy = $keys;

        return $this;
    }

    /**
     * @param  list<LinkableType>|Closure  $types
     */
    public function linkableTo(array|Closure $types): static
    {
        $this->linkableTo = $types;

        return $this;
    }

    public function entityAction(Action|Closure|null $action): static
    {
        $this->entityAction = $action;

        return $this;
    }

    public function autoAnnotateUsing(Closure|AutoAnnotator|null $callback, ?string $label = null): static
    {
        $this->autoAnnotator = $callback;

        if ($label !== null) {
            $this->autoAnnotateButtonLabel = $label;
        }

        return $this;
    }

    public function autoAnnotateOnLoad(bool|Closure $condition = true): static
    {
        $this->autoAnnotateOnLoad = $condition;

        return $this;
    }

    public function autoAnnotateButton(bool|Closure $condition = true): static
    {
        $this->autoAnnotateButton = $condition;

        return $this;
    }

    public function enablePhotoAutoAnnotate(bool|Closure $condition = true): static
    {
        $this->enablePhotoAutoAnnotate = $condition;

        return $this;
    }

    public function enableDictationAutoAnnotate(bool|Closure $condition = true): static
    {
        $this->enableDictationAutoAnnotate = $condition;

        return $this;
    }

    public function autoAnnotateButtonLabel(string|Closure|null $label): static
    {
        $this->autoAnnotateButtonLabel = $label;

        return $this;
    }

    public function autoAnnotateButtonIcon(string|Closure|null $icon): static
    {
        $this->autoAnnotateButtonIcon = $icon;

        return $this;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function getToolDefinitions(): array
    {
        $tools = $this->evaluate($this->tools);
        $list = [];

        foreach (is_array($tools) ? $tools : [] as $tool) {
            $enum = $tool instanceof AnnotationTool
                ? $tool
                : AnnotationTool::tryFrom((string) $tool);

            if ($enum instanceof AnnotationTool) {
                $list[] = [
                    'value' => $enum->value,
                    'label' => $enum->getLabel(),
                ];
            }
        }

        return $list;
    }

    public function getDefaultTool(): string
    {
        $tool = $this->evaluate($this->defaultTool);

        return $tool instanceof AnnotationTool ? $tool->value : (string) $tool;
    }

    public function isMultiple(): bool
    {
        return (bool) $this->evaluate($this->multiple);
    }

    public function isReadOnlyMode(): bool
    {
        return (bool) $this->evaluate($this->readOnly) || (isset($this->container) && $this->isDisabled());
    }

    public function allowsManualAdd(): bool
    {
        return (bool) $this->evaluate($this->allowManualAdd);
    }

    public function allowsClear(): bool
    {
        return (bool) $this->evaluate($this->enableClear);
    }

    /**
     * @return list<string>
     */
    public function getPreventDuplicateBy(): array
    {
        $keys = $this->evaluate($this->preventDuplicateBy);

        return is_array($keys) ? array_values($keys) : [];
    }

    /**
     * @return list<array{entity_type: string, entity_id: string, entity_label: string, entity_url: ?string, group: string}>
     */
    public function getEntityOptions(): array
    {
        $types = $this->evaluate($this->linkableTo);

        if (! is_array($types) || $types === []) {
            return [];
        }

        $options = [];

        foreach ($types as $type) {
            if (! $type instanceof LinkableType) {
                continue;
            }

            $group = $type->resolveTypeLabel();

            foreach ($type->search() as $item) {
                $options[] = [
                    ...$item,
                    'group' => $group,
                ];
            }
        }

        return $options;
    }

    public function hasAutoAnnotation(): bool
    {
        return $this->autoAnnotator !== null && ! $this->isReadOnlyMode();
    }

    public function shouldShowAutoAnnotateButton(): bool
    {
        return $this->hasAutoAnnotation() && (bool) $this->evaluate($this->autoAnnotateButton);
    }

    public function shouldAutoAnnotateOnLoad(): bool
    {
        return $this->hasAutoAnnotation() && (bool) $this->evaluate($this->autoAnnotateOnLoad);
    }

    public function allowsPhotoAutoAnnotate(): bool
    {
        return $this->hasAutoAnnotation() && (bool) $this->evaluate($this->enablePhotoAutoAnnotate);
    }

    public function allowsDictationAutoAnnotate(): bool
    {
        return $this->hasAutoAnnotation() && (bool) $this->evaluate($this->enableDictationAutoAnnotate);
    }

    public function getAutoAnnotateButtonLabel(): string
    {
        $label = $this->evaluate($this->autoAnnotateButtonLabel);

        return is_string($label) && $label !== ''
            ? $label
            : __('filament-image-annotation::annotation.tools.auto_annotate');
    }

    /**
     * Run the configured auto-annotation callback directly (usable both from
     * the Filament action and from Livewire/unit tests).
     *
     * @param  array<string, mixed>  $input
     * @return list<array<string, mixed>>
     */
    public function runAutoAnnotate(?string $activeView = null, array $input = []): array
    {
        if (! $this->hasAutoAnnotation()) {
            return [];
        }

        $views = $this->getResolvedViews();
        $viewKey = $activeView !== null && isset($views[$activeView])
            ? $activeView
            : array_key_first($views);
        $viewConfig = $viewKey !== null ? $views[$viewKey] : null;
        $existing = isset($this->container) && is_array($this->getState()) ? array_values($this->getState()) : [];
        $record = isset($this->container) ? $this->getRecord() : null;

        $context = [
            'mode' => is_string($input['mode'] ?? null) ? $input['mode'] : 'canvas',
            'view' => $viewKey === 'default' ? null : $viewKey,
            'image_url' => $viewConfig['image_url'] ?? null,
            'svg' => $viewConfig['svg'] ?? null,
            'photo_base64' => is_string($input['photo_base64'] ?? null) ? $input['photo_base64'] : null,
            'photo_mime' => is_string($input['photo_mime'] ?? null) ? $input['photo_mime'] : null,
            'dictation' => is_string($input['dictation'] ?? null) ? $input['dictation'] : null,
            'existing' => $existing,
            'record' => $record,
        ];

        $raw = $this->autoAnnotator instanceof AutoAnnotator
            ? $this->autoAnnotator->annotate($context)
            : ($this->autoAnnotator)($context);

        if (! is_array($raw)) {
            return [];
        }

        $suggestions = [];

        foreach ($raw as $item) {
            if ($item instanceof AnnotationSuggestion) {
                $suggestions[] = $item->toAnnotation();
            } elseif (is_array($item)) {
                $suggestions[] = AnnotationSuggestion::fromArray($item)->toAnnotation();
            }
        }

        if (isset($this->container)) {
            $merged = $this->isMultiple() ? [...$existing, ...$suggestions] : array_slice($suggestions, 0, 1);
            $this->state($merged);
        }

        return $suggestions;
    }

    private function makeAutoAnnotateAction(): Action
    {
        return Action::make('autoAnnotate')
            ->label(fn (): string => $this->getAutoAnnotateButtonLabel())
            ->visible(fn (): bool => $this->hasAutoAnnotation())
            ->action(function (array $arguments, mixed $livewire): void {
                try {
                    $view = is_string($arguments['view'] ?? null) ? $arguments['view'] : null;
                    $added = $this->runAutoAnnotate($view, $arguments);

                    $detectedView = null;

                    foreach ($added as $item) {
                        if (is_string($item['view'] ?? null) && $item['view'] !== '') {
                            $detectedView = $item['view'];

                            break;
                        }
                    }

                    if ($detectedView !== null && is_object($livewire) && method_exists($livewire, 'dispatch')) {
                        $livewire->dispatch('filament-image-annotation-view', key: $this->getKey(), view: $detectedView);
                    }

                    Notification::make()
                        ->title(count($added) > 0
                            ? count($added).' saran anotasi AI ditambahkan.'
                            : 'Tidak ada saran baru terdeteksi.')
                        ->status(count($added) > 0 ? 'success' : 'info')
                        ->send();
                } catch (Throwable $exception) {
                    report($exception);

                    Notification::make()
                        ->danger()
                        ->title('Gagal memproses saran anotasi AI. Silakan coba lagi.')
                        ->send();
                }
            });
    }

    private function toggleTool(AnnotationTool $tool, bool|Closure $condition): void
    {
        $enabled = (bool) $this->evaluate($condition);
        $current = is_array($this->tools) ? $this->tools : [];

        if ($enabled) {
            foreach ($current as $existing) {
                if ($existing === $tool || $existing === $tool->value) {
                    return;
                }
            }

            $current[] = $tool;
            $this->tools = $current;

            return;
        }

        $this->tools = array_values(array_filter(
            $current,
            static fn (AnnotationTool|string $item): bool => $item !== $tool && $item !== $tool->value,
        ));
    }
}
