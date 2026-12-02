/**
 * Page Builder — redesign presentation layer (2026-12).
 *
 * Imported by page-builder.js. Everything here is visual / navigational:
 *   - library search + display categories, "Section" card (clicks the existing #add-section-btn)
 *   - device-width toggle for the canvas outline (no data involved)
 *   - page status pill, context badge, save-state indicator for the existing autosave
 *   - canvas loading / error / empty states, pane switcher below lg
 *   - properties grouping (Content / Media / Layout & display / Visibility & schedule / Advanced)
 *     done with CSS `order` + collapsible headings ONLY: inputs are never moved, renamed,
 *     re-created or given new values, so collectFormData() sees the exact same DOM order.
 *   - keyboard shortcuts that call existing handlers (Ctrl/Cmd+S flushes the pending autosave
 *     through the same saveConfig(); Esc closes; "/" focuses search; ↑/↓ select blocks).
 *
 * Session Undo/Redo is intentionally NOT implemented — see docs/design-refactor/07-page-builder.md.
 */

import $ from 'jquery';

const UI = () => window.PB_UI || {};
const CONFIG_INPUTS = '#config-form-body form[data-config-form] :input';
const narrow = () => window.matchMedia('(max-width: 1023.98px)').matches;

const store = {
    get(key, fallback = null) {
        try { return window.localStorage.getItem(`pb.${key}`) ?? fallback; } catch (_) { return fallback; }
    },
    set(key, value) {
        try { window.localStorage.setItem(`pb.${key}`, value); } catch (_) { /* private mode */ }
    },
};

const ui = {
    pending: false,
    inflight: 0,
    failed: false,
    pageStatus: null,
};

/* ─── Save state indicator ──────────────────────────────────────────────── */
function setSaveState(stateName) {
    const el = document.getElementById('pb-save-state');
    if (!el) return;
    const text = {
        pending: UI().savePending,
        saving: UI().saving,
        saved: `${UI().saved || 'Saved'} · ${new Date().toLocaleTimeString(document.documentElement.lang || undefined, { hour: '2-digit', minute: '2-digit' })}`,
        failed: UI().saveFailed,
        idle: UI().saveIdle,
    }[stateName] || '';
    el.dataset.state = stateName;
    el.querySelector('[data-pb-save-text]').textContent = text;
    el.title = ui.pageStatus === 'published' ? (UI().saveLiveHint || '') : (UI().saveDraftHint || '');
    el.classList.toggle('hidden', !document.body.dataset.pbPageLoaded);
}

$(document).on('input change', CONFIG_INPUTS, () => {
    ui.pending = true;
    setSaveState('pending');
});

const TRACK_EXCLUDE = /\/(publish|clear-cache|copy-to-countries|search)\b/;
$(document).on('ajaxSend', (_e, _xhr, settings) => {
    const method = String(settings.type || 'GET').toUpperCase();
    if (method === 'GET' || !/\/page-builder\//.test(settings.url || '') || TRACK_EXCLUDE.test(settings.url)) return;
    settings.pbTracked = true;
    if (/\/blocks\/[^/]+\/config$/.test(settings.url)) ui.pending = false;
    ui.inflight += 1;
    setSaveState('saving');
});
$(document).on('ajaxComplete', (_e, xhr, settings) => {
    if (!settings.pbTracked) return;
    ui.inflight = Math.max(0, ui.inflight - 1);
    if (xhr.status >= 400 || xhr.status === 0) ui.failed = true;
    if (ui.inflight === 0) {
        setSaveState(ui.failed ? 'failed' : (ui.pending ? 'pending' : 'saved'));
        ui.failed = false;
    }
});

/** Flush the debounced autosave through the existing saveConfig() (page-builder.js listens for pb:flush-save). */
function flushPendingSave() {
    if (!ui.pending) return false;
    document.dispatchEvent(new CustomEvent('pb:flush-save'));
    return true;
}

/* ─── Page meta: status pill, context badge, frame bar ──────────────────── */
function renderPageMeta(page) {
    const pill = document.getElementById('pb-status-pill');
    const badge = document.getElementById('page-context-badge');
    const url = document.querySelector('[data-pb-frame-url]');
    if (!page) {
        ui.pageStatus = null;
        delete document.body.dataset.pbPageLoaded;
        pill?.classList.add('hidden');
        if (badge) badge.textContent = '';
        if (url) url.textContent = '';
        document.getElementById('pb-save-state')?.classList.add('hidden');
        return;
    }
    ui.pageStatus = page.status || null;
    document.body.dataset.pbPageLoaded = '1';
    if (pill) {
        pill.dataset.status = page.status || '';
        pill.textContent = (UI().status || {})[page.status] || page.status || '';
        pill.classList.toggle('hidden', !page.status);
    }
    if (badge) {
        badge.textContent = [page.page_type, page.country_name || page.country_code, page.version ? `v${page.version}` : null]
            .filter(Boolean).join(' · ');
    }
    if (url) url.textContent = `${(page.country_code || '').toLowerCase()} / ${page.slug || page.page_type || ''}`;
    if (!ui.pending && !ui.inflight) setSaveState('idle');
}

/* ─── Canvas states ─────────────────────────────────────────────────────── */
const $frame = () => $('[data-pb-frame]');
function setCanvasState(stateName) {
    const $f = $frame();
    $f.toggleClass('is-loading', stateName === 'loading').toggleClass('is-error', stateName === 'error');
    $('#pb-canvas-loading').toggleClass('hidden', stateName !== 'loading');
    $('#pb-canvas-error').toggleClass('hidden', stateName !== 'error');
    $('.pb-canvas').attr('aria-busy', stateName === 'loading' ? 'true' : 'false');
}

document.addEventListener('pb:page-loading', () => setCanvasState('loading'));
document.addEventListener('pb:page-loaded', (e) => {
    setCanvasState('ready');
    const res = e.detail || {};
    renderPageMeta(res.page);
    const empty = !(res.sections || []).length && !(res.blocks || []).length;
    $('[data-pb-empty-title]').text(empty ? UI().emptyPageTitle : UI().emptyTitle);
});
document.addEventListener('pb:page-load-failed', () => {
    setCanvasState('error');
    $('#canvas-empty').addClass('hidden');
});
document.addEventListener('pb:page-cleared', () => {
    setCanvasState('ready');
    renderPageMeta(null);
    $('[data-pb-empty-title]').text(UI().emptyTitle);
});
$(document).on('click', '[data-pb-retry]', () => $('#page-select').trigger('change'));

/* ─── Device-width toggle (outline only) ────────────────────────────────── */
function setDevice(device) {
    if (!['desktop', 'tablet', 'mobile'].includes(device)) device = 'desktop';
    $('.pb-shell').attr('data-pb-device', device);
    $('.pb-device-btn').each(function () {
        $(this).attr('aria-pressed', String($(this).data('pb-device') === device));
    });
    $('[data-pb-frame-device]').text((UI().devices || {})[device] || device);
    store.set('device', device);
}
$(document).on('click', '.pb-device-btn', function () { setDevice($(this).data('pb-device')); });

/* ─── Pane switcher (< lg) ──────────────────────────────────────────────── */
function setPane(pane) {
    $('#pb-editor').attr('data-pb-mobile-pane', pane);
    $('[data-pb-pane-tab]').each(function () {
        $(this).attr('aria-pressed', String($(this).data('pb-pane-tab') === pane));
    });
}
$(document).on('click', '[data-pb-pane-tab]', function () { setPane($(this).data('pb-pane-tab')); });

/* ─── Library: search + section card ────────────────────────────────────── */
function normalise(str) {
    return String(str || '').toLowerCase().replace(/[ً-ْـ]/g, '').trim();
}
function filterLibrary(query) {
    const terms = normalise(query).split(/\s+/).filter(Boolean);
    let total = 0;
    $('[data-pb-lib-cat]').each(function () {
        let visible = 0;
        $(this).find('[data-pb-lib-item]').each(function () {
            const hay = normalise(this.getAttribute('data-pb-search'));
            const match = terms.every((t) => hay.includes(t));
            this.classList.toggle('hidden', !match);
            if (match) visible += 1;
        });
        this.classList.toggle('hidden', visible === 0);
        $(this).find('[data-pb-cat-count]').text(visible);
        total += visible;
    });
    const $empty = $('#pb-library-empty');
    if ($empty.length && $('[data-pb-lib-item]').length) $empty.toggleClass('hidden', total > 0);
}
$(document).on('input', '#pb-library-search', function () { filterLibrary(this.value); });
$(document).on('click', '[data-pb-add-section]', () => {
    $('#add-section-btn').trigger('click');
});
// On narrow screens a library click jumps back to the canvas so the result is visible.
$(document).on('click', '.palette-btn', () => { if (narrow()) setPane('canvas'); });

/* ─── Properties panel grouping (visual only) ───────────────────────────── */
const GROUPS = ['content', 'media', 'layout', 'visibility', 'advanced'];
const LAYOUT_NAME = /^(items_per_row|rows_count|max_products|max_items|max_items_shown|max_terms|card_style|scrollable_row|scrollable|columns|rows|grid_cols|grid_rows|aspect_ratio|mobile_aspect_ratio|height_desktop|transition|show_dots|show_arrows|loop|autoplay|autoplay_seconds|muted|image_shape|size_preset|text_align|max_width|style|margin_top|margin_bottom|color|text_color|show_[a-z_]+|background_color)$/;
const MEDIA_NAME = /^(video_url|poster_url(_en|_ar)?|image_url(_en|_ar)?|[a-z_]*file_id[a-z_]*)$/;

function classify(el) {
    if (el.matches('[data-visibility-section]') || el.querySelector('[name^="__vis_"]')) return 'visibility';
    if (el.matches('[name="__raw_json"]') || el.querySelector('[name="__raw_json"]')) return 'advanced';
    const named = [...(el.matches('[name]') ? [el] : []), ...el.querySelectorAll('[name]')]
        .map((f) => f.getAttribute('name'))
        .filter((n) => n && n !== '_token');
    if (named.some((n) => n.includes('['))) return 'content';
    if (el.matches('[data-media-field]') || el.querySelector('[data-media-field], [data-slides-list], [data-ad-images-panel]')
        || named.some((n) => MEDIA_NAME.test(n))) return 'media';
    if (named.length && named.every((n) => LAYOUT_NAME.test(n))) return 'layout';
    if (named.length || el.querySelector('[data-block-products-list], [data-block-categories-list], [data-block-sellers-list], [data-block-brands-list]')) return 'content';
    return null; // notes / wrappers without fields follow their neighbour
}

function groupConfigForm() {
    const form = document.querySelector('#config-form-body form[data-config-form]');
    if (!form || form.classList.contains('pb-grouped')) return;

    const children = [...form.children].filter((el) => !(el.matches('input[type="hidden"][name="_token"]')));
    const groups = children.map(classify);
    // Field-less elements take the group of the next element that has one (else the previous one).
    for (let i = 0; i < groups.length; i++) {
        if (groups[i]) continue;
        const next = groups.slice(i + 1).find(Boolean);
        const prev = groups.slice(0, i).reverse().find(Boolean);
        groups[i] = next || prev || 'content';
    }

    const present = GROUPS.filter((g) => groups.includes(g));
    if (present.length < 2) return; // nothing to organise

    form.classList.add('pb-grouped');
    children.forEach((el, i) => {
        el.setAttribute('data-pb-group', groups[i]);
        el.style.order = String(GROUPS.indexOf(groups[i]) * 100 + 1);
    });

    const titles = UI().groups || {};
    present.forEach((g) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'pb-prop-group';
        btn.setAttribute('data-pb-group-toggle', g);
        btn.setAttribute('aria-expanded', 'true');
        btn.style.order = String(GROUPS.indexOf(g) * 100);
        btn.innerHTML = `<span class="pb-prop-group-dot" data-group="${g}" aria-hidden="true"></span>`
            + '<span class="pb-prop-group-title"></span>'
            + '<svg class="pb-prop-group-chev" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.17l3.71-3.94a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd"/></svg>';
        btn.querySelector('.pb-prop-group-title').textContent = titles[g] || g;
        form.insertBefore(btn, form.firstChild);
    });

    // Restore collapsed groups after the existing init chain (Alpine → Select2 → flatpickr → values → Summernote)
    // has run on visible fields, so widgets never measure a hidden container.
    setTimeout(() => {
        present.forEach((g) => { if (store.get(`group.${g}`) === 'closed') toggleGroup(form, g, false); });
    }, 60);
}

function toggleGroup(form, group, open) {
    const btn = form.querySelector(`[data-pb-group-toggle="${group}"]`);
    if (!btn) return;
    const isOpen = open ?? btn.getAttribute('aria-expanded') !== 'true';
    btn.setAttribute('aria-expanded', String(isOpen));
    form.classList.toggle(`pb-collapsed-${group}`, !isOpen);
    store.set(`group.${group}`, isOpen ? 'open' : 'closed');
}

$(document).on('click', '[data-pb-group-toggle]', function () {
    toggleGroup(this.closest('form'), this.getAttribute('data-pb-group-toggle'));
});

document.addEventListener('pb:config-form-inserted', (e) => {
    groupConfigForm();
    const icon = $(`.block-card[data-block-id="${e.detail?.blockId}"] .block-icon`).html() || '';
    $('[data-pb-inspector-icon]').html(icon);
    if (narrow()) setPane('properties');
});
document.addEventListener('pb:config-closed', () => {
    ui.pending = false;
    $('[data-pb-inspector-icon]').empty();
    if (document.body.dataset.pbPageLoaded) setSaveState(ui.inflight ? 'saving' : 'idle');
    if (narrow() && $('#pb-editor').attr('data-pb-mobile-pane') === 'properties') setPane('canvas');
});

/* ─── Keyboard shortcuts ────────────────────────────────────────────────── */
function isTyping(el) {
    return !!el && (el.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName) || !!el.closest?.('.note-editable'));
}
const openModal = () => document.querySelector('.modal-backdrop.flex, [role="dialog"].flex');
const drawerOpen = () => ['section-drawer', 'version-drawer'].some((id) => {
    const el = document.getElementById(id);
    return el && el.style.display !== 'none';
});

function selectSibling(step) {
    const cards = [...document.querySelectorAll('#sections-container .block-card, #block-canvas .block-card')];
    if (!cards.length) return;
    const idx = cards.findIndex((c) => c.classList.contains('is-selected'));
    const next = cards[idx === -1 ? (step > 0 ? 0 : cards.length - 1) : Math.min(cards.length - 1, Math.max(0, idx + step))];
    if (!next || next.classList.contains('is-selected')) return;
    flushPendingSave();
    next.click();
    next.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
}

document.addEventListener('keydown', (e) => {
    if (!document.getElementById('pb-editor')) return;
    const mod = e.ctrlKey || e.metaKey;

    if (mod && !e.altKey && !e.shiftKey && e.key.toLowerCase() === 's') {
        e.preventDefault();
        if (!flushPendingSave() && window.Toast?.info && document.body.dataset.pbPageLoaded) {
            window.Toast.info(UI().nothingToSave || 'Saved');
        }
        return;
    }

    if (e.key === 'Escape') {
        if (document.querySelector('.swal2-container') || document.querySelector('.select2-container--open')) return;
        const pop = document.querySelector('.palette-info-popover.is-open');
        if (pop) { pop.classList.remove('is-open'); return; }
        const help = document.querySelector('.pb-shortcuts[open]');
        if (help) { help.removeAttribute('open'); return; }
        const modal = openModal();
        if (modal && modal.id) { $(modal).modal('close'); return; }
        if (drawerOpen()) return; // Alpine drawers close themselves on Esc
        const search = document.getElementById('pb-library-search');
        if (document.activeElement === search && search.value) {
            search.value = ''; filterLibrary(''); return;
        }
        if (!$('#config-panel').hasClass('hidden')) {
            flushPendingSave();
            $('#close-config-btn').trigger('click');
            return;
        }
        if (narrow()) setPane('canvas');
        return;
    }

    if (mod || e.altKey || isTyping(e.target) || openModal() || drawerOpen()) return;

    if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && !e.target.closest?.('.pb-library, .pb-inspector')) {
        if (!document.querySelector('.block-card')) return;
        e.preventDefault();
        selectSibling(e.key === 'ArrowDown' ? 1 : -1);
    }
});

// "/" focuses the library search. Capture phase so it takes precedence over the layout's global
// "/" → sidebar-search shortcut on this screen only (Ctrl/Cmd+K still opens the sidebar search).
window.addEventListener('keydown', (e) => {
    if (e.key !== '/' || !document.getElementById('pb-editor')) return;
    if (e.ctrlKey || e.metaKey || e.altKey || isTyping(e.target) || openModal() || drawerOpen()) return;
    e.preventDefault();
    e.stopPropagation();
    if (narrow()) setPane('library');
    document.getElementById('pb-library-search')?.focus();
}, true);

// Close the shortcuts popover on outside click.
document.addEventListener('click', (e) => {
    const help = document.querySelector('.pb-shortcuts[open]');
    if (help && !help.contains(e.target)) help.removeAttribute('open');
});

/* ─── Boot ──────────────────────────────────────────────────────────────── */
$(() => {
    if (!document.getElementById('pb-editor')) return;
    setDevice(store.get('device', 'desktop'));
    setPane('canvas');
});
