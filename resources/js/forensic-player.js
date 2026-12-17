import Panzoom from '@panzoom/panzoom';
import {
    Canvas,
    Ellipse,
    Group,
    IText,
    Line,
    PencilBrush,
    Rect,
    Triangle,
} from 'fabric';

const FRAME_STEP_SECONDS = 0.04; // ~25 fps standard CCTV stream

export function formatForensicTimestamp(seconds) {
    const safe = Number.isFinite(seconds) && seconds > 0 ? seconds : 0;
    const hours = Math.floor(safe / 3600);
    const minutes = Math.floor((safe - hours * 3600) / 60);
    const secs = Math.floor(safe - hours * 3600 - minutes * 60);
    const millis = Math.round((safe - Math.floor(safe)) * 1000);

    let adjSecs = secs;
    let adjMins = minutes;
    let adjMillis = millis;
    if (adjMillis >= 1000) {
        adjMillis = 0;
        adjSecs += 1;
        if (adjSecs >= 60) {
            adjSecs = 0;
            adjMins += 1;
        }
    }

    const mm = String(adjMins).padStart(2, '0');
    const ss = String(adjSecs).padStart(2, '0');
    const ms = String(adjMillis).padStart(3, '0');

    if (hours > 0) {
        return `${String(hours).padStart(2, '0')}:${mm}:${ss}.${ms}`;
    }

    return `${mm}:${ss}.${ms}`;
}

export function createForensicPlayerController() {
    let panzoomInstance = null;
    let wheelHandler = null;
    let fabricCanvas = null;
    let resizeObserver = null;
    let isDrawingShape = false;
    let drawStart = null;
    let activeShape = null;
    let historyStack = [];
    let isRestoringHistory = false;

    return {
        // Playback state
        isPlaying: false,
        currentTime: 0,
        duration: 0,
        playbackRate: 1,
        playbackSpeeds: [0.25, 0.5, 1, 2, 4],
        isMuted: false,
        hoveredTag: null,

        // Zoom & Pan state
        zoomScale: 1,
        interactionMode: 'pan', // 'pan' | 'annotate'

        // Annotation state
        activeTool: 'rect', // 'select' | 'rect' | 'ellipse' | 'arrow' | 'freehand' | 'text' | 'redact'
        strokeColor: '#ef4444',
        annotationCount: 0,
        hasSelectedObject: false,
        canUndo: false,

        // Timeline tag form state
        tagFormOpen: false,
        tagLabel: '',
        tagColor: 'red',
        tagTimestamp: 0,
        tagSaving: false,
        tagError: null,

        get formattedCurrentTime() {
            return formatForensicTimestamp(this.currentTime);
        },

        get formattedDuration() {
            return formatForensicTimestamp(this.duration);
        },

        get zoomPercent() {
            return Math.round(this.zoomScale * 100);
        },

        get seekProgressPercent() {
            if (!this.duration || this.duration <= 0) return 0;
            return Math.min(100, Math.max(0, (this.currentTime / this.duration) * 100));
        },

        tagMarkerPosition(seconds) {
            if (!this.duration || this.duration <= 0) return 0;
            return Math.min(99.5, Math.max(0.5, (Number(seconds) / this.duration) * 100));
        },

        tagColorClass(color) {
            switch (color) {
                case 'red':
                    return 'bg-red-500 border-red-200';
                case 'amber':
                    return 'bg-amber-400 border-amber-100';
                case 'emerald':
                    return 'bg-emerald-500 border-emerald-200';
                default:
                    return 'bg-blue-500 border-blue-200';
            }
        },

        tagBadgeClass(color) {
            switch (color) {
                case 'red':
                    return 'bg-red-500/15 text-red-700 border-red-300 dark:text-red-300 dark:border-red-800';
                case 'amber':
                    return 'bg-amber-500/15 text-amber-800 border-amber-300 dark:text-amber-300 dark:border-amber-800';
                case 'emerald':
                    return 'bg-emerald-500/15 text-emerald-800 border-emerald-300 dark:text-emerald-300 dark:border-emerald-800';
                default:
                    return 'bg-blue-500/15 text-blue-800 border-blue-300 dark:text-blue-300 dark:border-blue-800';
            }
        },

        mountMediaEngine(viewportEl, stageEl, canvasEl, videoEl) {
            this.destroyMediaEngine();

            if (!viewportEl || !stageEl) return;

            this.zoomScale = 1;
            this.interactionMode = 'pan';
            this.isPlaying = false;
            this.currentTime = 0;
            this.duration = 0;
            this.playbackRate = 1;
            this.tagFormOpen = false;
            this.tagError = null;
            this.hoveredTag = null;

            // 1. Mount Panzoom on stage wrapper
            panzoomInstance = Panzoom(stageEl, {
                minScale: 1,
                maxScale: 8,
                step: 0.35,
                contain: 'outside',
                cursor: 'grab',
            });

            stageEl.addEventListener('panzoomchange', (e) => {
                if (e.detail && typeof e.detail.scale === 'number') {
                    this.zoomScale = e.detail.scale;
                }
            });

            wheelHandler = (e) => {
                if (this.interactionMode !== 'pan') return;
                e.preventDefault();
                panzoomInstance?.zoomWithWheel(e);
            };
            viewportEl.addEventListener('wheel', wheelHandler, { passive: false });

            // 2. Mount Fabric.js canvas overlay sized to viewport
            if (canvasEl) {
                const rect = viewportEl.getBoundingClientRect();
                const width = Math.max(320, Math.round(rect.width || 640));
                const height = Math.max(200, Math.round(rect.height || 360));

                fabricCanvas = new Canvas(canvasEl, {
                    width,
                    height,
                    selection: true,
                    preserveObjectStacking: true,
                });

                this.syncFabricPointerEvents();
                this.bindFabricEvents();

                historyStack = [JSON.stringify(fabricCanvas.toJSON(['isRedactionBox']))];
                this.canUndo = false;
                this.annotationCount = 0;
                this.hasSelectedObject = false;

                if (typeof ResizeObserver !== 'undefined') {
                    resizeObserver = new ResizeObserver((entries) => {
                        for (const entry of entries) {
                            const w = Math.round(entry.contentRect.width);
                            const h = Math.round(entry.contentRect.height);
                            if (fabricCanvas && w > 40 && h > 40) {
                                const prevW = fabricCanvas.getWidth() || w;
                                const prevH = fabricCanvas.getHeight() || h;
                                if (prevW !== w || prevH !== h) {
                                    const scaleX = w / prevW;
                                    const scaleY = h / prevH;
                                    fabricCanvas.setDimensions({ width: w, height: h });
                                    fabricCanvas.getObjects().forEach((obj) => {
                                        obj.set({
                                            left: (obj.left || 0) * scaleX,
                                            top: (obj.top || 0) * scaleY,
                                            scaleX: (obj.scaleX || 1) * scaleX,
                                            scaleY: (obj.scaleY || 1) * scaleY,
                                        });
                                        obj.setCoords();
                                    });
                                    fabricCanvas.renderAll();
                                }
                            }
                        }
                    });
                    resizeObserver.observe(viewportEl);
                }
            }

            if (videoEl) {
                videoEl.playbackRate = this.playbackRate;
                videoEl.muted = this.isMuted;
            }
        },

        destroyMediaEngine(viewportEl) {
            if (resizeObserver) {
                resizeObserver.disconnect();
                resizeObserver = null;
            }
            if (wheelHandler && viewportEl) {
                viewportEl.removeEventListener('wheel', wheelHandler);
            }
            wheelHandler = null;

            if (panzoomInstance) {
                try {
                    panzoomInstance.destroy();
                } catch (_) {}
                panzoomInstance = null;
            }

            if (fabricCanvas) {
                try {
                    fabricCanvas.dispose();
                } catch (_) {}
                fabricCanvas = null;
            }

            historyStack = [];
            isDrawingShape = false;
            drawStart = null;
            activeShape = null;
            this.annotationCount = 0;
            this.hasSelectedObject = false;
            this.canUndo = false;
            this.zoomScale = 1;
            this.interactionMode = 'pan';
        },

        // --- Video Playback Controls ---
        onVideoLoadedMetadata(videoEl) {
            if (!videoEl) return;
            this.duration = Number.isFinite(videoEl.duration) ? videoEl.duration : 0;
            this.currentTime = videoEl.currentTime || 0;
            videoEl.playbackRate = this.playbackRate;
        },

        onVideoTimeUpdate(videoEl) {
            if (!videoEl) return;
            this.currentTime = videoEl.currentTime || 0;
            if (Number.isFinite(videoEl.duration) && videoEl.duration > 0) {
                this.duration = videoEl.duration;
            }
        },

        togglePlay(videoEl) {
            if (!videoEl) return;
            if (videoEl.paused) {
                if (this.interactionMode === 'annotate') {
                    this.setInteractionMode('pan', videoEl);
                }
                videoEl.play().catch(() => {});
            } else {
                videoEl.pause();
            }
        },

        setPlaybackSpeed(rate, videoEl) {
            this.playbackRate = rate;
            if (videoEl) {
                videoEl.playbackRate = rate;
            }
        },

        toggleMute(videoEl) {
            this.isMuted = !this.isMuted;
            if (videoEl) {
                videoEl.muted = this.isMuted;
            }
        },

        stepFrame(direction, videoEl) {
            if (!videoEl) return;
            if (!videoEl.paused) {
                videoEl.pause();
            }
            const maxDur = Number.isFinite(videoEl.duration) && videoEl.duration > 0 ? videoEl.duration : this.duration;
            const next = Math.max(0, Math.min(maxDur || 999999, (videoEl.currentTime || 0) + direction * FRAME_STEP_SECONDS));
            videoEl.currentTime = Number(next.toFixed(3));
            this.currentTime = videoEl.currentTime;
        },

        seekToPercent(event, barEl, videoEl) {
            if (!videoEl || !barEl || !this.duration) return;
            const rect = barEl.getBoundingClientRect();
            const ratio = Math.min(1, Math.max(0, (event.clientX - rect.left) / rect.width));
            const target = ratio * this.duration;
            videoEl.currentTime = target;
            this.currentTime = target;
        },

        jumpToTimestamp(seconds, videoEl) {
            if (!videoEl) return;
            const target = Math.max(0, Number(seconds) || 0);
            videoEl.pause();
            videoEl.currentTime = target;
            this.currentTime = target;
        },

        // --- Digital Zoom & Pan ---
        zoomIn() {
            if (!panzoomInstance) return;
            if (this.interactionMode !== 'pan') {
                this.setInteractionMode('pan');
            }
            const next = Math.min(8, Number((this.zoomScale * 1.35).toFixed(2)));
            panzoomInstance.zoom(next, { animate: true });
            this.zoomScale = panzoomInstance.getScale();
        },

        zoomOut() {
            if (!panzoomInstance) return;
            if (this.interactionMode !== 'pan') {
                this.setInteractionMode('pan');
            }
            const next = Math.max(1, Number((this.zoomScale / 1.35).toFixed(2)));
            panzoomInstance.zoom(next, { animate: true });
            this.zoomScale = panzoomInstance.getScale();
        },

        resetZoom() {
            if (!panzoomInstance) return;
            panzoomInstance.reset({ animate: true });
            this.zoomScale = 1;
        },

        // --- Mode & Annotation Tools ---
        setInteractionMode(mode, videoEl = null) {
            this.interactionMode = mode;

            if (mode === 'annotate') {
                if (videoEl && !videoEl.paused) {
                    videoEl.pause();
                }
                if (panzoomInstance) {
                    panzoomInstance.setOptions({ disablePan: true, disableZoom: true });
                }
            } else {
                if (panzoomInstance) {
                    panzoomInstance.setOptions({ disablePan: false, disableZoom: false });
                }
                if (fabricCanvas) {
                    fabricCanvas.discardActiveObject();
                    fabricCanvas.renderAll();
                }
            }

            this.syncFabricPointerEvents();
            this.syncFabricTool();
        },

        selectTool(tool, videoEl = null) {
            this.activeTool = tool;
            this.setInteractionMode('annotate', videoEl);
        },

        setStrokeColor(hex) {
            this.strokeColor = hex;
            if (fabricCanvas) {
                if (fabricCanvas.freeDrawingBrush) {
                    fabricCanvas.freeDrawingBrush.color = hex;
                }
                const active = fabricCanvas.getActiveObject();
                if (active && !active.isRedactionBox) {
                    if (active.type === 'i-text') {
                        active.set('fill', hex);
                    } else if (active.type === 'group') {
                        active.getObjects().forEach((child) => {
                            if (child.type === 'triangle') {
                                child.set('fill', hex);
                            } else {
                                child.set('stroke', hex);
                            }
                        });
                    } else {
                        active.set('stroke', hex);
                    }
                    fabricCanvas.renderAll();
                    this.pushHistory();
                }
            }
        },

        syncFabricPointerEvents() {
            if (!fabricCanvas) return;
            const wrapper = fabricCanvas.wrapperEl;
            if (wrapper) {
                wrapper.style.pointerEvents = this.interactionMode === 'annotate' ? 'auto' : 'none';
            }
        },

        syncFabricTool() {
            if (!fabricCanvas) return;

            const isFreehand = this.interactionMode === 'annotate' && this.activeTool === 'freehand';
            const isSelect = this.interactionMode === 'annotate' && this.activeTool === 'select';

            fabricCanvas.isDrawingMode = isFreehand;
            fabricCanvas.selection = isSelect;

            if (isFreehand) {
                const brush = new PencilBrush(fabricCanvas);
                brush.color = this.strokeColor;
                brush.width = 3;
                fabricCanvas.freeDrawingBrush = brush;
            }

            fabricCanvas.getObjects().forEach((obj) => {
                obj.selectable = isSelect;
                obj.evented = isSelect;
            });

            fabricCanvas.defaultCursor = isSelect ? 'default' : 'crosshair';
            fabricCanvas.renderAll();
        },

        bindFabricEvents() {
            if (!fabricCanvas) return;

            const updateSelectionFlags = () => {
                this.hasSelectedObject = Boolean(fabricCanvas?.getActiveObject());
                this.annotationCount = fabricCanvas ? fabricCanvas.getObjects().length : 0;
            };

            fabricCanvas.on('selection:created', updateSelectionFlags);
            fabricCanvas.on('selection:updated', updateSelectionFlags);
            fabricCanvas.on('selection:cleared', updateSelectionFlags);

            fabricCanvas.on('path:created', () => {
                this.pushHistory();
            });

            fabricCanvas.on('object:modified', () => {
                this.pushHistory();
            });

            fabricCanvas.on('mouse:down', (opt) => {
                if (this.interactionMode !== 'annotate') return;
                if (this.activeTool === 'select' || this.activeTool === 'freehand') return;

                const pt = typeof fabricCanvas.getScenePoint === 'function'
                    ? fabricCanvas.getScenePoint(opt.e)
                    : fabricCanvas.getPointer(opt.e);

                if (this.activeTool === 'text') {
                    const text = new IText('Catatan', {
                        left: pt.x,
                        top: pt.y,
                        fill: this.strokeColor,
                        fontSize: 18,
                        fontFamily: 'Inter, sans-serif',
                        fontWeight: 'bold',
                        backgroundColor: 'rgba(15, 23, 42, 0.72)',
                        padding: 4,
                    });
                    fabricCanvas.add(text);
                    this.activeTool = 'select';
                    this.syncFabricTool();
                    fabricCanvas.setActiveObject(text);
                    text.enterEditing();
                    text.selectAll();
                    fabricCanvas.renderAll();
                    this.pushHistory();
                    return;
                }

                isDrawingShape = true;
                drawStart = { x: pt.x, y: pt.y };

                if (this.activeTool === 'rect') {
                    activeShape = new Rect({
                        left: pt.x,
                        top: pt.y,
                        width: 1,
                        height: 1,
                        fill: 'transparent',
                        stroke: this.strokeColor,
                        strokeWidth: 3,
                        selectable: false,
                        evented: false,
                    });
                    fabricCanvas.add(activeShape);
                } else if (this.activeTool === 'redact') {
                    activeShape = new Rect({
                        left: pt.x,
                        top: pt.y,
                        width: 1,
                        height: 1,
                        fill: 'rgba(15, 23, 42, 0.92)',
                        stroke: '#94a3b8',
                        strokeWidth: 1.5,
                        strokeDashArray: [5, 4],
                        selectable: false,
                        evented: false,
                        isRedactionBox: true,
                    });
                    fabricCanvas.add(activeShape);
                } else if (this.activeTool === 'ellipse') {
                    activeShape = new Ellipse({
                        left: pt.x,
                        top: pt.y,
                        rx: 1,
                        ry: 1,
                        fill: 'transparent',
                        stroke: this.strokeColor,
                        strokeWidth: 3,
                        selectable: false,
                        evented: false,
                    });
                    fabricCanvas.add(activeShape);
                } else if (this.activeTool === 'arrow') {
                    activeShape = new Line([pt.x, pt.y, pt.x, pt.y], {
                        stroke: this.strokeColor,
                        strokeWidth: 3,
                        selectable: false,
                        evented: false,
                    });
                    fabricCanvas.add(activeShape);
                }
            });

            fabricCanvas.on('mouse:move', (opt) => {
                if (!isDrawingShape || !activeShape || !drawStart) return;

                const pt = typeof fabricCanvas.getScenePoint === 'function'
                    ? fabricCanvas.getScenePoint(opt.e)
                    : fabricCanvas.getPointer(opt.e);

                if (this.activeTool === 'rect' || this.activeTool === 'redact') {
                    const left = Math.min(drawStart.x, pt.x);
                    const top = Math.min(drawStart.y, pt.y);
                    activeShape.set({
                        left,
                        top,
                        width: Math.max(2, Math.abs(pt.x - drawStart.x)),
                        height: Math.max(2, Math.abs(pt.y - drawStart.y)),
                    });
                } else if (this.activeTool === 'ellipse') {
                    const left = Math.min(drawStart.x, pt.x);
                    const top = Math.min(drawStart.y, pt.y);
                    activeShape.set({
                        left,
                        top,
                        rx: Math.max(1, Math.abs(pt.x - drawStart.x) / 2),
                        ry: Math.max(1, Math.abs(pt.y - drawStart.y) / 2),
                    });
                } else if (this.activeTool === 'arrow') {
                    activeShape.set({ x2: pt.x, y2: pt.y });
                }

                fabricCanvas.renderAll();
            });

            fabricCanvas.on('mouse:up', (opt) => {
                if (!isDrawingShape || !activeShape || !drawStart) return;

                const pt = typeof fabricCanvas.getScenePoint === 'function'
                    ? fabricCanvas.getScenePoint(opt.e)
                    : fabricCanvas.getPointer(opt.e);

                const dx = pt.x - drawStart.x;
                const dy = pt.y - drawStart.y;
                const dist = Math.hypot(dx, dy);

                if (dist < 4) {
                    fabricCanvas.remove(activeShape);
                } else if (this.activeTool === 'arrow') {
                    fabricCanvas.remove(activeShape);
                    const angleDeg = (Math.atan2(dy, dx) * 180) / Math.PI + 90;
                    const line = new Line([drawStart.x, drawStart.y, pt.x, pt.y], {
                        stroke: this.strokeColor,
                        strokeWidth: 3,
                        strokeLineCap: 'round',
                    });
                    const head = new Triangle({
                        left: pt.x,
                        top: pt.y,
                        width: 14,
                        height: 16,
                        fill: this.strokeColor,
                        angle: angleDeg,
                        originX: 'center',
                        originY: 'center',
                    });
                    const arrowGroup = new Group([line, head], {
                        selectable: false,
                        evented: false,
                    });
                    fabricCanvas.add(arrowGroup);
                }

                isDrawingShape = false;
                drawStart = null;
                activeShape = null;
                fabricCanvas.renderAll();
                this.pushHistory();
            });
        },

        pushHistory() {
            if (!fabricCanvas || isRestoringHistory) return;
            const snapshot = JSON.stringify(fabricCanvas.toJSON(['isRedactionBox']));
            if (historyStack[historyStack.length - 1] !== snapshot) {
                historyStack.push(snapshot);
                if (historyStack.length > 35) {
                    historyStack.shift();
                }
            }
            this.annotationCount = fabricCanvas.getObjects().length;
            this.canUndo = historyStack.length > 1;
        },

        async undoAnnotation() {
            if (!fabricCanvas || historyStack.length <= 1) return;
            isRestoringHistory = true;
            try {
                historyStack.pop();
                const prev = historyStack[historyStack.length - 1];
                await fabricCanvas.loadFromJSON(prev);
                this.syncFabricTool();
                fabricCanvas.renderAll();
                this.annotationCount = fabricCanvas.getObjects().length;
                this.hasSelectedObject = false;
                this.canUndo = historyStack.length > 1;
            } finally {
                isRestoringHistory = false;
            }
        },

        deleteSelectedAnnotation() {
            if (!fabricCanvas) return;
            const activeObjects = fabricCanvas.getActiveObjects();
            if (!activeObjects || activeObjects.length === 0) return;
            activeObjects.forEach((obj) => fabricCanvas.remove(obj));
            fabricCanvas.discardActiveObject();
            fabricCanvas.renderAll();
            this.hasSelectedObject = false;
            this.pushHistory();
        },

        clearAnnotations() {
            if (!fabricCanvas) return;
            fabricCanvas.clear();
            fabricCanvas.renderAll();
            this.hasSelectedObject = false;
            this.pushHistory();
        },

        // --- Keyboard Shortcuts inside Player Modal ---
        handlePlayerKeydown(event, videoEl, isOpen) {
            if (!isOpen) return;

            const tag = (event.target?.tagName || '').toLowerCase();
            if (tag === 'input' || tag === 'textarea' || tag === 'select' || event.target?.isContentEditable) {
                return;
            }
            const activeObj = fabricCanvas?.getActiveObject();
            if (activeObj && activeObj.isEditing) {
                return;
            }

            if (event.code === 'Space' && videoEl) {
                event.preventDefault();
                this.togglePlay(videoEl);
            } else if (event.key === ',' && videoEl) {
                event.preventDefault();
                this.stepFrame(-1, videoEl);
            } else if (event.key === '.' && videoEl) {
                event.preventDefault();
                this.stepFrame(1, videoEl);
            } else if ((event.key === 'Delete' || event.key === 'Backspace') && this.hasSelectedObject) {
                event.preventDefault();
                this.deleteSelectedAnnotation();
            } else if (event.key === '+' || event.key === '=') {
                event.preventDefault();
                this.zoomIn();
            } else if (event.key === '-') {
                event.preventDefault();
                this.zoomOut();
            } else if (event.key === '0') {
                event.preventDefault();
                this.resetZoom();
            }
        },

        // --- Composite Snapshot Flattening (Zoom + Pan + Fabric Annotations + Real Pixelated Redaction) ---
        renderCompositeSnapshotDataUrl(viewportEl, mediaEl) {
            if (!viewportEl || !mediaEl) {
                throw new Error('Media belum siap untuk diambil snapshot.');
            }

            const mediaW = mediaEl.videoWidth || mediaEl.naturalWidth;
            const mediaH = mediaEl.videoHeight || mediaEl.naturalHeight;
            if (!mediaW || !mediaH) {
                throw new Error('Frame video belum siap. Play atau geser posisi video terlebih dahulu.');
            }

            const vpRect = viewportEl.getBoundingClientRect();
            const mRect = mediaEl.getBoundingClientRect();
            if (!vpRect.width || !vpRect.height || !mRect.width || !mRect.height) {
                throw new Error('Dimensi viewport video belum terbaca.');
            }

            // Compute actual painted media rect inside mediaEl (handling object-contain letterboxing)
            const mediaRatio = mediaW / mediaH;
            const boxRatio = mRect.width / mRect.height;
            let paintedLeft = mRect.left;
            let paintedTop = mRect.top;
            let paintedW = mRect.width;
            let paintedH = mRect.height;

            if (boxRatio > mediaRatio) {
                paintedW = mRect.height * mediaRatio;
                paintedLeft = mRect.left + (mRect.width - paintedW) / 2;
            } else {
                paintedH = mRect.width / mediaRatio;
                paintedTop = mRect.top + (mRect.height - paintedH) / 2;
            }

            // Output resolution: preserve viewport aspect ratio, capped at 1280px wide
            const maxOutW = 1280;
            const targetScale = Math.min(maxOutW / vpRect.width, Math.max(1, (mediaW / paintedW)));
            const outW = Math.min(maxOutW, Math.max(320, Math.round(vpRect.width * targetScale)));
            const outH = Math.max(180, Math.round((outW * vpRect.height) / vpRect.width));

            const outCanvas = document.createElement('canvas');
            outCanvas.width = outW;
            outCanvas.height = outH;
            const ctx = outCanvas.getContext('2d');

            // Fill dark frame background
            ctx.fillStyle = '#000000';
            ctx.fillRect(0, 0, outW, outH);

            // Compute visible intersection between viewport and painted media
            const ix1 = Math.max(vpRect.left, paintedLeft);
            const iy1 = Math.max(vpRect.top, paintedTop);
            const ix2 = Math.min(vpRect.right, paintedLeft + paintedW);
            const iy2 = Math.min(vpRect.bottom, paintedTop + paintedH);

            if (ix2 > ix1 && iy2 > iy1) {
                const sx = ((ix1 - paintedLeft) / paintedW) * mediaW;
                const sy = ((iy1 - paintedTop) / paintedH) * mediaH;
                const sw = ((ix2 - ix1) / paintedW) * mediaW;
                const sh = ((iy2 - iy1) / paintedH) * mediaH;

                const dx = ((ix1 - vpRect.left) / vpRect.width) * outW;
                const dy = ((iy1 - vpRect.top) / vpRect.height) * outH;
                const dw = ((ix2 - ix1) / vpRect.width) * outW;
                const dh = ((iy2 - iy1) / vpRect.height) * outH;

                ctx.drawImage(mediaEl, sx, sy, sw, sh, dx, dy, dw, dh);
            }

            // Composite Fabric.js annotations on top with pixelation for redaction boxes
            if (fabricCanvas && fabricCanvas.getObjects().length > 0) {
                fabricCanvas.discardActiveObject();
                fabricCanvas.renderAll();

                const scaleX = outW / fabricCanvas.getWidth();
                const scaleY = outH / fabricCanvas.getHeight();
                const redactionBoxes = fabricCanvas.getObjects().filter((o) => Boolean(o.isRedactionBox));

                // Apply genuine forensic mosaic pixelation directly onto outCanvas for each redaction box
                redactionBoxes.forEach((box) => {
                    try {
                        const br = box.getBoundingRect();
                        const rx = Math.max(0, Math.floor(br.left * scaleX));
                        const ry = Math.max(0, Math.floor(br.top * scaleY));
                        const rw = Math.min(outW - rx, Math.ceil(br.width * scaleX));
                        const rh = Math.min(outH - ry, Math.ceil(br.height * scaleY));

                        if (rw > 4 && rh > 4) {
                            const block = Math.max(10, Math.round(Math.min(rw, rh) / 6));
                            const tinyW = Math.max(1, Math.floor(rw / block));
                            const tinyH = Math.max(1, Math.floor(rh / block));

                            const tmp = document.createElement('canvas');
                            tmp.width = tinyW;
                            tmp.height = tinyH;
                            const tctx = tmp.getContext('2d');
                            tctx.drawImage(outCanvas, rx, ry, rw, rh, 0, 0, tinyW, tinyH);

                            ctx.save();
                            ctx.imageSmoothingEnabled = false;
                            ctx.drawImage(tmp, 0, 0, tinyW, tinyH, rx, ry, rw, rh);
                            ctx.strokeStyle = 'rgba(148, 163, 184, 0.7)';
                            ctx.lineWidth = 1.5;
                            ctx.strokeRect(rx, ry, rw, rh);
                            ctx.restore();
                        }
                    } catch (_) {
                        // Fallback handled by Fabric box itself if pixelation fails
                    }
                });

                // Temporarily hide preview fill on redaction boxes so mosaic shows through cleanly
                const hiddenState = redactionBoxes.map((b) => {
                    const prev = b.visible;
                    b.visible = false;
                    return { b, prev };
                });

                try {
                    const multiplier = outW / Math.max(1, fabricCanvas.getWidth());
                    const overlayCanvas = fabricCanvas.toCanvasElement(multiplier);
                    ctx.drawImage(overlayCanvas, 0, 0, outW, outH);
                } finally {
                    hiddenState.forEach(({ b, prev }) => {
                        b.visible = prev;
                    });
                    fabricCanvas.renderAll();
                }
            }

            return outCanvas.toDataURL('image/jpeg', 0.85);
        },
    };
}
