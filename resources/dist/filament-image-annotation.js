// resources/js/index.js
function e(e) {
	return {
		state: e.state,
		locked: Array.isArray(e.locked) ? e.locked : [],
		views: e.views || {},
		palette: Array.isArray(e.palette) && e.palette.length > 0 ? e.palette : [
			"#e11d48",
			"#d97706",
			"#0369a1",
			"#059669",
			"#7c3aed"
		],
		tools: Array.isArray(e.tools) ? e.tools : [
			"select",
			"pin",
			"rectangle",
			"polygon"
		],
		metadataFields: Array.isArray(e.metadataFields) ? e.metadataFields : [],
		labelOptions: e.labelOptions || {},
		entityOptions: Array.isArray(e.entityOptions) ? e.entityOptions : [],
		preventDuplicateBy: Array.isArray(e.preventDuplicateBy) ? e.preventDuplicateBy : [],
		readOnly: !!e.readOnly,
		multiple: e.multiple !== !1,
		allowManualAdd: !!e.allowManualAdd,
		enableClear: e.enableClear !== !1,
		autoAnnotateOnLoad: !!e.autoAnnotateOnLoad,
		activeView: Object.keys(e.views || {})[0] || "default",
		activeTool: e.readOnly ? "select" : e.defaultTool || "pin",
		selectedId: null,
		draft: null,
		polygonPoints: [],
		polygonPart: null,
		hoverPoint: null,
		drawingRect: null,
		dragging: null,
		history: [],
		future: [],
		message: "",
		hoverNote: "",
		entityQuery: "",
		autoAnnotating: !1,
		dictationText: "",
		listening: !1,
		recognition: null,
		get voiceSupported() {
			return typeof window < "u" && !!(window.SpeechRecognition || window.webkitSpeechRecognition);
		},
		init() {
			Array.isArray(this.state) || (this.state = []), window.addEventListener("filament-image-annotation-view", (t) => {
				let n = t.detail || {};
				n.key === e.componentKey && n.view && this.views[n.view] && (this.activeView = n.view);
			}), this.autoAnnotateOnLoad && !this.readOnly && this.state.length === 0 && this.$nextTick(() => this.triggerAutoAnnotate({ mode: "canvas" }));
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
		viewScope(e) {
			return e === "default" ? null : e;
		},
		itemsFor(e) {
			let t = this.viewScope(e);
			return this.items.map((e, t) => ({
				item: e,
				index: t
			})).filter((e) => (e.item.view || null) === t || t === "front" && !e.item.view);
		},
		lockedFor(e) {
			let t = this.viewScope(e);
			return this.locked.filter((e) => (e.view || null) === t || t === "front" && !e.view);
		},
		countFor(e) {
			return this.itemsFor(e).length + this.lockedFor(e).length;
		},
		get labelGroups() {
			let e = /* @__PURE__ */ new Map();
			return this.items.forEach((t, n) => {
				let r = (t.label || "").trim() || "(Tanpa label)";
				e.has(r) || e.set(r, {
					label: r,
					color: t.color || this.palette[0],
					count: 0,
					firstId: t.id || String(n)
				}), e.get(r).count += 1;
			}), Array.from(e.values());
		},
		get filteredEntities() {
			let e = this.entityQuery.trim().toLowerCase();
			return e ? this.entityOptions.filter((t) => (t.entity_label || "").toLowerCase().includes(e) || (t.group || "").toLowerCase().includes(e)).slice(0, 12) : this.entityOptions.slice(0, 12);
		},
		pct(e) {
			let t = Math.max(0, Number(e));
			return (t > 1 ? Math.min(100, t) : Math.min(1, t) * 100) + "%";
		},
		svgPoint(e, t) {
			let n = t.getBoundingClientRect();
			return {
				x: Math.round(Math.min(1, Math.max(0, (e.clientX - n.left) / n.width)) * 1e4) / 1e4,
				y: Math.round(Math.min(1, Math.max(0, (e.clientY - n.top) / n.height)) * 1e4) / 1e4
			};
		},
		colorForLabel(e) {
			let t = (e || "").trim().toLowerCase();
			if (!t) return this.palette[0];
			let n = 0;
			for (let e = 0; e < t.length; e++) n = n * 31 + t.charCodeAt(e) | 0;
			return this.palette[Math.abs(n) % this.palette.length];
		},
		pushHistory() {
			this.history.push(JSON.stringify(this.items)), this.history.length > 30 && this.history.shift(), this.future = [];
		},
		commit(e) {
			this.pushHistory(), this.state = e;
		},
		undo() {
			this.polygonPoints.length > 0 ? (this.polygonPoints = this.polygonPoints.slice(0, -1), this.polygonPoints.length === 0 && (this.polygonPart = null)) : this.history.length !== 0 && (this.future.push(JSON.stringify(this.items)), this.state = JSON.parse(this.history.pop()), this.cancelDraft());
		},
		redo() {
			this.future.length !== 0 && (this.history.push(JSON.stringify(this.items)), this.state = JSON.parse(this.future.pop()), this.cancelDraft());
		},
		setTool(e) {
			this.activeTool = e, this.polygonPoints = [], this.polygonPart = null, this.hoverPoint = null, this.drawingRect = null, this.message = "", this.hoverNote = "";
		},
		onOverlayPointerDown(e) {
			if (!this.readOnly && (this.activeTool === "rectangle" || this.activeTool === "polygon")) return;
			let t = e.target.closest("[data-item-id]");
			if (t) {
				let n = t.getAttribute("data-item-id"), r = this.items.find((e) => String(e.id) === String(n));
				r && (e.stopPropagation(), this.selectItem(r, e));
				return;
			}
			let n = e.target.closest("[data-locked-id]");
			if (n) {
				let t = n.getAttribute("data-locked-id"), r = this.locked.find((e) => String(e.id) === String(t));
				r && (e.stopPropagation(), this.selectItem(r, e));
			}
		},
		onPointerDown(e, t) {
			if (this.readOnly || e.pointerType === "mouse" && e.button !== 0) return;
			let n = e.currentTarget, { x: r, y: i } = this.svgPoint(e, n), a = e.target.closest("[data-part]")?.getAttribute("data-part") || null;
			if (this.activeTool === "rectangle") {
				e.preventDefault();
				try {
					n.setPointerCapture?.(e.pointerId);
				} catch {}
				this.hoverNote = "", this.drawingRect = {
					startX: r,
					startY: i,
					x: r,
					y: i,
					width: 0,
					height: 0,
					part: a,
					viewKey: t,
					pointerId: e.pointerId
				};
			} else if (this.activeTool === "polygon") {
				if (e.preventDefault(), this.polygonPoints.length >= 3) {
					let e = this.polygonPoints[0];
					if (Math.hypot(r - e[0], i - e[1]) < .045) {
						this.finishPolygon(t, this.polygonPart || a);
						return;
					}
				}
				if (this.polygonPoints.length > 0) {
					let e = this.polygonPoints[this.polygonPoints.length - 1];
					if (Math.hypot(r - e[0], i - e[1]) < .008) return;
				}
				this.polygonPoints.length === 0 && (this.polygonPart = a), this.polygonPoints = [...this.polygonPoints, [r, i]];
			} else if (this.activeTool === "pin") {
				let e = {};
				a && (e.part = a), this.openDraft({
					id: crypto.randomUUID ? crypto.randomUUID() : "ann-" + Date.now(),
					shape: "pin",
					label: this.labelOptions[a] || (a ? a.replace(/_/g, " ") : ""),
					color: this.colorForLabel(a || ""),
					view: this.viewScope(t),
					position_x: r,
					position_y: i,
					geometry: {
						shape: "pin",
						x: r,
						y: i
					},
					metadata: e,
					entity_type: null,
					entity_id: null,
					entity_label: null,
					entity_url: null,
					locked: !1,
					ai_suggested: !1,
					confidence: null
				});
			}
		},
		onPointerMove(e, t) {
			if (this.drawingRect) {
				let { x: t, y: n } = this.svgPoint(e, e.currentTarget), r = this.drawingRect;
				this.drawingRect = {
					...r,
					x: Math.round(Math.min(r.startX, t) * 1e4) / 1e4,
					y: Math.round(Math.min(r.startY, n) * 1e4) / 1e4,
					width: Math.round(Math.abs(t - r.startX) * 1e4) / 1e4,
					height: Math.round(Math.abs(n - r.startY) * 1e4) / 1e4
				};
			} else {
				if (this.activeTool === "polygon" && this.polygonPoints.length > 0 && !this.readOnly) {
					let { x: n, y: r } = this.svgPoint(e, e.currentTarget);
					this.hoverPoint = {
						viewKey: t,
						x: n,
						y: r
					};
				}
				if (this.dragging && !this.readOnly) {
					let { x: t, y: n } = this.svgPoint(e, e.currentTarget), r = this.items.findIndex((e) => e.id === this.dragging.id);
					if (r === -1) return;
					let i = [...this.items], a = { ...i[r] };
					if (a.shape === "rectangle" && a.geometry) {
						let e = Number(a.geometry.width || .1), r = Number(a.geometry.height || .1), i = Math.min(1 - e, Math.max(0, Math.round((t - this.dragging.offsetX) * 1e4) / 1e4)), o = Math.min(1 - r, Math.max(0, Math.round((n - this.dragging.offsetY) * 1e4) / 1e4));
						a.geometry = {
							...a.geometry,
							x: i,
							y: o
						}, a.position_x = Math.round((i + e / 2) * 1e4) / 1e4, a.position_y = Math.round((o + r / 2) * 1e4) / 1e4;
					} else a.shape === "pin" && (a.position_x = t, a.position_y = n, a.geometry = {
						shape: "pin",
						x: t,
						y: n
					});
					i[r] = a, this.state = i;
				}
			}
		},
		onPointerUp(t, n) {
			if (this.dragging) {
				this.dragging = null;
				return;
			}
			if (!this.drawingRect) return;
			let r = this.drawingRect;
			if (r.pointerId !== void 0) try {
				t.currentTarget.releasePointerCapture?.(r.pointerId);
			} catch {}
			if (this.drawingRect = null, r.width < .015 || r.height < .015) {
				this.hoverNote = e.rectangleTooSmallMessage || "Kotak terlalu kecil. Klik lalu seret pada gambar untuk membuat kotak.";
				return;
			}
			let i = {};
			r.part && (i.part = r.part);
			let a = Math.round((r.x + r.width / 2) * 1e4) / 1e4, o = Math.round((r.y + r.height / 2) * 1e4) / 1e4;
			this.openDraft({
				id: crypto.randomUUID ? crypto.randomUUID() : "ann-" + Date.now(),
				shape: "rectangle",
				label: this.labelOptions[r.part] || "",
				color: this.colorForLabel(r.part || ""),
				view: this.viewScope(n),
				position_x: a,
				position_y: o,
				geometry: {
					shape: "rectangle",
					x: r.x,
					y: r.y,
					width: r.width,
					height: r.height
				},
				metadata: i,
				entity_type: null,
				entity_id: null,
				entity_label: null,
				entity_url: null,
				locked: !1,
				ai_suggested: !1,
				confidence: null
			});
		},
		onPointerCancel() {
			this.drawingRect = null, this.dragging = null, this.hoverPoint = null;
		},
		onPointerLeave() {
			!this.drawingRect && !this.dragging && (this.hoverPoint = null);
		},
		finishPolygon(e, t = null) {
			if (this.polygonPoints.length < 3) {
				this.polygonPoints = [], this.polygonPart = null, this.hoverPoint = null;
				return;
			}
			let n = t || this.polygonPart || null, r = this.polygonPoints;
			this.polygonPoints = [], this.polygonPart = null, this.hoverPoint = null;
			let i = Math.round(r.reduce((e, t) => e + t[0], 0) / r.length * 1e4) / 1e4, a = Math.round(r.reduce((e, t) => e + t[1], 0) / r.length * 1e4) / 1e4, o = {};
			n && (o.part = n), this.openDraft({
				id: crypto.randomUUID ? crypto.randomUUID() : "ann-" + Date.now(),
				shape: "polygon",
				label: this.labelOptions[n] || "",
				color: this.colorForLabel(n || ""),
				view: this.viewScope(e),
				position_x: i,
				position_y: a,
				geometry: {
					shape: "polygon",
					points: r
				},
				metadata: o,
				entity_type: null,
				entity_id: null,
				entity_label: null,
				entity_url: null,
				locked: !1,
				ai_suggested: !1,
				confidence: null
			});
		},
		addManual() {
			let e = {};
			this.metadataFields.forEach((t) => {
				t.default !== void 0 && (e[t.name] = t.default);
			}), this.openDraft({
				id: crypto.randomUUID ? crypto.randomUUID() : "ann-" + Date.now(),
				shape: "pin",
				label: "",
				color: this.palette[0],
				view: this.viewScope(this.activeView),
				position_x: null,
				position_y: null,
				geometry: null,
				metadata: e,
				entity_type: null,
				entity_id: null,
				entity_label: null,
				entity_url: null,
				locked: !1,
				ai_suggested: !1,
				confidence: null
			});
		},
		selectItem(e, t = null) {
			if (this.readOnly) e.entity_url ? window.location.assign(e.entity_url) : this.hoverNote = e.label || "";
			else if (e.locked) this.hoverNote = (e.label || "Terkunci") + (e.metadata?.note ? ": " + e.metadata.note : "");
			else {
				if (t && this.activeTool === "select" && e.shape !== "polygon" && e.position_x !== null) {
					let n = t.currentTarget.closest(".fia-stage");
					if (n) {
						let { x: r, y: i } = this.svgPoint(t, n);
						this.pushHistory(), this.dragging = {
							id: e.id,
							offsetX: e.shape === "rectangle" && e.geometry ? r - Number(e.geometry.x || 0) : 0,
							offsetY: e.shape === "rectangle" && e.geometry ? i - Number(e.geometry.y || 0) : 0
						};
					}
				}
				this.openDraft(JSON.parse(JSON.stringify(e)));
			}
		},
		selectByLabel(e) {
			let t = this.items.find((t) => ((t.label || "").trim() || "(Tanpa label)") === e);
			t && (t.view && this.views[t.view] && (this.activeView = t.view), this.selectItem(t));
		},
		openDraft(e) {
			let t = { ...e.metadata || {} };
			this.metadataFields.forEach((e) => {
				t[e.name] === void 0 && e.default !== void 0 && (t[e.name] = e.default);
			}), this.selectedId = e.id, this.draft = {
				...e,
				metadata: t
			}, this.message = "", this.$nextTick(() => this.$refs.editor?.scrollIntoView({
				behavior: "smooth",
				block: "nearest"
			}));
		},
		readPath(e, t) {
			return t.split(".").reduce((e, t) => e && e[t] !== void 0 ? e[t] : null, e);
		},
		isDuplicate(e) {
			if (this.preventDuplicateBy.length === 0) return !1;
			let t = (t) => this.preventDuplicateBy.every((n) => (this.readPath(t, n) ?? null) === (this.readPath(e, n) ?? null));
			return this.locked.some(t) || this.items.some((n) => n.id !== e.id && t(n));
		},
		saveDraft() {
			if (!this.draft) return;
			let t = JSON.parse(JSON.stringify(this.draft));
			if (t.ai_suggested = !1, !t.label && t.metadata?.part && this.labelOptions[t.metadata.part] && (t.label = this.labelOptions[t.metadata.part]), this.isDuplicate(t)) {
				this.message = e.duplicateMessage || "Kombinasi ini sudah tercatat.";
				return;
			}
			let n = this.items.some((e) => e.id === t.id), r;
			r = this.multiple ? n ? this.items.map((e) => e.id === t.id ? t : e) : [...this.items, t] : [t], this.commit(r), this.cancelDraft();
		},
		acceptSuggestion(e) {
			this.commit(this.items.map((t) => t.id === e ? {
				...t,
				ai_suggested: !1
			} : t));
		},
		removeItem(e) {
			this.commit(this.items.filter((t) => t.id !== e)), this.selectedId === e && this.cancelDraft();
		},
		clearAll() {
			this.items.length !== 0 && (this.commit([]), this.cancelDraft());
		},
		renameLabel(e, t) {
			let n = (t || "").trim();
			n && this.commit(this.items.map((t) => ((t.label || "").trim() || "(Tanpa label)") === e ? {
				...t,
				label: n
			} : t));
		},
		linkEntity(e) {
			this.draft && (this.draft.entity_type = e.entity_type, this.draft.entity_id = e.entity_id, this.draft.entity_label = e.entity_label, this.draft.entity_url = e.entity_url, this.draft.label || (this.draft.label = e.entity_label, this.draft.color = this.colorForLabel(e.entity_label)), this.entityQuery = "");
		},
		unlinkEntity() {
			this.draft && (this.draft.entity_type = null, this.draft.entity_id = null, this.draft.entity_label = null, this.draft.entity_url = null);
		},
		cancelDraft() {
			this.draft = null, this.selectedId = null, this.message = "";
		},
		escapeAttr(e) {
			return String(e ?? "").replace(/&/g, "&amp;").replace(/"/g, "&quot;").replace(/'/g, "&#39;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
		},
		overlaySvg(e) {
			let t = [], n = this.viewScope(e);
			for (let n of this.lockedFor(e)) if (n.shape === "rectangle" && n.geometry) {
				let e = Number(n.geometry.x || 0) * 400, r = Number(n.geometry.y || 0) * 280, i = Number(n.geometry.width || .1) * 400, a = Number(n.geometry.height || .1) * 280;
				t.push(`<g class="fia-overlay-shape" data-locked-id="${this.escapeAttr(n.id)}"><rect x="${e}" y="${r}" width="${i}" height="${a}" fill="#64748b" fill-opacity="0.18" stroke="#64748b" stroke-width="2" rx="3" /></g>`);
			} else if (n.shape === "polygon" && n.geometry && Array.isArray(n.geometry.points) && n.geometry.points.length >= 3) {
				let e = this.polygonSvgPoints(n.geometry.points);
				t.push(`<g class="fia-overlay-shape" data-locked-id="${this.escapeAttr(n.id)}"><polygon points="${this.escapeAttr(e)}" fill="#64748b" fill-opacity="0.2" stroke="#64748b" stroke-width="2" /></g>`);
			}
			for (let n of this.itemsFor(e)) {
				let e = n.item, r = this.escapeAttr(e.color || "#e11d48"), i = this.selectedId === e.id, a = i ? "3" : "2", o = i ? "0.3" : "0.22", s = e.ai_suggested ? " stroke-dasharray=\"5 3\"" : "";
				if (e.shape === "rectangle" && e.geometry) {
					let n = Number(e.geometry.x || 0) * 400, i = Number(e.geometry.y || 0) * 280, c = Number(e.geometry.width || .1) * 400, l = Number(e.geometry.height || .1) * 280;
					t.push(`<g class="fia-overlay-shape" data-item-id="${this.escapeAttr(e.id)}"><rect x="${n}" y="${i}" width="${c}" height="${l}" fill="${r}" fill-opacity="${o}" stroke="${r}" stroke-width="${a}"${s} rx="3" /></g>`);
				} else if (e.shape === "polygon" && e.geometry && Array.isArray(e.geometry.points) && e.geometry.points.length >= 3) {
					let n = this.polygonSvgPoints(e.geometry.points);
					t.push(`<g class="fia-overlay-shape" data-item-id="${this.escapeAttr(e.id)}"><polygon points="${this.escapeAttr(n)}" fill="${r}" fill-opacity="${o}" stroke="${r}" stroke-width="${a}"${s} /></g>`);
				}
			}
			if (this.draft && !this.items.some((e) => e.id === this.draft.id) && ((this.draft.view || null) === n || n === "front" && !this.draft.view)) {
				if (this.draft.shape === "rectangle" && this.draft.geometry) {
					let e = Number(this.draft.geometry.x || 0) * 400, n = Number(this.draft.geometry.y || 0) * 280, r = Number(this.draft.geometry.width || .1) * 400, i = Number(this.draft.geometry.height || .1) * 280;
					t.push(`<rect x="${e}" y="${n}" width="${r}" height="${i}" fill="#f59e0b" fill-opacity="0.22" stroke="#f59e0b" stroke-width="2.5" stroke-dasharray="5 3" rx="3" />`);
				} else if (this.draft.shape === "polygon" && Array.isArray(this.draft.geometry?.points) && this.draft.geometry.points.length >= 3) {
					let e = this.polygonSvgPoints(this.draft.geometry.points);
					t.push(`<polygon points="${this.escapeAttr(e)}" fill="#f59e0b" fill-opacity="0.22" stroke="#f59e0b" stroke-width="2.5" stroke-dasharray="5 3" />`);
				}
			}
			if (this.drawingRect && this.drawingRect.viewKey === e) {
				let e = this.drawingRect.x * 400, n = this.drawingRect.y * 280, r = this.drawingRect.width * 400, i = this.drawingRect.height * 280;
				t.push(`<rect x="${e}" y="${n}" width="${r}" height="${i}" fill="#0369a1" fill-opacity="0.2" stroke="#0369a1" stroke-width="2" stroke-dasharray="4 3" rx="2" />`);
			}
			if (this.activeTool === "polygon" && this.activeView === e && this.polygonPoints.length > 0) {
				let n = this.hoverPoint && this.hoverPoint.viewKey === e ? [...this.polygonPoints, [this.hoverPoint.x, this.hoverPoint.y]] : this.polygonPoints;
				this.polygonPoints.length >= 3 && t.push(`<polygon points="${this.escapeAttr(this.polygonSvgPoints(this.polygonPoints))}" fill="#0369a1" fill-opacity="0.1" stroke="none" />`), t.push(`<polyline points="${this.escapeAttr(this.polygonSvgPoints(n))}" fill="none" stroke="#0369a1" stroke-width="2" stroke-dasharray="4 3" />`), this.polygonPoints.forEach((e, n) => {
					let r = Math.round(Number(e[0]) * 4e4) / 100, i = Math.round(Number(e[1]) * 28e3) / 100, a = n === 0 && this.polygonPoints.length >= 3, o = a ? 6.5 : 4.5, s = a ? "#f59e0b" : "#ffffff";
					t.push(`<circle cx="${r}" cy="${i}" r="${o}" fill="${s}" stroke="#0369a1" stroke-width="2" />`);
				});
			}
			return t.join("");
		},
		polygonSvgPoints(e) {
			return Array.isArray(e) ? e.map((e) => Math.round(Number(e[0]) * 4e4) / 100 + "," + Math.round(Number(e[1]) * 28e3) / 100).join(" ") : "";
		},
		async onPhotoSelected(e) {
			let t = e.target?.files?.[0];
			if (t) try {
				let { base64: e, mime: n } = await this.resizePhoto(t);
				await this.triggerAutoAnnotate({
					mode: "photo",
					photo_base64: e,
					photo_mime: n
				});
			} finally {
				e.target && (e.target.value = "");
			}
		},
		resizePhoto(e) {
			return new Promise((t, n) => {
				let r = new FileReader();
				r.onload = () => {
					let e = new Image();
					e.onload = () => {
						let r = Math.min(1, 1280 / Math.max(e.width || 1, e.height || 1)), i = document.createElement("canvas");
						i.width = Math.max(1, Math.round((e.width || 1) * r)), i.height = Math.max(1, Math.round((e.height || 1) * r));
						let a = i.getContext("2d");
						if (!a) {
							n(/* @__PURE__ */ Error("Canvas tidak tersedia."));
							return;
						}
						a.drawImage(e, 0, 0, i.width, i.height);
						let o = i.toDataURL("image/jpeg", .82);
						t({
							base64: o.includes(",") ? o.split(",")[1] : o,
							mime: "image/jpeg"
						});
					}, e.onerror = () => n(/* @__PURE__ */ Error("Gagal membaca foto.")), e.src = String(r.result || "");
				}, r.onerror = () => n(/* @__PURE__ */ Error("Gagal membuka file foto.")), r.readAsDataURL(e);
			});
		},
		toggleVoice() {
			if (!this.voiceSupported) return;
			if (this.listening && this.recognition) {
				this.recognition.stop(), this.listening = !1;
				return;
			}
			let e = new (window.SpeechRecognition || window.webkitSpeechRecognition)();
			e.lang = "id-ID", e.interimResults = !1, e.maxAlternatives = 1, e.onresult = (e) => {
				let t = e.results?.[0]?.[0]?.transcript || "";
				t && (this.dictationText = this.dictationText ? `${this.dictationText} ${t}` : t);
			}, e.onend = () => {
				this.listening = !1;
			}, e.onerror = () => {
				this.listening = !1;
			}, this.recognition = e, this.listening = !0, e.start();
		},
		async submitDictation() {
			let e = (this.dictationText || "").trim();
			e && (await this.triggerAutoAnnotate({
				mode: "dictation",
				dictation: e
			}), this.dictationText = "");
		},
		async triggerAutoAnnotate(t = {}) {
			if (!this.autoAnnotating && e.autoAnnotateAction) {
				this.autoAnnotating = !0;
				try {
					await this.$wire.mountAction("autoAnnotate", {
						view: this.activeView,
						...t
					}, { schemaComponent: e.componentKey });
				} finally {
					this.autoAnnotating = !1;
				}
			}
		}
	};
}
export { e as default };
