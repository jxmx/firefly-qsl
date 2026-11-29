/*
Copyright 2017-2026 Jason D. McCormick
Licensed under the Apache 2.0 License - http://www.apache.org/licenses/LICENSE-2.0

Card designer: upload a QSL card image, drag fields onto it, and save the
layout. Each field on the card is a PNG of its text drawn by the server
(designer_api.php?action=glyph) with the same code that prints the real
cards, so what you see while dragging is what will print.

Coordinates are in template-image pixels. An element's x is its left edge,
centre or right edge (per "align"); y is the top of the text.
*/
(() => {
    "use strict";

    const data = JSON.parse(document.getElementById("designer-data").textContent);
    const ctx = data.context;
    const isMulti = ctx === "multi";
    const API = "designer_api.php";
    const ALIGN = { left: 0, center: 0.5, right: 1 };

    const $ = (id) => document.getElementById(id);

    // The field properties form is never submitted; Enter just applies the edit.
    $("props").addEventListener("submit", (e) => e.preventDefault());

    const stage = $("stage");
    const bg = $("stage-bg");
    const layer = $("stage-layer");

    let card = data.card ? structuredClone(data.card) : null;
    let selected = null;        // field key of the selected element
    let dirty = false;
    let previewUrl = null;
    const glyphDims = new Map(); // glyph URL -> [naturalWidth, naturalHeight]

    // ---- helpers ----------------------------------------------------------

    const clamp = (v, lo, hi) => Math.min(hi, Math.max(lo, v));
    const glyphPad = (size) => Math.ceil(size * 0.2); // matches card_glyph_pad()
    const scale = () => bg.clientWidth / card.layout.width;
    const find = (field) => card.layout.elements.find((e) => e.field === field);
    const perQso = (field) => data.fields[field].per_qso;

    function debounce(fn, ms) {
        let t;
        return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); };
    }

    function setStatus(text, kind) {
        const s = $("status");
        s.textContent = text;
        s.className = "ms-2 small " + ({ ok: "text-success", warn: "text-warning-emphasis" }[kind] || "text-body-secondary");
    }

    function showError(msg) {
        const a = $("alert");
        a.textContent = msg;
        a.classList.remove("d-none");
        setStatus(dirty ? "Unsaved changes" : "", dirty ? "warn" : "");
    }

    function clearError() {
        $("alert").classList.add("d-none");
    }

    function markDirty() {
        dirty = true;
        setStatus("Unsaved changes", "warn");
        updateButtons();
    }

    function textFor(el, row) {
        const v = data.fields[el.field].samples[row] ?? "";
        return v === "" ? "" : el.prefix + v;
    }

    function glyphUrl(el, text) {
        const p = new URLSearchParams({ action: "glyph", font: el.font, size: el.size, color: el.color, text });
        return new URL(API + "?" + p, location.href).href;
    }

    /** Width of an element's text in template pixels, once its glyph has loaded. */
    function textWidth(el) {
        const d = glyphDims.get(glyphUrl(el, textFor(el, 0)));
        return d ? d[0] - 2 * glyphPad(el.size) : null;
    }

    async function errorText(r) {
        try {
            const j = await r.json();
            return j.error || r.statusText;
        } catch (e) {
            return `${r.status} ${r.statusText}`;
        }
    }

    async function post(action, body) {
        const r = await fetch(`${API}?action=${action}`, {
            method: "POST",
            credentials: "same-origin",
            headers: { "Content-Type": "application/json", "X-CSRF-Token": data.csrf },
            body: JSON.stringify(body),
        });
        if (!r.ok) throw new Error(await errorText(r));
        return r;
    }

    // ---- rendering --------------------------------------------------------

    function place(node) {
        const el = find(node.dataset.field);
        const row = Number(node.dataset.row);
        const img = node.firstChild;
        const dims = glyphDims.get(img.src);
        if (!el || !dims || !bg.clientWidth) {
            node.style.visibility = "hidden";
            return;
        }
        const s = scale();
        const pad = glyphPad(el.size);
        const left = el.x - (dims[0] - 2 * pad) * ALIGN[el.align] - pad;
        const top = el.y + row * card.layout.row_spacing;
        node.style.left = `${left * s}px`;
        node.style.top = `${top * s}px`;
        img.style.width = `${dims[0] * s}px`;
        img.style.height = `${dims[1] * s}px`;
        node.style.visibility = "visible";
    }

    function placeAll() {
        if (card) layer.querySelectorAll(".designer-el").forEach(place);
    }

    function renderLayer() {
        layer.replaceChildren();
        const rows = isMulti ? card.layout.rows : 1;
        for (const el of card.layout.elements) {
            const n = perQso(el.field) ? rows : 1;
            for (let r = 0; r < n; r++) {
                const text = textFor(el, r) || data.fields[el.field].label;
                const node = document.createElement("div");
                node.className = "designer-el";
                node.dataset.field = el.field;
                node.dataset.row = r;
                const img = new Image();
                img.alt = "";
                img.draggable = false;
                img.addEventListener("load", () => {
                    glyphDims.set(img.src, [img.naturalWidth, img.naturalHeight]);
                    place(node);
                });
                img.src = glyphUrl(el, text);
                node.append(img);
                if (r === 0) {
                    node.tabIndex = 0;
                    node.setAttribute("role", "button");
                    node.setAttribute("aria-label", `${data.fields[el.field].label}: ${text}`);
                    node.classList.toggle("selected", el.field === selected);
                } else {
                    node.classList.add("designer-ghost");
                    node.setAttribute("aria-hidden", "true");
                }
                layer.append(node);
                place(node);
            }
        }
    }

    function renderPalette() {
        const pal = $("palette");
        pal.replaceChildren();
        for (const [key, f] of Object.entries(data.fields)) {
            const placed = !!(card && find(key));
            const b = document.createElement("button");
            b.type = "button";
            b.className = "designer-chip" + (placed ? " placed" : "");
            b.disabled = !card || placed;
            b.title = placed ? "Already on the card" : "Drag onto the card, or click to add";
            const icon = document.createElement("i");
            icon.className = "bi " + (placed ? "bi-check2" : "bi-grip-vertical");
            icon.setAttribute("aria-hidden", "true");
            b.append(icon, " " + f.label);
            b.addEventListener("pointerdown", (e) => startPaletteDrag(e, key));
            b.addEventListener("click", () => {
                // The click that follows a drag is not a request to add.
                if (performance.now() - paletteDragEnd < 400) return;
                addField(key);
            });
            pal.append(b);

            // Warm the cache so the drag preview appears as soon as it starts.
            if (!b.disabled) new Image().src = glyphUrl(newElement(key, 0, 0), sampleText(key));
        }
    }

    /** Sample text for a field that is not on the card yet. */
    function sampleText(field) {
        return data.fields[field].samples[0] || data.fields[field].label;
    }

    // Dragging a field from the list onto the card. The thing under the
    // pointer is the field's sample text, drawn at the size it will have on
    // the card, and it is held at the same point it will be dropped at.
    let paletteDragEnd = -Infinity;

    function startPaletteDrag(ev, field) {
        paletteDragEnd = -Infinity; // a new press is never the tail of an old drag
        if (!card || ev.button !== 0 || find(field)) return;
        ev.preventDefault();
        const chip = ev.currentTarget;
        const el = newElement(field, 0, 0);
        const [sx, sy] = [ev.clientX, ev.clientY];
        let ghost = null;
        let point = null;

        const overCard = (x, y) => {
            const r = bg.getBoundingClientRect();
            return x >= r.left && x <= r.right && y >= r.top && y <= r.bottom;
        };

        const position = () => {
            const img = ghost.firstChild;
            const dims = glyphDims.get(img.src);
            if (!dims) return;
            const s = scale();
            const pad = glyphPad(el.size);
            // Same anchor as addField(): x at the alignment point, y at the text's middle.
            const ax = pad + (dims[0] - 2 * pad) * ALIGN[el.align];
            ghost.style.left = `${point[0] - ax * s}px`;
            ghost.style.top = `${point[1] - (el.size / 2) * s}px`;
            img.style.width = `${dims[0] * s}px`;
            img.style.height = `${dims[1] * s}px`;
            ghost.style.visibility = "visible";
        };

        const move = (e) => {
            if (!ghost && Math.hypot(e.clientX - sx, e.clientY - sy) < 3) return;
            point = [e.clientX, e.clientY];
            if (!ghost) {
                ghost = document.createElement("div");
                ghost.className = "designer-el designer-floating";
                const img = new Image();
                img.alt = "";
                img.draggable = false;
                img.addEventListener("load", () => {
                    glyphDims.set(img.src, [img.naturalWidth, img.naturalHeight]);
                    if (ghost) position();
                });
                img.src = glyphUrl(el, sampleText(field));
                ghost.append(img);
                document.body.append(ghost);
                document.body.classList.add("designer-dragging");
            }
            stage.classList.toggle("drop-target", overCard(...point));
            position();
        };

        const finish = (drop) => {
            chip.removeEventListener("pointermove", move);
            chip.removeEventListener("pointerup", up);
            chip.removeEventListener("pointercancel", cancel);
            document.removeEventListener("keydown", esc);
            stage.classList.remove("drop-target");
            document.body.classList.remove("designer-dragging");
            if (!ghost) return; // no movement: the click handler adds the field
            ghost.remove();
            ghost = null;
            paletteDragEnd = performance.now();
            if (drop && overCard(...point)) {
                const r = bg.getBoundingClientRect();
                const s = scale();
                addField(field, (point[0] - r.left) / s, (point[1] - r.top) / s);
            }
        };
        const up = () => finish(true);
        const cancel = () => finish(false);
        const esc = (e) => { if (e.key === "Escape") finish(false); };

        chip.setPointerCapture(ev.pointerId);
        chip.addEventListener("pointermove", move);
        chip.addEventListener("pointerup", up);
        chip.addEventListener("pointercancel", cancel);
        document.addEventListener("keydown", esc);
    }

    function renderProps() {
        const el = card && selected ? find(selected) : null;
        $("props").classList.toggle("d-none", !el);
        $("props-empty").classList.toggle("d-none", !!el);
        if (!el) return;
        $("prop-name").textContent = data.fields[el.field].label;
        if (document.activeElement !== $("prop-prefix")) $("prop-prefix").value = el.prefix;
        $("prop-font").value = el.font;
        if (document.activeElement !== $("prop-size")) $("prop-size").value = el.size;
        $("prop-color").value = el.color;
        document.querySelectorAll('input[name="prop-align"]').forEach((r) => { r.checked = r.value === el.align; });
        syncXY(el);
        $("btn-apply-style").classList.toggle("d-none", !perQso(el.field));
    }

    function syncXY(el) {
        $("prop-x").value = el.x;
        $("prop-y").value = el.y;
    }

    function updateButtons() {
        $("btn-save").disabled = !card || !dirty;
        $("btn-preview").disabled = !card;
        const del = $("btn-delete");
        if (del) del.disabled = !data.card && !card;
    }

    function render() {
        const has = !!card;
        $("empty").classList.toggle("d-none", has);
        stage.classList.toggle("d-none", !has);
        $("stage-help").classList.toggle("d-none", !has);
        $("upload-label").textContent = has ? "Replace image" : "Upload image";
        $("rows-panel")?.classList.toggle("d-none", !has);
        $("copy-single")?.classList.toggle("d-none", !(isMulti && data.single));

        if (has) {
            if (bg.getAttribute("src") !== card.url) bg.src = card.url;
            $("template-info").textContent = `${card.layout.width} × ${card.layout.height} pixels`;
            if (isMulti) {
                $("rows").value = card.layout.rows;
                $("row-spacing").value = card.layout.row_spacing;
            }
            renderLayer();
        } else {
            $("template-info").textContent = "No image uploaded.";
        }
        renderPalette();
        renderProps();
        updateButtons();
    }

    function select(field) {
        selected = field;
        layer.querySelectorAll(".designer-el:not(.designer-ghost)").forEach((n) => {
            n.classList.toggle("selected", n.dataset.field === field);
        });
        renderProps();
    }

    // ---- editing ----------------------------------------------------------

    function newElement(field, x, y) {
        const isCall = field === "callsign";
        // New QSO fields copy the style of one already placed so rows match.
        const peer = !isCall && card.layout.elements.find((e) => perQso(e.field));
        const size = peer ? peer.size
            : clamp(Math.round(card.layout.height * (isCall ? 0.1 : 0.03)),
                data.limits.min_font_size, data.limits.max_font_size);
        return {
            field,
            x: Math.round(clamp(x, 0, card.layout.width)),
            y: Math.round(clamp(y - size / 2, 0, card.layout.height)),
            font: peer ? peer.font : (isCall ? data.defaults.callsign_font : data.defaults.font),
            size,
            color: peer ? peer.color : "#000000",
            align: isCall ? "center" : "left",
            prefix: "",
        };
    }

    /** Adds a field at (x, y), or at a sensible spot when no point is given. */
    function addField(field, x, y) {
        if (!card || find(field)) return;
        const W = card.layout.width;
        const H = card.layout.height;
        if (x === undefined) {
            if (field === "callsign") {
                [x, y] = [W / 2, H * 0.25];
            } else {
                const placed = card.layout.elements.filter((e) => perQso(e.field)).length;
                [x, y] = [W * 0.08, H * 0.55 + placed * H * 0.045];
            }
        }
        card.layout.elements.push(newElement(field, x, y));
        if (isMulti && !card.layout.row_spacing) {
            card.layout.row_spacing = Math.round(newElement(field, 0, 0).size * 1.3);
        }
        selected = field;
        markDirty();
        render();
        layer.querySelector(`.designer-el[data-field="${field}"][data-row="0"]`)?.focus({ preventScroll: true });
    }

    function removeField(field) {
        card.layout.elements = card.layout.elements.filter((e) => e.field !== field);
        if (selected === field) selected = null;
        markDirty();
        render();
    }

    /** Changes an element's style and redraws it. */
    function restyle(el, changes) {
        Object.assign(el, changes);
        markDirty();
        render();
    }
    const restyleSoon = debounce(() => render(), 300);

    // Dragging placed fields (pointer events work for mouse, pen and touch).
    layer.addEventListener("pointerdown", (ev) => {
        const node = ev.target.closest(".designer-el:not(.designer-ghost)");
        if (!node) {
            select(null);
            return;
        }
        ev.preventDefault();
        const el = find(node.dataset.field);
        select(el.field);
        node.focus({ preventScroll: true });

        const s = scale();
        const [sx, sy, ox, oy] = [ev.clientX, ev.clientY, el.x, el.y];
        let moved = false;
        node.setPointerCapture(ev.pointerId);

        const move = (e) => {
            if (!moved && Math.hypot(e.clientX - sx, e.clientY - sy) < 3) return;
            moved = true;
            node.classList.add("dragging");
            el.x = Math.round(clamp(ox + (e.clientX - sx) / s, 0, card.layout.width));
            el.y = Math.round(clamp(oy + (e.clientY - sy) / s, 0, card.layout.height));
            placeAll();
            syncXY(el);
        };
        const up = () => {
            node.removeEventListener("pointermove", move);
            node.removeEventListener("pointerup", up);
            node.removeEventListener("pointercancel", up);
            node.classList.remove("dragging");
            if (moved) markDirty();
        };
        node.addEventListener("pointermove", move);
        node.addEventListener("pointerup", up);
        node.addEventListener("pointercancel", up);
    });

    layer.addEventListener("keydown", (ev) => {
        const node = ev.target.closest(".designer-el:not(.designer-ghost)");
        if (!node) return;
        const el = find(node.dataset.field);
        const step = ev.shiftKey ? 10 : 1;
        const moves = { ArrowLeft: [-step, 0], ArrowRight: [step, 0], ArrowUp: [0, -step], ArrowDown: [0, step] };
        if (moves[ev.key]) {
            ev.preventDefault();
            el.x = clamp(el.x + moves[ev.key][0], 0, card.layout.width);
            el.y = clamp(el.y + moves[ev.key][1], 0, card.layout.height);
            placeAll();
            syncXY(el);
            markDirty();
        } else if (ev.key === "Delete" || ev.key === "Backspace") {
            ev.preventDefault();
            removeField(el.field);
        } else if (ev.key === "Escape") {
            node.blur();
            select(null);
        }
    });

    layer.addEventListener("focusin", (ev) => {
        const node = ev.target.closest(".designer-el:not(.designer-ghost)");
        if (node && node.dataset.field !== selected) select(node.dataset.field);
    });

    // Dropping an image file onto the card (or the empty upload area).
    const acceptsDrop = (e) => e.dataTransfer.types.includes("Files");

    for (const zone of [stage, $("empty")]) {
        zone.addEventListener("dragover", (e) => {
            if (!acceptsDrop(e)) return;
            e.preventDefault();
            e.dataTransfer.dropEffect = "copy";
            zone.classList.add("drop-target");
        });
        zone.addEventListener("dragleave", () => zone.classList.remove("drop-target"));
        zone.addEventListener("drop", (e) => {
            e.preventDefault();
            zone.classList.remove("drop-target");
            if (e.dataTransfer.files.length) {
                upload(e.dataTransfer.files[0]);
            }
        });
    }

    // Stop a file dropped beside the card from navigating away from the page.
    document.addEventListener("dragover", (e) => { if (e.dataTransfer.types.includes("Files")) e.preventDefault(); });
    document.addEventListener("drop", (e) => { if (e.dataTransfer.types.includes("Files")) e.preventDefault(); });

    // ---- properties panel -------------------------------------------------

    const fontSelect = $("prop-font");
    for (const f of data.fonts) fontSelect.add(new Option(f, f));

    const current = () => find(selected);

    $("prop-prefix").addEventListener("input", (e) => {
        current().prefix = e.target.value.slice(0, data.limits.max_prefix);
        markDirty();
        restyleSoon();
    });
    fontSelect.addEventListener("change", (e) => restyle(current(), { font: e.target.value }));
    $("prop-size").addEventListener("input", (e) => {
        const v = parseInt(e.target.value, 10);
        if (Number.isNaN(v) || v < data.limits.min_font_size || v > data.limits.max_font_size) return;
        current().size = v;
        markDirty();
        restyleSoon();
    });
    $("prop-color").addEventListener("input", (e) => {
        current().color = e.target.value;
        markDirty();
        restyleSoon();
    });
    document.querySelectorAll('input[name="prop-align"]').forEach((radio) => {
        radio.addEventListener("change", () => {
            // Keep the text where it is on the card; only the anchor moves.
            const el = current();
            const w = textWidth(el);
            const x = w === null ? el.x : Math.round(el.x + w * (ALIGN[radio.value] - ALIGN[el.align]));
            restyle(el, { align: radio.value, x: clamp(x, 0, card.layout.width) });
        });
    });
    for (const axis of ["x", "y"]) {
        $(`prop-${axis}`).addEventListener("input", (e) => {
            const v = parseInt(e.target.value, 10);
            if (Number.isNaN(v)) return;
            const max = axis === "x" ? card.layout.width : card.layout.height;
            current()[axis] = clamp(v, 0, max);
            placeAll();
            markDirty();
        });
    }
    $("btn-apply-style").addEventListener("click", () => {
        const src = current();
        for (const el of card.layout.elements) {
            if (perQso(el.field)) Object.assign(el, { font: src.font, size: src.size, color: src.color });
        }
        markDirty();
        render();
    });
    $("btn-remove").addEventListener("click", () => removeField(selected));

    if (isMulti) {
        $("rows").addEventListener("input", (e) => {
            const v = parseInt(e.target.value, 10);
            if (Number.isNaN(v) || v < 1 || v > data.limits.max_rows) return;
            card.layout.rows = v;
            markDirty();
            renderLayer();
        });
        $("row-spacing").addEventListener("input", (e) => {
            const v = parseInt(e.target.value, 10);
            if (Number.isNaN(v) || v < 0) return;
            card.layout.row_spacing = clamp(v, 0, card.layout.height);
            markDirty();
            placeAll();
        });
    }

    // ---- server actions ---------------------------------------------------

    async function upload(file) {
        if (!file) return;
        clearError();
        if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
            showError("The card image must be a JPEG, PNG or WebP file.");
            return;
        }
        setStatus("Uploading…");
        const fd = new FormData();
        fd.append("card", ctx);
        fd.append("template", file);
        try {
            const r = await fetch(`${API}?action=upload`, {
                method: "POST",
                credentials: "same-origin",
                headers: { "X-CSRF-Token": data.csrf },
                body: fd,
            });
            if (!r.ok) throw new Error(await errorText(r));
            const t = await r.json();

            if (!card) {
                card = {
                    template: t.template,
                    url: t.url,
                    layout: { width: t.width, height: t.height, rows: 4, row_spacing: 0, elements: [] },
                };
                card.layout.elements.push(newElement("callsign", t.width / 2, t.height * 0.25));
                selected = "callsign";
            } else {
                // A new image at a different size: keep the design in proportion.
                const fx = t.width / card.layout.width;
                const fy = t.height / card.layout.height;
                for (const el of card.layout.elements) {
                    el.x = Math.round(el.x * fx);
                    el.y = Math.round(el.y * fy);
                    el.size = clamp(Math.round(el.size * fy), data.limits.min_font_size, data.limits.max_font_size);
                }
                card.layout.row_spacing = Math.round(card.layout.row_spacing * fy);
                Object.assign(card, { template: t.template, url: t.url });
                Object.assign(card.layout, { width: t.width, height: t.height });
            }
            markDirty();
            render();
            setStatus("Image uploaded. Save the layout to use it.", "warn");
        } catch (e) {
            showError(`Upload failed: ${e.message}`);
        }
    }

    document.querySelectorAll(".upload-input").forEach((input) => {
        input.addEventListener("change", () => {
            upload(input.files[0]);
            input.value = "";
        });
    });

    $("btn-save").addEventListener("click", async () => {
        clearError();
        setStatus("Saving…");
        try {
            const r = await post("save", { card: ctx, template: card.template, layout: card.layout });
            card.layout = (await r.json()).layout;
            data.card = card;
            dirty = false;
            render();
            setStatus("Saved.", "ok");
        } catch (e) {
            showError(`Save failed: ${e.message}`);
        }
    });

    $("btn-preview").addEventListener("click", async () => {
        clearError();
        setStatus("Rendering preview…");
        try {
            const r = await post("preview", { card: ctx, template: card.template, layout: card.layout });
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = URL.createObjectURL(await r.blob());
            $("preview-img").src = previewUrl;
            bootstrap.Modal.getOrCreateInstance($("preview-modal")).show();
            setStatus(dirty ? "Unsaved changes" : "", dirty ? "warn" : "");
        } catch (e) {
            showError(`Preview failed: ${e.message}`);
        }
    });

    $("btn-copy-single")?.addEventListener("click", () => {
        card = structuredClone(data.single);
        card.layout.rows = 4;
        const first = card.layout.elements.find((e) => perQso(e.field));
        card.layout.row_spacing = first ? Math.round(first.size * 1.3) : Math.round(card.layout.height * 0.04);
        markDirty();
        render();
    });

    $("btn-delete")?.addEventListener("click", async () => {
        if (!confirm("Turn off multi-QSO cards? People will be able to print one QSO per card. " +
            "This deletes the multi-QSO layout.")) return;
        clearError();
        try {
            await post("delete", { card: ctx });
            card = null;
            data.card = null;
            selected = null;
            dirty = false;
            render();
            setStatus("Multi-QSO cards are turned off.", "ok");
        } catch (e) {
            showError(`Could not turn off multi-QSO cards: ${e.message}`);
        }
    });

    window.addEventListener("beforeunload", (e) => {
        if (dirty) {
            e.preventDefault();
            e.returnValue = "";
        }
    });

    bg.addEventListener("load", placeAll);
    new ResizeObserver(placeAll).observe(stage);

    render();
    if (!card) {
        setStatus(isMulti ? "Multi-QSO cards are off until you save a layout here." : "No card layout saved yet.");
    }
})();
