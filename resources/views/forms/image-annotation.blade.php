@php
    $views = $field->getResolvedViews();
    $locked = $field->getLockedAnnotations();
    $tools = $field->getToolDefinitions();
    $metadataFields = $field->getMetadataFields();
    $labelOptions = $field->getLabelOptions();
    $entityOptions = $field->getEntityOptions();
    $palette = $field->getPalette();
    $readOnly = $field->isReadOnlyMode();
    $statePath = $field->getStatePath();
    $componentKey = $field->getKey();
    $aspectRatio = $field->getAspectRatio();
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        class="fia-root"
        x-load
        x-load-src="{{ \Filament\Support\Facades\FilamentAsset::getAlpineComponentSrc('filament-image-annotation', 'siddiqar/filament-image-annotation') }}"
        x-data="filamentImageAnnotation({
            state: $wire.$entangle('{{ $statePath }}'),
            statePath: '{{ $statePath }}',
            componentKey: '{{ $componentKey }}',
            locked: @js($locked),
            views: @js($views),
            palette: @js($palette),
            tools: @js(array_column($tools, 'value')),
            defaultTool: '{{ $field->getDefaultTool() }}',
            metadataFields: @js($metadataFields),
            labelOptions: @js($labelOptions),
            entityOptions: @js($entityOptions),
            preventDuplicateBy: @js($field->getPreventDuplicateBy()),
            duplicateMessage: '{{ __('filament-image-annotation::annotation.panels.duplicate_error') }}',
            rectangleTooSmallMessage: '{{ __('filament-image-annotation::annotation.tools.rectangle_too_small') }}',
            readOnly: @js($readOnly),
            multiple: @js($field->isMultiple()),
            allowManualAdd: @js($field->allowsManualAdd()),
            enableClear: @js($field->allowsClear()),
            autoAnnotateAction: @js($field->hasAutoAnnotation()),
            autoAnnotateOnLoad: @js($field->shouldAutoAnnotateOnLoad()),
        })"
    >
        @if (count($views) > 1)
            <div class="fia-tabs" role="tablist">
                @foreach ($views as $key => $view)
                    <button
                        type="button"
                        role="tab"
                        class="fia-tab"
                        x-on:click="activeView = '{{ $key }}'; polygonPoints = []; polygonPart = null; hoverPoint = null; drawingRect = null;"
                        x-bind:class="activeView === '{{ $key }}' ? 'is-active' : ''"
                        x-bind:aria-selected="activeView === '{{ $key }}' ? 'true' : 'false'"
                    >
                        {{ $view['label'] }}
                        <span class="fia-count" x-text="countFor('{{ $key }}')"></span>
                    </button>
                @endforeach
            </div>
        @endif

        @if (! $readOnly)
            <div class="fia-toolbar">
                @foreach ($tools as $tool)
                    <button
                        type="button"
                        class="fia-btn"
                        x-on:click="setTool('{{ $tool['value'] }}')"
                        x-bind:class="activeTool === '{{ $tool['value'] }}' ? 'is-active' : ''"
                    >{{ $tool['label'] }}</button>
                @endforeach

                <button
                    type="button"
                    class="fia-btn"
                    x-show="activeTool === 'polygon' && polygonPoints.length >= 3"
                    x-on:click="finishPolygon(activeView)"
                >{{ __('filament-image-annotation::annotation.tools.finish_polygon') }}</button>

                <button
                    type="button"
                    class="fia-btn"
                    x-on:click="undo"
                    x-bind:disabled="history.length === 0 && polygonPoints.length === 0"
                >{{ __('filament-image-annotation::annotation.tools.undo') }}</button>

                <button
                    type="button"
                    class="fia-btn"
                    x-on:click="redo"
                    x-bind:disabled="future.length === 0"
                >{{ __('filament-image-annotation::annotation.tools.redo') }}</button>

                @if ($field->allowsManualAdd())
                    <button
                        type="button"
                        class="fia-btn"
                        x-on:click="addManual"
                    >{{ __('filament-image-annotation::annotation.tools.manual_add') }}</button>
                @endif

                @if ($field->shouldShowAutoAnnotateButton())
                    <button
                        type="button"
                        class="fia-btn"
                        x-on:click="triggerAutoAnnotate"
                        x-bind:disabled="autoAnnotating"
                    >{{ $field->getAutoAnnotateButtonLabel() }}</button>
                @endif

                @if ($field->allowsClear())
                    <button
                        type="button"
                        class="fia-btn fia-btn-danger"
                        x-show="items.length > 0"
                        x-on:click="clearAll"
                    >{{ __('filament-image-annotation::annotation.tools.clear') }}</button>
                @endif
            </div>

            <p class="fia-hint" x-show="activeTool === 'rectangle' || activeTool === 'polygon'">
                <span x-show="activeTool === 'rectangle'">{{ __('filament-image-annotation::annotation.tools.hint_rectangle') }}</span>
                <span
                    x-show="activeTool === 'polygon'"
                    x-text="'{{ __('filament-image-annotation::annotation.tools.hint_polygon') }}' + (polygonPoints.length > 0 ? ' (' + polygonPoints.length + ' titik)' : '')"
                ></span>
            </p>
        @endif

        @foreach ($views as $key => $view)
            <div
                class="fia-stage"
                style="aspect-ratio: {{ $aspectRatio }};"
                x-show="activeView === '{{ $key }}'"
                x-bind:class="{ 'is-drawing': !readOnly && activeTool !== 'select', 'is-drawing-shape': !readOnly && (activeTool === 'rectangle' || activeTool === 'polygon') }"
                x-on:pointerdown="onPointerDown($event, '{{ $key }}')"
                x-on:pointermove="onPointerMove($event, '{{ $key }}')"
                x-on:pointerup="onPointerUp($event, '{{ $key }}')"
                x-on:pointercancel="onPointerCancel()"
                x-on:pointerleave="onPointerLeave()"
                x-on:dblclick="if (activeTool === 'polygon') finishPolygon('{{ $key }}')"
            >
                <div class="fia-stage-bg">
                    @if (filled($view['image_url'] ?? null))
                        <img src="{{ $view['image_url'] }}" alt="{{ $view['label'] }}" class="fia-stage-bg" draggable="false" />
                    @elseif (filled($view['svg'] ?? null))
                        {!! $view['svg'] !!}
                    @endif
                </div>

                <svg
                    class="fia-overlay"
                    viewBox="0 0 400 280"
                    preserveAspectRatio="none"
                    x-html="overlaySvg('{{ $key }}')"
                    x-on:pointerdown="onOverlayPointerDown($event)"
                ></svg>

                <div class="fia-pins">
                    <template x-for="item in lockedFor('{{ $key }}')" :key="'locked-pin-' + item.id">
                        <span
                            class="fia-pin is-locked"
                            x-show="item.position_x !== null && item.position_y !== null"
                            x-bind:style="'left:' + pct(item.position_x) + ';top:' + pct(item.position_y)"
                            x-on:click.stop="selectItem(item)"
                            x-bind:title="item.label || '{{ __('filament-image-annotation::annotation.panels.locked') }}'"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width:.75rem;height:.75rem;" aria-hidden="true">
                                <rect x="5" y="11" width="14" height="10" rx="2" />
                                <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                            </svg>
                        </span>
                    </template>

                    <template x-for="entry in itemsFor('{{ $key }}')" :key="'item-pin-' + entry.item.id">
                        <span
                            class="fia-pin"
                            x-show="entry.item.position_x !== null && entry.item.position_y !== null"
                            x-bind:class="{ 'is-selected': selectedId === entry.item.id, 'is-ai': entry.item.ai_suggested }"
                            x-bind:style="'left:' + pct(entry.item.position_x) + ';top:' + pct(entry.item.position_y) + ';background:' + (entry.item.color || '#e11d48')"
                            x-on:pointerdown.stop="selectItem(entry.item, $event)"
                            x-bind:title="entry.item.label || ('#' + (entry.index + 1))"
                            x-text="entry.index + 1"
                        ></span>
                    </template>

                    <template x-if="draft && draft.shape === 'pin' && draft.position_x !== null && (draft.view || null) === viewScope('{{ $key }}') && !items.some((i) => i.id === draft.id)">
                        <span
                            class="fia-pin is-pending"
                            x-bind:style="'left:' + pct(draft.position_x) + ';top:' + pct(draft.position_y)"
                        >+</span>
                    </template>
                </div>
            </div>
        @endforeach

        @if (! $readOnly && $field->hasAutoAnnotation() && ($field->allowsPhotoAutoAnnotate() || $field->allowsDictationAutoAnnotate()))
            <div class="fia-ai-bar">
                @if ($field->allowsPhotoAutoAnnotate())
                    <input
                        type="file"
                        accept="image/*"
                        capture="environment"
                        style="display:none"
                        x-ref="aiPhotoInput"
                        x-on:change="onPhotoSelected($event)"
                    />
                    <button
                        type="button"
                        class="fia-btn"
                        x-on:click="$refs.aiPhotoInput.click()"
                        x-bind:disabled="autoAnnotating"
                    >{{ __('filament-image-annotation::annotation.tools.photo_ai') }}</button>
                @endif

                @if ($field->allowsDictationAutoAnnotate())
                    <div class="fia-ai-dictation">
                        <input
                            type="text"
                            class="fia-input"
                            x-model="dictationText"
                            x-on:keydown.enter.prevent="submitDictation()"
                            placeholder="{{ __('filament-image-annotation::annotation.tools.dictation_placeholder') }}"
                        />
                        <button
                            type="button"
                            class="fia-btn"
                            x-show="voiceSupported"
                            x-on:click="toggleVoice()"
                            x-bind:class="listening ? 'is-active' : ''"
                            title="{{ __('filament-image-annotation::annotation.tools.voice_record') }}"
                        >🎤</button>
                        <button
                            type="button"
                            class="fia-btn fia-btn-primary"
                            x-on:click="submitDictation()"
                            x-bind:disabled="autoAnnotating || !dictationText.trim()"
                        >{{ __('filament-image-annotation::annotation.tools.dictate_ai') }}</button>
                    </div>
                @endif
            </div>
        @endif

        <p class="fia-row-meta" x-show="hoverNote" x-text="hoverNote"></p>

        <div class="fia-legend">
            <span class="fia-legend-item" x-show="locked.length > 0">
                <span class="fia-dot" style="background:#64748b"></span>
                {{ __('filament-image-annotation::annotation.panels.locked_items') }}
            </span>
            <span class="fia-legend-item">
                <span class="fia-dot" style="background:#e11d48"></span>
                {{ __('filament-image-annotation::annotation.panels.labels') }}
            </span>
        </div>

        @if (! $readOnly)
            <div class="fia-editor" x-show="draft" x-ref="editor">
                <p class="fia-panel-title">{{ __('filament-image-annotation::annotation.panels.label_details') }}</p>

                <div class="fia-editor-grid">
                    <label class="fia-field">
                        {{ __('filament-image-annotation::annotation.panels.label') }}
                        @if ($labelOptions !== [])
                            <select class="fia-select" x-model="draft.label">
                                <option value="">—</option>
                                @foreach ($labelOptions as $optKey => $optLabel)
                                    <option value="{{ $optLabel }}">{{ $optLabel }}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="text" class="fia-input" maxlength="120" x-model="draft.label" />
                        @endif
                    </label>

                    @foreach ($metadataFields as $metaField)
                        @php($fieldName = (string) ($metaField['name'] ?? ''))
                        <label class="fia-field">
                            {{ $metaField['label'] ?? $fieldName }}
                            @if (($metaField['type'] ?? 'text') === 'select')
                                <select class="fia-select" x-model="draft.metadata['{{ $fieldName }}']">
                                    @foreach ($metaField['options'] ?? [] as $optVal => $optText)
                                        <option value="{{ $optVal }}">{{ $optText }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input type="text" class="fia-input" maxlength="255" x-model="draft.metadata['{{ $fieldName }}']" />
                            @endif
                        </label>
                    @endforeach

                    <div class="fia-field">
                        {{ __('filament-image-annotation::annotation.panels.color') }}
                        <div class="fia-swatches">
                            <template x-for="swatch in palette" :key="swatch">
                                <button
                                    type="button"
                                    class="fia-swatch"
                                    x-bind:style="'background:' + swatch"
                                    x-bind:class="draft?.color === swatch ? 'is-active' : ''"
                                    x-on:click="draft.color = swatch"
                                ></button>
                            </template>
                        </div>
                    </div>
                </div>

                @if ($entityOptions !== [])
                    <div class="fia-field">
                        {{ __('filament-image-annotation::annotation.panels.entity') }}
                        <template x-if="draft?.entity_id">
                            <span class="fia-chip">
                                <span x-text="draft.entity_label"></span>
                                <button type="button" class="fia-link-btn is-danger" x-on:click="unlinkEntity">×</button>
                            </span>
                        </template>
                        <template x-if="!draft?.entity_id">
                            <div>
                                <input
                                    type="text"
                                    class="fia-input"
                                    x-model="entityQuery"
                                    placeholder="{{ __('filament-image-annotation::annotation.panels.search_entity') }}"
                                />
                                <div class="fia-toolbar" style="margin-top:.375rem;">
                                    <template x-for="ent in filteredEntities" :key="ent.entity_type + '-' + ent.entity_id">
                                        <button
                                            type="button"
                                            class="fia-btn"
                                            x-on:click="linkEntity(ent)"
                                            x-text="ent.group + ': ' + ent.entity_label"
                                        ></button>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                @endif

                <p class="fia-error" x-show="message" x-text="message"></p>

                <div class="fia-toolbar">
                    <button type="button" class="fia-btn fia-btn-primary" x-on:click="saveDraft">{{ __('filament-image-annotation::annotation.panels.save') }}</button>
                    <button type="button" class="fia-btn" x-on:click="cancelDraft">{{ __('filament-image-annotation::annotation.panels.cancel') }}</button>
                </div>
            </div>

            <div class="fia-panels" x-show="items.length > 0 || locked.length > 0">
                <div class="fia-panel" x-show="items.length > 0">
                    <p class="fia-panel-title">{{ __('filament-image-annotation::annotation.panels.labels') }}</p>
                    <template x-for="(item, idx) in items" :key="'list-' + item.id">
                        <div class="fia-row" x-bind:class="selectedId === item.id ? 'is-selected' : ''">
                            <span class="fia-badge" x-bind:style="'background:' + (item.color || '#e11d48')" x-text="idx + 1"></span>
                            <div class="fia-row-body" x-on:click="selectItem(item)" style="cursor:pointer;">
                                <span class="fia-row-title" x-text="item.label || ('#' + (idx + 1))"></span>
                                <span class="fia-row-meta" x-text="(item.ai_suggested ? '{{ __('filament-image-annotation::annotation.panels.ai_suggested') }} · ' : '') + (item.metadata?.note || item.entity_label || item.shape)"></span>
                            </div>
                            <button type="button" class="fia-link-btn" x-show="item.ai_suggested" x-on:click="acceptSuggestion(item.id)">{{ __('filament-image-annotation::annotation.panels.accept') }}</button>
                            <button type="button" class="fia-link-btn" x-on:click="selectItem(item)">{{ __('filament-image-annotation::annotation.panels.edit') }}</button>
                            <button type="button" class="fia-link-btn is-danger" x-on:click="removeItem(item.id)">{{ __('filament-image-annotation::annotation.panels.remove') }}</button>
                        </div>
                    </template>
                </div>

                <div class="fia-panel" x-show="locked.length > 0">
                    <p class="fia-panel-title">{{ __('filament-image-annotation::annotation.panels.locked_items') }}</p>
                    <template x-for="(item, idx) in locked" :key="'locked-list-' + item.id">
                        <div class="fia-row">
                            <span class="fia-badge" style="background:#64748b;">•</span>
                            <div class="fia-row-body">
                                <span class="fia-row-title" x-text="item.label || '{{ __('filament-image-annotation::annotation.panels.locked') }}'"></span>
                                <span class="fia-row-meta" x-text="item.metadata?.note || item.shape"></span>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        @endif
    </div>
</x-dynamic-component>
