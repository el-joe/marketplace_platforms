/**
 * Page Builder v2 — section library modal: categories, search, template cards with wireframe thumbnails,
 * a detail view (desktop + mobile wireframes, blocks and what they need) and "Add to page".
 */
import { PB, h, icon, t, toast, errorMessage, spinner, trapFocus } from './util';
import { state } from './store';
import { miniWireframe, layoutFor } from './wireframe';
import { loadLibrary, addSection } from './actions';

let host;
let modal = null;
let releaseFocus = null;
let opener = null;
const view = { position: 0, category: 'all', query: '', selected: null, adding: false, error: null };

const CATEGORY_ICON = { all: 'grid', hero: 'photo', banners: 'layers', products: 'cart', discovery: 'search', engagement: 'mail', marketplace: 'users' };
const ORIGIN_CLASS = { noon: 'badge-primary', amazon: 'badge-warning', custom: 'badge-secondary', existing: 'badge-secondary' };

export function initLibrary(el) {
    host = el;
}

export async function openLibrary(position) {
    if (!PB.canManage || !state.page) return;
    if (!(await state.guard())) return;

    opener = document.activeElement;
    Object.assign(view, { position, category: 'all', query: '', selected: null, adding: false, error: null });
    draw();
    document.body.classList.add('overflow-hidden');

    if (!state.library) {
        try {
            await loadLibrary();
        } catch (error) {
            view.error = errorMessage(error);
        }
        if (modal) draw();
    }
}

function close() {
    if (!modal) return;
    releaseFocus?.();
    modal.remove();
    modal = null;
    document.body.classList.remove('overflow-hidden');
    document.removeEventListener('keydown', onKeydown, true);
    if (opener?.isConnected) opener.focus();
}

/** Templates matching the search; the category counters are computed from these. */
function searchMatches() {
    const query = view.query.trim().toLowerCase();

    return (state.library?.templates || []).filter((template) => !template.is_legacy
        && (query === '' || `${template.name} ${template.description} ${template.key} ${template.origin_label}`.toLowerCase().includes(query)));
}

function templates() {
    return searchMatches().filter((template) => view.category === 'all' || template.category === view.category);
}

function insertLabel() {
    if (view.position <= 0 || !state.sections.length) return t('library.insert_top');
    const before = state.sections[Math.min(view.position, state.sections.length) - 1];

    return t('library.insert_after', { name: before?.label || before?.template_name || '' });
}

function originBadge(template) {
    return h('span', { class: `badge ${ORIGIN_CLASS[template.origin] || 'badge-secondary'} pb2-chip` }, template.origin_label);
}

function card(template) {
    return h('button', {
        type: 'button',
        class: `pb2-lib-card${view.selected === template.key ? ' is-selected' : ''}`,
        dataset: { key: template.key },
        'aria-pressed': view.selected === template.key ? 'true' : 'false',
        onClick: () => {
            view.selected = template.key;
            draw({ focus: `.pb2-lib-detail .pb2-lib-add` });
        },
    },
        miniWireframe(layoutFor(template.layout, 'desktop'), 'md'),
        h('span', { class: 'pb2-lib-name' }, template.name),
        h('span', { class: 'pb2-lib-desc' }, template.description),
        h('span', { class: 'pb2-lib-meta' }, originBadge(template), h('span', { class: 'pb2-muted' }, t('library.blocks', { count: template.block_count }))),
    );
}

function slotNeeds(slot) {
    const count = slot.fixed_items
        ? t('library.fixed_items', { count: slot.fixed_items })
        : (slot.item_store && slot.max_items ? t('library.range_items', { min: slot.min_items ?? 0, max: slot.max_items }) : null);

    return [count, slot.needs && !String(slot.needs).startsWith('admin.') ? slot.needs : null].filter(Boolean).join(' · ');
}

function detail(template) {
    if (!template) {
        return h('aside', { class: 'pb2-lib-detail pb2-lib-detail--empty' }, icon('grid', 'pb2-empty-ico'), h('p', {}, t('library.pick')));
    }

    return h('aside', { class: 'pb2-lib-detail', 'aria-label': template.name },
        h('button', { type: 'button', class: 'pb2-textbtn pb2-lib-back', onClick: () => {
            const key = view.selected;
            view.selected = null;
            draw({ focus: `.pb2-lib-card[data-key="${key}"]` });
        } }, icon('chevron-left', 'pb2-ico pb2-flip'), t('library.back')),
        h('h3', { class: 'pb2-lib-title' }, template.name),
        h('div', { class: 'pb2-lib-meta' }, originBadge(template), h('code', { class: 'pb2-muted' }, template.key)),
        h('p', { class: 'pb2-lib-text' }, template.description),
        h('div', { class: 'pb2-lib-previews' },
            h('figure', { class: 'pb2-lib-preview pb2-lib-preview--desktop' }, h('figcaption', {}, t('devices.desktop')), miniWireframe(layoutFor(template.layout, 'desktop'), 'lg')),
            h('figure', { class: 'pb2-lib-preview pb2-lib-preview--mobile' }, h('figcaption', {}, t('devices.mobile')), miniWireframe(layoutFor(template.layout, 'mobile'), 'lg')),
        ),
        h('h4', { class: 'pb2-group-title' }, t('library.blocks_title')),
        h('ol', { class: 'pb2-lib-slots' }, template.slots.map((slot, index) => h('li', {},
            h('span', { class: 'pb2-lib-slotnum' }, String(index + 1)),
            h('span', {}, h('strong', {}, slot.label), h('small', {}, slotNeeds(slot) || slot.kind_label)),
        ))),
        state.page?.new_sections_hidden ? h('div', { class: 'pb2-notice pb2-notice--info' }, icon('info'), h('p', {}, t('library.hidden_hint'))) : null,
        h('div', { class: 'pb2-lib-detail-foot' },
            h('span', { class: 'pb2-muted' }, insertLabel()),
            h('button', { type: 'button', class: 'btn-primary pb2-lib-add', disabled: view.adding, onClick: () => add(template) }, view.adding ? spinner() : icon('plus'), t(view.adding ? 'library.adding' : 'library.add')),
        ),
    );
}

async function add(template) {
    if (view.adding) return;
    view.adding = true;
    draw();
    try {
        const hidden = state.page?.new_sections_hidden;
        await addSection(template.key, view.position);
        opener = null;
        close();
        if (hidden) toast.info(t('library.hidden_hint'));
    } catch (error) {
        view.adding = false;
        draw();
        toast.error(errorMessage(error));
    }
}

function draw({ focus = null } = {}) {
    const library = state.library;
    const list = library ? templates() : [];
    const selected = (library?.templates || []).find((template) => template.key === view.selected) || null;
    const matches = library ? searchMatches() : [];
    const categories = library ? [
        { key: 'all', label: t('library.all'), count: matches.length },
        ...library.categories.filter((category) => category.in_library && category.count > 0)
            .map((category) => ({ ...category, count: matches.filter((template) => template.category === category.key).length })),
    ] : [];
    const searching = view.query.trim() !== '';
    const keepSearchFocus = modal && document.activeElement?.classList.contains('pb2-lib-search-input');
    const gridScroll = modal?.querySelector('.pb2-lib-main')?.scrollTop || 0;

    const search = h('input', {
        type: 'search',
        class: 'pb2-lib-search-input',
        placeholder: t('library.search'),
        'aria-label': t('library.search'),
        value: view.query,
        onInput: (event) => {
            view.query = event.target.value;
            draw();
        },
    });

    let main;
    if (view.error) {
        main = h('div', { class: 'pb2-empty' }, icon('warning', 'pb2-empty-ico'), h('p', { class: 'pb2-empty-title' }, t('errors.load_title')), h('p', {}, view.error),
            h('button', { type: 'button', class: 'btn-secondary btn-sm', onClick: () => {
                view.error = null;
                draw();
                loadLibrary().catch((error) => { view.error = errorMessage(error); }).finally(() => modal && draw());
            } }, t('actions.retry')));
    } else if (!library) {
        main = h('div', { class: 'pb2-lib-grid', 'aria-busy': 'true' }, Array.from({ length: 9 }, () => h('div', { class: 'pb2-lib-card pb2-lib-card--skeleton' }, h('span', { class: 'pb2-skel pb2-skel--wf' }), h('span', { class: 'pb2-skel pb2-skel--line' }), h('span', { class: 'pb2-skel pb2-skel--line pb2-skel--short' }))));
    } else if (!list.length) {
        main = h('div', { class: 'pb2-empty' }, icon('search', 'pb2-empty-ico'), h('p', { class: 'pb2-empty-title' }, t('library.no_results')), h('p', {}, t('library.no_results_text')));
    } else {
        main = h('div', { class: 'pb2-lib-grid' }, list.map(card));
    }

    const next = h('div', { class: 'pb2-modal-backdrop', onMousedown: (event) => event.target === next && close() },
        h('div', { class: `pb2-modal pb2-lib${selected ? ' has-detail' : ''}`, role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'pb2-lib-title' },
            h('header', { class: 'pb2-lib-head' },
                h('h2', { id: 'pb2-lib-title', class: 'pb2-lib-heading' }, t('library.title')),
                h('div', { class: 'pb2-lib-search' }, icon('search'), search),
                h('span', { class: 'pb2-lib-insert pb2-muted' }, insertLabel()),
                h('button', { type: 'button', class: 'pb2-iconbtn pb2-lib-close', 'aria-label': t('actions.close'), onClick: close }, icon('x')),
            ),
            h('div', { class: 'pb2-lib-body' },
                h('nav', { class: 'pb2-lib-cats', 'aria-label': t('library.categories') },
                    h('span', { class: 'pb2-lib-cats-title' }, t('library.categories')),
                    library ? categories.map((category) => h('button', {
                        type: 'button',
                        class: `pb2-lib-cat${view.category === category.key ? ' is-active' : ''}`,
                        disabled: category.count === 0 && view.category !== category.key,
                        'aria-current': view.category === category.key ? 'true' : null,
                        dataset: { category: category.key },
                        onClick: () => {
                            view.category = category.key;
                            draw({ focus: `.pb2-lib-cat[data-category="${category.key}"]` });
                        },
                    }, icon(CATEGORY_ICON[category.key] || 'grid'), h('span', { class: 'pb2-lib-catname' }, category.label), h('span', { class: 'pb2-lib-count' }, String(category.count))))
                        : Array.from({ length: 6 }, () => h('span', { class: 'pb2-skel pb2-skel--line' })),
                ),
                h('div', { class: 'pb2-lib-main' },
                    library && !view.error ? h('div', { class: 'pb2-lib-mainhead' },
                        h('strong', {}, searching ? t('library.search_results') : (categories.find((category) => category.key === view.category)?.label || '')),
                        h('span', { class: 'pb2-muted' }, t('library.count', { count: list.length })),
                    ) : null,
                    main,
                ),
                detail(selected),
            ),
        ),
    );

    const first = !modal;
    if (modal) {
        releaseFocus?.();
        modal.replaceWith(next);
    } else {
        host.append(next);
        document.addEventListener('keydown', onKeydown, true);
    }
    modal = next;
    releaseFocus = trapFocus(modal);
    modal.querySelector('.pb2-lib-main').scrollTop = gridScroll;

    if (focus) modal.querySelector(focus)?.focus();
    else if (first || keepSearchFocus) {
        const input = modal.querySelector('.pb2-lib-search-input');
        input.focus();
        input.setSelectionRange(input.value.length, input.value.length);
    }
}

function onKeydown(event) {
    if (!modal) return;

    if (event.key === 'Escape') {
        event.preventDefault();
        event.stopPropagation();
        close();

        return;
    }

    const cards = [...modal.querySelectorAll('.pb2-lib-card[data-key]')];
    const current = cards.indexOf(document.activeElement);
    const inSearch = document.activeElement?.classList.contains('pb2-lib-search-input');

    if (inSearch && event.key === 'ArrowDown' && cards.length) {
        event.preventDefault();
        cards[0].focus();

        return;
    }
    if (current === -1 || !['ArrowRight', 'ArrowLeft', 'ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) return;

    event.preventDefault();
    const top = cards[current].offsetTop;
    const perRow = Math.max(1, cards.filter((el) => el.offsetTop === cards[0].offsetTop).length);
    const forward = document.documentElement.dir === 'rtl' ? 'ArrowLeft' : 'ArrowRight';
    const backward = forward === 'ArrowRight' ? 'ArrowLeft' : 'ArrowRight';
    let target = current;
    if (event.key === forward) target = current + 1;
    else if (event.key === backward) target = current - 1;
    else if (event.key === 'ArrowDown') target = current + perRow;
    else if (event.key === 'ArrowUp') target = current - perRow;
    else if (event.key === 'Home') target = 0;
    else if (event.key === 'End') target = cards.length - 1;

    if (target < 0 && event.key === 'ArrowUp' && top === cards[0].offsetTop) {
        modal.querySelector('.pb2-lib-search-input')?.focus();

        return;
    }
    cards[Math.max(0, Math.min(cards.length - 1, target))]?.focus();
}
