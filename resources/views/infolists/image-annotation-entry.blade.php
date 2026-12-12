@php
    $views = $entry->getRenderedViews();
    $locked = $entry->getLockedAnnotations();
    $annotations = $entry->getAnnotations();
    $grid = $entry->getLayoutMode() === 'grid';
    $firstKey = array_key_first($views) ?? 'front';
@endphp

<x-dynamic-component :component="$getEntryWrapperView()" :entry="$entry">
    <div class="fia-root" @if (! $grid && count($views) > 1) x-data="{ tab: '{{ $firstKey }}' }" @endif>
        @if ($locked !== [] || $annotations !== [])
            <div class="fia-legend">
                @if ($locked !== [])
                    <span class="fia-legend-item">
                        <span class="fia-dot" style="background:#64748b"></span>
                        {{ __('filament-image-annotation::annotation.panels.locked_items') }}
                    </span>
                @endif
                <span class="fia-legend-item">
                    <span class="fia-dot" style="background:#e11d48"></span>
                    {{ __('filament-image-annotation::annotation.panels.labels') }}
                </span>
            </div>
        @endif

        @if ($grid || count($views) === 1)
            <div class="fia-entry-grid">
                @foreach ($views as $view)
                    <figure style="margin:0;display:flex;flex-direction:column;gap:.25rem;">
                        @if (filled($view['label']))
                            <figcaption class="fia-panel-title">{{ $view['label'] }}</figcaption>
                        @endif
                        <div class="fia-entry-stage">{!! $view['svg'] !!}</div>
                    </figure>
                @endforeach
            </div>
        @else
            <div class="fia-tabs" role="tablist">
                @foreach ($views as $key => $view)
                    <button
                        type="button"
                        role="tab"
                        class="fia-tab"
                        x-on:click="tab = '{{ $key }}'"
                        x-bind:class="tab === '{{ $key }}' ? 'is-active' : ''"
                        x-bind:aria-selected="tab === '{{ $key }}' ? 'true' : 'false'"
                    >{{ $view['label'] }}</button>
                @endforeach
            </div>

            @foreach ($views as $key => $view)
                <div class="fia-entry-stage" x-show="tab === '{{ $key }}'">{!! $view['svg'] !!}</div>
            @endforeach
        @endif

        <div class="fia-panels">
            <div class="fia-panel">
                <p class="fia-panel-title">{{ __('filament-image-annotation::annotation.panels.labels') }} ({{ count($annotations) }})</p>
                @forelse ($annotations as $index => $item)
                    <div class="fia-row">
                        <span class="fia-badge" style="background:{{ $item['color'] }};">{{ $index + 1 }}</span>
                        <div class="fia-row-body">
                            <span class="fia-row-title">{{ $item['label'] !== '' ? $item['label'] : '#'.($index + 1) }}</span>
                            @if (filled($item['metadata']['note'] ?? null) || filled($item['entity_label'] ?? null))
                                <span class="fia-row-meta">{{ $item['metadata']['note'] ?? $item['entity_label'] }}</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="fia-row-meta">{{ __('filament-image-annotation::annotation.panels.no_annotations') }}</p>
                @endforelse
            </div>

            @if ($locked !== [])
                <div class="fia-panel">
                    <p class="fia-panel-title">{{ __('filament-image-annotation::annotation.panels.locked_items') }} ({{ count($locked) }})</p>
                    @foreach ($locked as $item)
                        <div class="fia-row">
                            <span class="fia-badge" style="background:#64748b;">•</span>
                            <div class="fia-row-body">
                                <span class="fia-row-title">{{ $item['label'] !== '' ? $item['label'] : __('filament-image-annotation::annotation.panels.locked') }}</span>
                                @if (filled($item['metadata']['note'] ?? null))
                                    <span class="fia-row-meta">{{ $item['metadata']['note'] }}</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-dynamic-component>
