import '../css/filament-image-annotation.css';

export default function filamentImageAnnotation(config) {
    return {
        state: config.state,
        locked: Array.isArray(config.locked) ? config.locked : [],
        views: config.views || {},
        palette: Array.isArray(config.palette) && config.palette.length > 0
            ? config.palette
            : ['#e11d48', '#d97706', '#0369a1', '#059669', '#7c3aed'],
        tools: Array.isArray(config.tools) ? config.tools : ['select', 'pin', 'rectangle', 'polygon'],
        metadataFields: Array.isArray(config.metadataFields) ? config.metadataFields : [],
        labelOptions: config.labelOptions || {},
        entityOptions: Array.isArray(config.entityOptions) ? config.entityOptions : [],
        preventDuplicateBy: Array.isArray(config.preventDuplicateBy) ? config.preventDuplicateBy : [],
        readOnly: Boolean(config.readOnly),
        multiple: config.multiple !== false,
        allowManualAdd: Boolean(config.allowManualAdd),
        enableClear: config.enableClear !== false,
        autoAnnotateOnLoad: Boolean(config.autoAnnotateOnLoad),
        activeView: Object.keys(config.views || {})[0] || 'default',
        activeTool: config.readOnly ? 'select' : (config.defaultTool || 'pin'),
        selectedId: null,
        draft: null,
        polygonPoints: [],
        polygonPart: null,
        hoverPoint: null,
        drawingRect: null,
        dragging: null,
        history: [],
        future: [],
        message: '',
        hoverNote: '',
        entityQuery: '',
        autoAnnotating: false,
        dictationText: '',
        listening: false,
        recognition: null,

        get voiceSupported() {
            return typeof window !== 'undefined'
                && Boolean(window.SpeechRecognition || window.webkitSpeechRecognition);
        },

        init() {
            if (!Array.isArray(this.state)) {
                this.state = [];
            }

            window.addEventListener('filament-image-annotation-view', (event) => {
                const detail = event.detail || {};

                if (detail.key === config.componentKey && detail.view && this.views[detail.view]) {
                    this.activeView = detail.view;
                }
            });

            if (this.autoAnnotateOnLoad && !this.readOnly && this.state.length === 0) {
                this.$nextTick(() => this.triggerAutoAnnotate({ mode: 'canvas' }));
            }
        },

        get items() {
            return Array.isArray(this.state) ? this.state : [];
        },

        get viewKeys() {
            return Object.keys(this.views);
        },

        get hasMultipleViews() {
            return this.viewKeys.length > 1;
        },

        viewScope(viewKey) {
            return viewKey === 'default' ? null : viewKey;
        },

        itemsFor(viewKey) {
            const scope = this.viewScope(viewKey);

            return this.items
                .map((item, index) => ({ item, index }))
                .filter((entry) => (entry.item.view || null) === scope || (scope === 'front' && !entry.item.view));
        },

        lockedFor(viewKey) {
            const scope = this.viewScope(viewKey);

            return this.locked.filter((item) => (item.view || null) === scope || (scope === 'front' && !item.view));
        },

        countFor(viewKey) {
            return this.itemsFor(viewKey).length + this.lockedFor(viewKey).length;
        },

        get labelGroups() {
            const map = new Map();

            this.items.forEach((item, index) => {
                const key = (item.label || '').trim() || '(Tanpa label)';

                if (!map.has(key)) {
                    map.set(key, {
                        label: key,
                        color: item.color || this.palette[0],
                        count: 0,
                        firstId: item.id || String(index),
                    });
                }

                map.get(key).count += 1;
            });

            return Array.from(map.values());
        },

        get filteredEntities() {
            const q = this.entityQuery.trim().toLowerCase();

            if (!q) {
                return this.entityOptions.slice(0, 12);
            }

            return this.entityOptions
                .filter((opt) => (opt.entity_label || '').toLowerCase().includes(q)
                    || (opt.group || '').toLowerCase().includes(q))
                .slice(0, 12);
        },

        pct(value) {
            const n = Math.max(0, Number(value));

            return (n > 1 ? Math.min(100, n) : Math.min(1, n) * 100) + '%';
        },

        svgPoint(event, el) {
            const rect = el.getBoundingClientRect();
            const x = Math.round(Math.min(1, Math.max(0, (event.clientX - rect.left) / rect.width)) * 10000) / 10000;
            const y = Math.round(Math.min(1, Math.max(0, (event.clientY - rect.top) / rect.height)) * 10000) / 10000;

            return { x, y };
        },

        colorForLabel(label) {
            const trimmed = (label || '').trim().toLowerCase();

            if (!trimmed) {
                return this.palette[0];
            }

            let hash = 0;

            for (let i = 0; i < trimmed.length; i++) {
                hash = (hash * 31 + trimmed.charCodeAt(i)) | 0;
            }

            return this.palette[Math.abs(hash) % this.palette.length];
        },

        pushHistory() {
            this.history.push(JSON.stringify(this.items));

            if (this.history.length > 30) {
                this.history.shift();
            }

            this.future = [];
        },

        commit(nextItems) {
            this.pushHistory();
            this.state = nextItems;
        },

        undo() {
            if (this.polygonPoints.length > 0) {
                this.polygonPoints = this.polygonPoints.slice(0, -1);

                if (this.polygonPoints.length === 0) {
                    this.polygonPart = null;
                }

                return;
            }

            if (this.history.length === 0) {
                return;
            }

            this.future.push(JSON.stringify(this.items));
            this.state = JSON.parse(this.history.pop());
            this.cancelDraft();
        },

        redo() {
            if (this.future.length === 0) {
                return;
            }

            this.history.push(JSON.stringify(this.items));
            this.state = JSON.parse(this.future.pop());
            this.cancelDraft();
        },

        setTool(tool) {
            this.activeTool = tool;
            this.polygonPoints = [];
            this.polygonPart = null;
            this.hoverPoint = null;
            this.drawingRect = null;
            this.message = '';
            this.hoverNote = '';
        },

        onOverlayPointerDown(event) {
            if (!this.readOnly && (this.activeTool === 'rectangle' || this.activeTool === 'polygon')) {
                return;
            }

            const itemEl = event.target.closest('[data-item-id]');

            if (itemEl) {
                const id = itemEl.getAttribute('data-item-id');
                const found = this.items.find((i) => String(i.id) === String(id));

                if (found) {
                    event.stopPropagation();
                    this.selectItem(found, event);
                }

                return;
            }

            const lockedEl = event.target.closest('[data-locked-id]');

            if (lockedEl) {
                const id = lockedEl.getAttribute('data-locked-id');
                const found = this.locked.find((i) => String(i.id) === String(id));

                if (found) {
                    event.stopPropagation();
                    this.selectItem(found, event);
                }
            }
        },

        onPointerDown(event, viewKey) {
            if (this.readOnly) {
                return;
            }

            if (event.pointerType === 'mouse' && event.button !== 0) {
                return;
            }

            const stage = event.currentTarget;
            const { x, y } = this.svgPoint(event, stage);
            const part = event.target.closest('[data-part]')?.getAttribute('data-part') || null;

            if (this.activeTool === 'rectangle') {
                event.preventDefault();

                try {
                    stage.setPointerCapture?.(event.pointerId);
                } catch {
                    // Ignore if pointer capture is unsupported.
                }

                this.hoverNote = '';
                this.drawingRect = {
                    startX: x,
                    startY: y,
                    x,
                    y,
                    width: 0,
                    height: 0,
                    part,
                    viewKey,
                    pointerId: event.pointerId,
                };

                return;
            }

            if (this.activeTool === 'polygon') {
                event.preventDefault();

                if (this.polygonPoints.length >= 3) {
                    const first = this.polygonPoints[0];
                    const dist = Math.hypot(x - first[0], y - first[1]);

                    if (dist < 0.045) {
                        this.finishPolygon(viewKey, this.polygonPart || part);

                        return;
                    }
                }

                if (this.polygonPoints.length > 0) {
                    const last = this.polygonPoints[this.polygonPoints.length - 1];

                    if (Math.hypot(x - last[0], y - last[1]) < 0.008) {
                        return;
                    }
                }

                if (this.polygonPoints.length === 0) {
                    this.polygonPart = part;
                }

                this.polygonPoints = [...this.polygonPoints, [x, y]];

                return;
            }

            if (this.activeTool === 'pin') {
                const metadata = {};

                if (part) {
                    metadata.part = part;
                }

                this.openDraft({
                    id: crypto.randomUUID ? crypto.randomUUID() : 'ann-' + Date.now(),
                    shape: 'pin',
                    label: this.labelOptions[part] || (part ? part.replace(/_/g, ' ') : ''),
                    color: this.colorForLabel(part || ''),
                    view: this.viewScope(viewKey),
                    position_x: x,
                    position_y: y,
                    geometry: { shape: 'pin', x, y },
                    metadata,
                    entity_type: null,
                    entity_id: null,
                    entity_label: null,
                    entity_url: null,
                    locked: false,
                    ai_suggested: false,
                    confidence: null,
                });
            }
        },

        onPointerMove(event, viewKey) {
            if (this.drawingRect) {
                const { x, y } = this.svgPoint(event, event.currentTarget);
                const r = this.drawingRect;
                this.drawingRect = {
                    ...r,
                    x: Math.round(Math.min(r.startX, x) * 10000) / 10000,
                    y: Math.round(Math.min(r.startY, y) * 10000) / 10000,
                    width: Math.round(Math.abs(x - r.startX) * 10000) / 10000,
                    height: Math.round(Math.abs(y - r.startY) * 10000) / 10000,
                };

                return;
            }

            if (this.activeTool === 'polygon' && this.polygonPoints.length > 0 && !this.readOnly) {
                const { x, y } = this.svgPoint(event, event.currentTarget);
                this.hoverPoint = { viewKey, x, y };
            }

            if (this.dragging && !this.readOnly) {
                const { x, y } = this.svgPoint(event, event.currentTarget);
                const index = this.items.findIndex((i) => i.id === this.dragging.id);

                if (index === -1) {
                    return;
                }

                const copy = [...this.items];
                const item = { ...copy[index] };

                if (item.shape === 'rectangle' && item.geometry) {
                    const w = Number(item.geometry.width || 0.1);
                    const h = Number(item.geometry.height || 0.1);
                    const nx = Math.min(1 - w, Math.max(0, Math.round((x - this.dragging.offsetX) * 10000) / 10000));
                    const ny = Math.min(1 - h, Math.max(0, Math.round((y - this.dragging.offsetY) * 10000) / 10000));
                    item.geometry = { ...item.geometry, x: nx, y: ny };
                    item.position_x = Math.round((nx + w / 2) * 10000) / 10000;
                    item.position_y = Math.round((ny + h / 2) * 10000) / 10000;
                } else if (item.shape === 'pin') {
                    item.position_x = x;
                    item.position_y = y;
                    item.geometry = { shape: 'pin', x, y };
                }

                copy[index] = item;
                this.state = copy;
            }
        },

        onPointerUp(event, viewKey) {
            if (this.dragging) {
                this.dragging = null;

                return;
            }

            if (!this.drawingRect) {
                return;
            }

            const rect = this.drawingRect;

            if (rect.pointerId !== undefined) {
                try {
                    event.currentTarget.releasePointerCapture?.(rect.pointerId);
                } catch {
                    // Ignore if pointer capture is already released.
                }
            }

            this.drawingRect = null;

            if (rect.width < 0.015 || rect.height < 0.015) {
                this.hoverNote = config.rectangleTooSmallMessage || 'Kotak terlalu kecil. Klik lalu seret pada gambar untuk membuat kotak.';

                return;
            }

            const metadata = {};

            if (rect.part) {
                metadata.part = rect.part;
            }

            const cx = Math.round((rect.x + rect.width / 2) * 10000) / 10000;
            const cy = Math.round((rect.y + rect.height / 2) * 10000) / 10000;

            this.openDraft({
                id: crypto.randomUUID ? crypto.randomUUID() : 'ann-' + Date.now(),
                shape: 'rectangle',
                label: this.labelOptions[rect.part] || '',
                color: this.colorForLabel(rect.part || ''),
                view: this.viewScope(viewKey),
                position_x: cx,
                position_y: cy,
                geometry: {
                    shape: 'rectangle',
                    x: rect.x,
                    y: rect.y,
                    width: rect.width,
                    height: rect.height,
                },
                metadata,
                entity_type: null,
                entity_id: null,
                entity_label: null,
                entity_url: null,
                locked: false,
                ai_suggested: false,
                confidence: null,
            });
        },

        onPointerCancel() {
            this.drawingRect = null;
            this.dragging = null;
            this.hoverPoint = null;
        },

        onPointerLeave() {
            if (!this.drawingRect && !this.dragging) {
                this.hoverPoint = null;
            }
        },

        finishPolygon(viewKey, part = null) {
            if (this.polygonPoints.length < 3) {
                this.polygonPoints = [];
                this.polygonPart = null;
                this.hoverPoint = null;

                return;
            }

            const resolvedPart = part || this.polygonPart || null;
            const pts = this.polygonPoints;
            this.polygonPoints = [];
            this.polygonPart = null;
            this.hoverPoint = null;

            const cx = Math.round((pts.reduce((s, p) => s + p[0], 0) / pts.length) * 10000) / 10000;
            const cy = Math.round((pts.reduce((s, p) => s + p[1], 0) / pts.length) * 10000) / 10000;
            const metadata = {};

            if (resolvedPart) {
                metadata.part = resolvedPart;
            }

            this.openDraft({
                id: crypto.randomUUID ? crypto.randomUUID() : 'ann-' + Date.now(),
                shape: 'polygon',
                label: this.labelOptions[resolvedPart] || '',
                color: this.colorForLabel(resolvedPart || ''),
                view: this.viewScope(viewKey),
                position_x: cx,
                position_y: cy,
                geometry: { shape: 'polygon', points: pts },
                metadata,
                entity_type: null,
                entity_id: null,
                entity_label: null,
                entity_url: null,
                locked: false,
                ai_suggested: false,
                confidence: null,
            });
        },

        addManual() {
            const firstMetadata = {};

            this.metadataFields.forEach((field) => {
                if (field.default !== undefined) {
                    firstMetadata[field.name] = field.default;
                }
            });

            this.openDraft({
                id: crypto.randomUUID ? crypto.randomUUID() : 'ann-' + Date.now(),
                shape: 'pin',
                label: '',
                color: this.palette[0],
                view: this.viewScope(this.activeView),
                position_x: null,
                position_y: null,
                geometry: null,
                metadata: firstMetadata,
                entity_type: null,
                entity_id: null,
                entity_label: null,
                entity_url: null,
                locked: false,
                ai_suggested: false,
                confidence: null,
            });
        },

        selectItem(item, event = null) {
            if (this.readOnly) {
                if (item.entity_url) {
                    window.location.assign(item.entity_url);
                } else {
                    this.hoverNote = item.label || '';
                }

                return;
            }

            if (item.locked) {
                this.hoverNote = (item.label || 'Terkunci') + (item.metadata?.note ? ': ' + item.metadata.note : '');

                return;
            }

            if (event && this.activeTool === 'select' && item.shape !== 'polygon' && item.position_x !== null) {
                const stage = event.currentTarget.closest('.fia-stage');

                if (stage) {
                    const { x, y } = this.svgPoint(event, stage);
                    this.pushHistory();
                    this.dragging = {
                        id: item.id,
                        offsetX: item.shape === 'rectangle' && item.geometry ? x - Number(item.geometry.x || 0) : 0,
                        offsetY: item.shape === 'rectangle' && item.geometry ? y - Number(item.geometry.y || 0) : 0,
                    };
                }
            }

            this.openDraft(JSON.parse(JSON.stringify(item)));
        },

        selectByLabel(label) {
            const found = this.items.find((item) => ((item.label || '').trim() || '(Tanpa label)') === label);

            if (found) {
                if (found.view && this.views[found.view]) {
                    this.activeView = found.view;
                }

                this.selectItem(found);
            }
        },

        openDraft(item) {
            const metadata = { ...(item.metadata || {}) };

            this.metadataFields.forEach((field) => {
                if (metadata[field.name] === undefined && field.default !== undefined) {
                    metadata[field.name] = field.default;
                }
            });

            this.selectedId = item.id;
            this.draft = { ...item, metadata };
            this.message = '';
            this.$nextTick(() => this.$refs.editor?.scrollIntoView({ behavior: 'smooth', block: 'nearest' }));
        },

        readPath(obj, path) {
            return path.split('.').reduce((acc, key) => (acc && acc[key] !== undefined ? acc[key] : null), obj);
        },

        isDuplicate(candidate) {
            if (this.preventDuplicateBy.length === 0) {
                return false;
            }

            const matches = (other) => this.preventDuplicateBy.every(
                (path) => (this.readPath(other, path) ?? null) === (this.readPath(candidate, path) ?? null),
            );

            return this.locked.some(matches)
                || this.items.some((other) => other.id !== candidate.id && matches(other));
        },

        saveDraft() {
            if (!this.draft) {
                return;
            }

            const candidate = JSON.parse(JSON.stringify(this.draft));
            candidate.ai_suggested = false;

            if (!candidate.label && candidate.metadata?.part && this.labelOptions[candidate.metadata.part]) {
                candidate.label = this.labelOptions[candidate.metadata.part];
            }

            if (this.isDuplicate(candidate)) {
                this.message = config.duplicateMessage || 'Kombinasi ini sudah tercatat.';

                return;
            }

            const exists = this.items.some((item) => item.id === candidate.id);
            let next;

            if (!this.multiple) {
                next = [candidate];
            } else if (exists) {
                next = this.items.map((item) => (item.id === candidate.id ? candidate : item));
            } else {
                next = [...this.items, candidate];
            }

            this.commit(next);
            this.cancelDraft();
        },

        acceptSuggestion(id) {
            this.commit(this.items.map((item) => (item.id === id ? { ...item, ai_suggested: false } : item)));
        },

        removeItem(id) {
            this.commit(this.items.filter((item) => item.id !== id));

            if (this.selectedId === id) {
                this.cancelDraft();
            }
        },

        clearAll() {
            if (this.items.length === 0) {
                return;
            }

            this.commit([]);
            this.cancelDraft();
        },

        renameLabel(oldLabel, newLabel) {
            const trimmed = (newLabel || '').trim();

            if (!trimmed) {
                return;
            }

            this.commit(this.items.map((item) => (((item.label || '').trim() || '(Tanpa label)') === oldLabel
                ? { ...item, label: trimmed }
                : item)));
        },

        linkEntity(entity) {
            if (!this.draft) {
                return;
            }

            this.draft.entity_type = entity.entity_type;
            this.draft.entity_id = entity.entity_id;
            this.draft.entity_label = entity.entity_label;
            this.draft.entity_url = entity.entity_url;

            if (!this.draft.label) {
                this.draft.label = entity.entity_label;
                this.draft.color = this.colorForLabel(entity.entity_label);
            }

            this.entityQuery = '';
        },

        unlinkEntity() {
            if (!this.draft) {
                return;
            }

            this.draft.entity_type = null;
            this.draft.entity_id = null;
            this.draft.entity_label = null;
            this.draft.entity_url = null;
        },

        cancelDraft() {
            this.draft = null;
            this.selectedId = null;
            this.message = '';
        },

        escapeAttr(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        },

        overlaySvg(viewKey) {
            const parts = [];
            const scope = this.viewScope(viewKey);

            for (const item of this.lockedFor(viewKey)) {
                if (item.shape === 'rectangle' && item.geometry) {
                    const x = Number(item.geometry.x || 0) * 400;
                    const y = Number(item.geometry.y || 0) * 280;
                    const w = Number(item.geometry.width || 0.1) * 400;
                    const h = Number(item.geometry.height || 0.1) * 280;
                    parts.push(
                        `<g class="fia-overlay-shape" data-locked-id="${this.escapeAttr(item.id)}">`
                        + `<rect x="${x}" y="${y}" width="${w}" height="${h}" fill="#64748b" fill-opacity="0.18" stroke="#64748b" stroke-width="2" rx="3" />`
                        + `</g>`,
                    );
                } else if (item.shape === 'polygon' && item.geometry && Array.isArray(item.geometry.points) && item.geometry.points.length >= 3) {
                    const pts = this.polygonSvgPoints(item.geometry.points);
                    parts.push(
                        `<g class="fia-overlay-shape" data-locked-id="${this.escapeAttr(item.id)}">`
                        + `<polygon points="${this.escapeAttr(pts)}" fill="#64748b" fill-opacity="0.2" stroke="#64748b" stroke-width="2" />`
                        + `</g>`,
                    );
                }
            }

            for (const entry of this.itemsFor(viewKey)) {
                const item = entry.item;
                const color = this.escapeAttr(item.color || '#e11d48');
                const isSelected = this.selectedId === item.id;
                const strokeWidth = isSelected ? '3' : '2';
                const fillOpacity = isSelected ? '0.3' : '0.22';
                const dash = item.ai_suggested ? ' stroke-dasharray="5 3"' : '';

                if (item.shape === 'rectangle' && item.geometry) {
                    const x = Number(item.geometry.x || 0) * 400;
                    const y = Number(item.geometry.y || 0) * 280;
                    const w = Number(item.geometry.width || 0.1) * 400;
                    const h = Number(item.geometry.height || 0.1) * 280;
                    parts.push(
                        `<g class="fia-overlay-shape" data-item-id="${this.escapeAttr(item.id)}">`
                        + `<rect x="${x}" y="${y}" width="${w}" height="${h}" fill="${color}" fill-opacity="${fillOpacity}" stroke="${color}" stroke-width="${strokeWidth}"${dash} rx="3" />`
                        + `</g>`,
                    );
                } else if (item.shape === 'polygon' && item.geometry && Array.isArray(item.geometry.points) && item.geometry.points.length >= 3) {
                    const pts = this.polygonSvgPoints(item.geometry.points);
                    parts.push(
                        `<g class="fia-overlay-shape" data-item-id="${this.escapeAttr(item.id)}">`
                        + `<polygon points="${this.escapeAttr(pts)}" fill="${color}" fill-opacity="${fillOpacity}" stroke="${color}" stroke-width="${strokeWidth}"${dash} />`
                        + `</g>`,
                    );
                }
            }

            if (
                this.draft
                && !this.items.some((i) => i.id === this.draft.id)
                && ((this.draft.view || null) === scope || (scope === 'front' && !this.draft.view))
            ) {
                if (this.draft.shape === 'rectangle' && this.draft.geometry) {
                    const x = Number(this.draft.geometry.x || 0) * 400;
                    const y = Number(this.draft.geometry.y || 0) * 280;
                    const w = Number(this.draft.geometry.width || 0.1) * 400;
                    const h = Number(this.draft.geometry.height || 0.1) * 280;
                    parts.push(
                        `<rect x="${x}" y="${y}" width="${w}" height="${h}" fill="#f59e0b" fill-opacity="0.22" stroke="#f59e0b" stroke-width="2.5" stroke-dasharray="5 3" rx="3" />`,
                    );
                } else if (this.draft.shape === 'polygon' && Array.isArray(this.draft.geometry?.points) && this.draft.geometry.points.length >= 3) {
                    const pts = this.polygonSvgPoints(this.draft.geometry.points);
                    parts.push(
                        `<polygon points="${this.escapeAttr(pts)}" fill="#f59e0b" fill-opacity="0.22" stroke="#f59e0b" stroke-width="2.5" stroke-dasharray="5 3" />`,
                    );
                }
            }

            if (this.drawingRect && this.drawingRect.viewKey === viewKey) {
                const x = this.drawingRect.x * 400;
                const y = this.drawingRect.y * 280;
                const w = this.drawingRect.width * 400;
                const h = this.drawingRect.height * 280;
                parts.push(
                    `<rect x="${x}" y="${y}" width="${w}" height="${h}" fill="#0369a1" fill-opacity="0.2" stroke="#0369a1" stroke-width="2" stroke-dasharray="4 3" rx="2" />`,
                );
            }

            if (this.activeTool === 'polygon' && this.activeView === viewKey && this.polygonPoints.length > 0) {
                const previewPts = this.hoverPoint && this.hoverPoint.viewKey === viewKey
                    ? [...this.polygonPoints, [this.hoverPoint.x, this.hoverPoint.y]]
                    : this.polygonPoints;

                if (this.polygonPoints.length >= 3) {
                    parts.push(
                        `<polygon points="${this.escapeAttr(this.polygonSvgPoints(this.polygonPoints))}" fill="#0369a1" fill-opacity="0.1" stroke="none" />`,
                    );
                }

                parts.push(
                    `<polyline points="${this.escapeAttr(this.polygonSvgPoints(previewPts))}" fill="none" stroke="#0369a1" stroke-width="2" stroke-dasharray="4 3" />`,
                );

                this.polygonPoints.forEach((pt, idx) => {
                    const cx = Math.round(Number(pt[0]) * 40000) / 100;
                    const cy = Math.round(Number(pt[1]) * 28000) / 100;
                    const isFirstClosable = idx === 0 && this.polygonPoints.length >= 3;
                    const radius = isFirstClosable ? 6.5 : 4.5;
                    const fill = isFirstClosable ? '#f59e0b' : '#ffffff';
                    parts.push(
                        `<circle cx="${cx}" cy="${cy}" r="${radius}" fill="${fill}" stroke="#0369a1" stroke-width="2" />`,
                    );
                });
            }

            return parts.join('');
        },

        polygonSvgPoints(points) {
            if (!Array.isArray(points)) {
                return '';
            }

            return points
                .map((p) => (Math.round(Number(p[0]) * 40000) / 100) + ',' + (Math.round(Number(p[1]) * 28000) / 100))
                .join(' ');
        },

        async onPhotoSelected(event) {
            const file = event.target?.files?.[0];

            if (!file) {
                return;
            }

            try {
                const { base64, mime } = await this.resizePhoto(file);
                await this.triggerAutoAnnotate({
                    mode: 'photo',
                    photo_base64: base64,
                    photo_mime: mime,
                });
            } finally {
                if (event.target) {
                    event.target.value = '';
                }
            }
        },

        resizePhoto(file) {
            return new Promise((resolve, reject) => {
                const reader = new FileReader();

                reader.onload = () => {
                    const img = new Image();

                    img.onload = () => {
                        const maxSide = 1280;
                        const scale = Math.min(1, maxSide / Math.max(img.width || 1, img.height || 1));
                        const canvas = document.createElement('canvas');
                        canvas.width = Math.max(1, Math.round((img.width || 1) * scale));
                        canvas.height = Math.max(1, Math.round((img.height || 1) * scale));
                        const ctx = canvas.getContext('2d');

                        if (!ctx) {
                            reject(new Error('Canvas tidak tersedia.'));

                            return;
                        }

                        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                        const dataUrl = canvas.toDataURL('image/jpeg', 0.82);
                        const base64 = dataUrl.includes(',') ? dataUrl.split(',')[1] : dataUrl;

                        resolve({ base64, mime: 'image/jpeg' });
                    };

                    img.onerror = () => reject(new Error('Gagal membaca foto.'));
                    img.src = String(reader.result || '');
                };

                reader.onerror = () => reject(new Error('Gagal membuka file foto.'));
                reader.readAsDataURL(file);
            });
        },

        toggleVoice() {
            if (!this.voiceSupported) {
                return;
            }

            if (this.listening && this.recognition) {
                this.recognition.stop();
                this.listening = false;

                return;
            }

            const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
            const rec = new SpeechRec();
            rec.lang = 'id-ID';
            rec.interimResults = false;
            rec.maxAlternatives = 1;

            rec.onresult = (event) => {
                const transcript = event.results?.[0]?.[0]?.transcript || '';

                if (transcript) {
                    this.dictationText = this.dictationText
                        ? `${this.dictationText} ${transcript}`
                        : transcript;
                }
            };

            rec.onend = () => {
                this.listening = false;
            };

            rec.onerror = () => {
                this.listening = false;
            };

            this.recognition = rec;
            this.listening = true;
            rec.start();
        },

        async submitDictation() {
            const text = (this.dictationText || '').trim();

            if (!text) {
                return;
            }

            await this.triggerAutoAnnotate({
                mode: 'dictation',
                dictation: text,
            });
            this.dictationText = '';
        },

        async triggerAutoAnnotate(extra = {}) {
            if (this.autoAnnotating || !config.autoAnnotateAction) {
                return;
            }

            this.autoAnnotating = true;

            try {
                await this.$wire.mountAction('autoAnnotate', {
                    view: this.activeView,
                    ...extra,
                }, {
                    schemaComponent: config.componentKey,
                });
            } finally {
                this.autoAnnotating = false;
            }
        },
    };
}
