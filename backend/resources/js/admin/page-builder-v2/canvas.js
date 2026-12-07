/**
 * Page Builder v2 — center canvas: every section drawn from its template `layout[device]`
 * with real images where set and role-styled placeholders otherwise. Clicking a cell selects that block.
 */
import { PB, h, icon, t, isBlocking } from './util';
import { state, on, select } from './store';
import { layoutFor, canvasGrid } from './wireframe';
import { openLibrary } from './library';

let root;

const ROW_HEIGHT = { desktop: 54, tablet: 50, mobile: 46 };
const ROLE_ICON = { slider: 'photo', image: 'photo', products: 'cart', categories: 'grid', brands: 'tag', text: 'text', countdown: 'clock', video: 'play', form: 'mail', chips: 'search', avatars: 'users' };

const lang = () => (document.documentElement.lang === 'ar' ? 'ar' : 'en');

/** Localised value of a bilingual field (`title` → title_ar / title_en) with fallback to the other language. */
export function localized(values, name) {
    if (!values) return '';
    const first = lang();
    const second = first === 'ar' ? 'en' : 'ar';

    return values[`${name}_${first}`] || values[`${name}_${second}`] || '';
}

/** Best image URL of an item for the current device and admin language. */
export function itemImage(slot, item) {
    if (!item) return null;
    const field = (slot.item_fields || []).find((candidate) => candidate.type === 'image_i18n');
    const keys = field?.keys || {};
    const first = lang();
    const second = first === 'ar' ? 'en' : 'ar';
    const order = state.device === 'mobile'
        ? [`mobile_${first}`, `mobile_${second}`, first, second]
        : [first, second, `mobile_${first}`, `mobile_${second}`];

    for (const role of order) {
        const url = keys[role] ? item.images?.[keys[role]] : null;
        if (url) return url;
    }

    return item.thumbnail || null;
}

function image(url, alt = '') {
    return h('img', { class: 'pb2-cv-img', src: url, alt, loading: 'lazy', draggable: 'false' });
}

function placeholder(role, label, detail = null, extra = null) {
    return h('span', { class: 'pb2-cv-ph' },
        icon(ROLE_ICON[role] || 'grid', 'pb2-cv-ph-ico'),
        h('span', { class: 'pb2-cv-ph-label' }, label),
        detail ? h('span', { class: 'pb2-cv-ph-detail' }, detail) : null,
        extra,
    );
}

function tag(text, variant = '') {
    return h('span', { class: `pb2-cv-tag${variant ? ' pb2-cv-tag--' + variant : ''}` }, text);
}

function tileBody(slot, item, cell) {
    if (!item) return placeholder(cell.role, t('canvas.empty_item'), null);

    const url = itemImage(slot, item);
    const caption = localized(item.values, 'title') || localized(item.values, 'label');

    return [
        url ? image(url, caption) : placeholder(cell.role, caption || item.label, String(slot.item_store).startsWith('config:items') ? null : t('canvas.no_image')),
        tag(item.label),
        url && caption ? h('span', { class: 'pb2-cv-caption' }, caption) : null,
        item.is_active === false ? tag(t('canvas.item_off'), 'muted') : null,
    ];
}

function sliderBody(slot) {
    const slides = slot.items || [];
    const selected = state.selection.slotKey === slot.key && state.selection.item != null ? slides[state.selection.item] : null;
    const slide = selected || slides[0];
    const url = itemImage(slot, slide);
    const title = slide ? localized(slide.values, 'title') : '';
    const count = slides.length;

    return [
        url ? image(url, title) : placeholder('slider', slot.label, t('canvas.no_image')),
        tag(`${slot.label} · ${t('canvas.slides', { count })}`),
        url && title ? h('span', { class: 'pb2-cv-caption pb2-cv-caption--lg' }, title) : null,
        count > 1 ? h('span', { class: 'pb2-cv-dots', 'aria-hidden': 'true' }, slides.slice(0, 8).map((row) => h('i', { class: row === slide ? 'is-on' : '' }))) : null,
    ];
}

function bannerBody(slot) {
    const banner = slot.banner;
    const url = banner ? ((lang() === 'ar' ? banner.image_url_ar : null) || banner.image_url || banner.mobile_image_url) : null;

    return [
        url ? image(url, banner.name) : placeholder('image', slot.label, t(banner ? 'canvas.banner_no_image' : 'canvas.banner_missing')),
        tag(banner ? banner.name : slot.label),
    ];
}

/** A block whose tiles all live in one cell (promo-tile cards, carousels, quick entries, value props). */
function itemsBody(slot, cell) {
    const items = (slot.items || []).filter((item) => !item.is_extra);
    const cols = cell.inner?.cols || Math.min(Math.max(items.length, 1), state.device === 'mobile' ? 3 : 8);
    const limit = cell.inner ? cell.inner.cols * cell.inner.rows : cols;
    const title = localized(slot.config, 'title');

    return h('span', { class: 'pb2-cv-card' },
        h('span', { class: 'pb2-cv-card-title' }, title || slot.label),
        h('span', { class: 'pb2-cv-tiles', style: { gridTemplateColumns: `repeat(${cols}, minmax(0, 1fr))` } },
            items.slice(0, limit).map((item) => {
                const url = itemImage(slot, item);
                const caption = localized(item.values, 'label') || localized(item.values, 'title');

                return h('span', { class: `pb2-cv-tile${state.selection.slotKey === slot.key && state.selection.item === item.index ? ' is-active' : ''}` },
                    url ? image(url, caption) : h('span', { class: 'pb2-cv-tile-ph' }, icon('photo')),
                    caption ? h('span', { class: 'pb2-cv-tile-cap' }, caption) : null,
                );
            }),
        ),
    );
}

function productsBody(slot, cell) {
    const data = slot.products;
    const cols = cell.inner?.cols || (state.device === 'mobile' ? 2 : state.device === 'tablet' ? 4 : 6);
    const rows = cell.inner?.rows || 1;
    const thumbs = data?.thumbnails || [];
    const sourceField = (slot.fields || []).find((field) => field.name === 'source');
    const source = sourceField?.options?.find((option) => option.value === data?.source)?.label;
    const title = localized(slot.config, 'title');
    const count = data ? data.count : (slot.preview?.count ?? null);
    const summary = [
        count === null ? null : (data?.saved > count ? t('canvas.products_of', { count, saved: data.saved }) : t('canvas.products', { count })),
        source ? t('canvas.source', { source }) : null,
        slot.preview?.sale ? localized({ n_en: slot.preview.sale.title?.en, n_ar: slot.preview.sale.title?.ar }, 'n') : null,
    ].filter(Boolean).join(' · ');

    return h('span', { class: 'pb2-cv-card pb2-cv-card--products' },
        h('span', { class: 'pb2-cv-card-title' }, title || slot.label, summary ? h('small', {}, summary) : null),
        h('span', { class: 'pb2-cv-tiles', style: { gridTemplateColumns: `repeat(${cols}, minmax(0, 1fr))`, gridTemplateRows: `repeat(${rows}, minmax(0, 1fr))` } },
            Array.from({ length: cols * rows }, (_, index) => h('span', { class: 'pb2-cv-product' },
                thumbs[index] ? image(thumbs[index]) : h('span', { class: 'pb2-cv-tile-ph' }),
                h('i', {}), h('i', { class: 'is-short' }),
            )),
        ),
    );
}

function circlesBody(slot, rows) {
    const title = localized(slot.config, 'title');
    const summary = slot.categories
        ? `${t('canvas.categories', { count: slot.categories.count })} · ${t(slot.categories.automatic ? 'canvas.automatic' : 'canvas.manual')}`
        : t('canvas.brands', { count: slot.brands?.count ?? 0 });
    const max = state.device === 'mobile' ? 5 : state.device === 'tablet' ? 8 : 12;

    return h('span', { class: 'pb2-cv-card pb2-cv-card--circles' },
        h('span', { class: 'pb2-cv-card-title' }, title || slot.label, h('small', {}, summary)),
        h('span', { class: 'pb2-cv-circles' },
            rows.length
                ? rows.slice(0, max).map((row) => h('span', { class: 'pb2-cv-circle', title: row.name || '' },
                    row.image ? image(row.image, row.name || '') : h('span', { class: 'pb2-cv-circle-ph' }, (row.name || '?').trim().charAt(0)),
                    h('em', {}, row.name || ''),
                ))
                : Array.from({ length: Math.min(max, 6) }, () => h('span', { class: 'pb2-cv-circle' }, h('span', { class: 'pb2-cv-circle-ph' }))),
        ),
    );
}

function schematicBody(slot, cell) {
    const preview = slot.preview || {};
    const title = localized(slot.config, 'title');

    switch (cell.role) {
        case 'countdown':
            return placeholder('countdown', title || slot.label, preview.ends_at ? t('canvas.ends_at', { date: new Date(preview.ends_at).toLocaleString(lang()) }) : t('canvas.no_end_date'),
                h('span', { class: 'pb2-cv-timer', dir: 'ltr' }, ['00', '00', '00', '00'].map((digits) => h('b', {}, digits))));
        case 'video':
            return placeholder('video', title || slot.label, slot.config?.video_url || t('canvas.no_video'));
        case 'form':
            return placeholder('form', title || slot.label, localized(slot.config, 'subtitle') || null, h('span', { class: 'pb2-cv-input' }, h('i', {}), h('b', {})));
        case 'chips':
            return placeholder('chips', title || slot.label, null,
                h('span', { class: 'pb2-cv-chips' }, ((preview.terms || []).length ? preview.terms : ['', '', '', '']).slice(0, 8).map((term) => h('i', {}, typeof term === 'string' ? term : (term?.term || term?.label || '')))));
        case 'avatars':
            return placeholder('avatars', title || slot.label, t('canvas.marketers', { count: preview.count ?? 0 }),
                h('span', { class: 'pb2-cv-avatars' }, ((preview.avatars || []).length ? preview.avatars : [null, null, null, null, null]).slice(0, 8).map((url) => (url ? image(url) : h('i', {})))));
        case 'text': {
            const text = String(localized(slot.config, 'content_html') || '').replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();

            return placeholder('text', title || slot.label, text ? text.slice(0, 140) : null, text ? null : h('span', { class: 'pb2-cv-lines' }, h('i', {}), h('i', {}), h('i', { class: 'is-short' })));
        }
        default:
            if (slot.kind === 'placement_banner') {
                const option = (slot.fields || []).find((field) => field.name === 'placement')?.options?.find((row) => row.value === (preview.placement || slot.config?.placement));

                return placeholder('image', slot.label, option?.label || preview.placement || null);
            }
            if (slot.kind === 'classified_showcase') {
                return placeholder('products', title || slot.label, t('canvas.classified_sections', { count: preview.count ?? 0, max: preview.max ?? '—', ads: preview.ads ?? 0 }));
            }

            return placeholder(cell.role, title || slot.label, slot.kind_label !== slot.label ? slot.kind_label : null);
    }
}

function cellBody(slot, cell) {
    if (!slot) return placeholder(cell.role, t('canvas.missing_block'));
    const empty = (cell.item === undefined || cell.item === null) && slot.issues.find((issue) => issue.empty);
    if (empty) return placeholder('image', slot.label, empty.message, h('span', { class: 'pb2-cv-emptycta' }, t('canvas.empty_setup_cta')));
    if (cell.item !== undefined && cell.item !== null) return tileBody(slot, (slot.items || [])[cell.item], cell);
    if (cell.role === 'slider' || slot.item_store === 'slides') return sliderBody(slot);
    if (slot.kind === 'full_banner') return bannerBody(slot);
    if (slot.products || slot.kind === 'flash_sale') return productsBody(slot, cell);
    if (slot.categories) return circlesBody(slot, (slot.categories.items || []).map((row) => ({ name: row.name, image: row.image_url })));
    if (slot.brands) return circlesBody(slot, (slot.brands.manual || []).map((row) => ({ name: row.name, image: row.logo_url })));
    if ((slot.items || []).length) return itemsBody(slot, cell);

    return schematicBody(slot, cell);
}

function isCellSelected(section, cell) {
    const selection = state.selection;
    if (selection.sectionId !== section.id || selection.slotKey !== cell.slot) return false;

    return cell.item === undefined || cell.item === null || selection.item === null || selection.item === cell.item;
}

/** Device targets shown on the previewed device: a tablet follows the desktop; the phone preview also stands for the app. */
const TARGETS_ON = { desktop: ['all', 'desktop', 'web'], tablet: ['all', 'desktop', 'web'], mobile: ['all', 'mobile', 'web', 'app'] };
const hiddenOnDevice = (section) => !(TARGETS_ON[state.device] || TARGETS_ON.desktop).includes(section.device_target || 'all');

function sectionCard(section, index) {
    const offDevice = hiddenOnDevice(section);
    const grid = layoutFor(section.layout, state.device);
    const slots = Object.fromEntries(section.slots.map((slot) => [slot.key, slot]));
    const heading = localized(section.settings, 'title');
    const subtitle = localized(section.settings, 'subtitle');
    const selected = state.selection.sectionId === section.id;
    const errors = section.issues.filter(isBlocking);

    const body = grid.cells.length
        ? canvasGrid(grid, ROW_HEIGHT[state.device] || 54, (cell) => {
            const slot = slots[cell.slot];
            const label = slot ? (cell.item !== undefined && cell.item !== null ? `${slot.label} · ${slot.items?.[cell.item]?.label || cell.item + 1}` : slot.label) : t('canvas.missing_block');
            const incomplete = slot && slot.issues.some(isBlocking) && !(cell.item !== undefined && cell.item !== null && itemImage(slot, slot.items?.[cell.item]));

            return h('button', {
                type: 'button',
                class: `pb2-cv-cell pb2-role-${cell.role}${isCellSelected(section, cell) ? ' is-selected' : ''}${incomplete ? ' is-incomplete' : ''}`,
                'aria-label': t('canvas.edit_block', { name: label }),
                'aria-pressed': isCellSelected(section, cell) ? 'true' : 'false',
                disabled: !slot,
                dataset: { slot: cell.slot, item: cell.item ?? '' },
                onClick: (event) => {
                    event.stopPropagation();
                    select({ sectionId: section.id, slotKey: cell.slot, item: cell.item ?? null }, { source: 'canvas' });
                },
            }, cellBody(slot, cell));
        })
        : h('div', { class: 'pb2-cv-emptysec' }, t('canvas.empty_section'));

    return h('section', {
        class: `pb2-cv-section${selected ? ' is-selected' : ''}${section.is_visible ? '' : ' is-hidden'}${offDevice ? ' is-off-device' : ''}`,
        dataset: { sectionId: section.id },
        'aria-label': section.label || section.template_name || '',
        style: section.background_color ? { '--pb2-section-bg': section.background_color } : null,
        onClick: () => select({ sectionId: section.id }, { source: 'canvas' }),
    },
        h('header', { class: 'pb2-cv-sechead' },
            h('span', { class: 'pb2-cv-secindex' }, String(index + 1)),
            h('span', { class: 'pb2-cv-secname' }, section.label || section.template_name),
            h('span', { class: 'pb2-cv-seckey' }, section.template_name && section.template_name !== section.label ? section.template_name : (section.template || '')),
            h('span', { class: 'pb2-cv-secflags' },
                offDevice ? h('span', { class: 'pb2-ribbon' }, icon('eye-off'), t('canvas.hidden_on_device')) : null,
                section.is_visible ? null : h('span', { class: 'pb2-ribbon' }, icon('eye-off'), t(state.page?.is_published ? 'canvas.hidden_until' : 'chips.hidden')),
                section.chips.filter((chip) => chip.key !== 'hidden' && chip.key !== 'incomplete').map((chip) => h('span', { class: 'badge badge-secondary pb2-chip' }, chip.label)),
                errors.length ? h('span', { class: 'badge badge-warning pb2-chip', title: errors.map((issue) => issue.message).join('\n') }, t('canvas.incomplete', { count: errors.length })) : null,
            ),
        ),
        heading ? h('div', { class: `pb2-cv-heading${section.settings.heading_style === 'ribbon' ? ' pb2-cv-heading--ribbon' : ''}` },
            h('strong', {}, heading),
            subtitle ? h('span', {}, subtitle) : null,
            localized(section.settings, 'cta_label') ? h('em', {}, localized(section.settings, 'cta_label')) : null,
        ) : null,
        h('div', { class: 'pb2-cv-secbody' }, body),
    );
}

function skeleton() {
    return h('div', { class: 'pb2-cv-page', 'aria-busy': 'true' }, [140, 70, 110, 180, 90].map((height) => h('div', { class: 'pb2-cv-section pb2-cv-section--skeleton' },
        h('span', { class: 'pb2-skel pb2-skel--line pb2-skel--short' }),
        h('span', { class: 'pb2-skel', style: { height: `${height}px` } }),
    )));
}

function render() {
    if (!root) return;

    const head = h('div', { class: 'pb2-pane-head pb2-cv-head' },
        h('h2', { class: 'pb2-pane-title' }, `${t('canvas.title')} · ${t('devices.' + state.device)}`),
        state.page ? h('span', { class: 'pb2-pane-meta' }, t('canvas.hint')) : null,
    );

    let body;
    if (state.loading) {
        body = skeleton();
    } else if (state.loadError) {
        body = h('div', { class: 'pb2-empty pb2-empty--canvas' }, icon('warning', 'pb2-empty-ico'), h('p', { class: 'pb2-empty-title' }, t('errors.load_title')), h('p', {}, state.loadError));
    } else if (!state.page) {
        body = h('div', { class: 'pb2-empty pb2-empty--canvas' }, icon('layers', 'pb2-empty-ico'), h('p', { class: 'pb2-empty-title' }, t('structure.no_page_title')), h('p', {}, t('structure.no_page_text')));
    } else if (!state.sections.length) {
        body = h('div', { class: 'pb2-cv-page' }, h('div', { class: 'pb2-empty pb2-empty--canvas' },
            icon('layers', 'pb2-empty-ico'),
            h('p', { class: 'pb2-empty-title' }, t('structure.empty_title')),
            h('p', {}, t(PB.canManage ? 'structure.empty_text' : 'structure.empty_text_readonly')),
            PB.canManage ? h('button', { type: 'button', class: 'btn-primary', onClick: () => openLibrary(0) }, icon('plus'), t('structure.add_section')) : null,
        ));
    } else {
        body = h('div', { class: 'pb2-cv-page' }, state.sections.map(sectionCard));
    }

    const scroller = root.querySelector('.pb2-cv-scroll');
    const scrollTop = scroller?.scrollTop || 0;
    root.replaceChildren(head, h('div', { class: `pb2-cv-scroll pb2-cv-scroll--${state.device}` }, body));
    root.querySelector('.pb2-cv-scroll').scrollTop = scrollTop;
}

function scrollToSelected() {
    const el = root?.querySelector(`.pb2-cv-section[data-section-id="${state.selection.sectionId}"]`);
    if (!el) return;
    const scroller = root.querySelector('.pb2-cv-scroll');
    const top = el.getBoundingClientRect().top - scroller.getBoundingClientRect().top + scroller.scrollTop - 12;
    const visible = top >= scroller.scrollTop && top + Math.min(el.offsetHeight, scroller.clientHeight - 24) <= scroller.scrollTop + scroller.clientHeight;
    if (!visible) scroller.scrollTo({ top, behavior: 'smooth' });
}

export function initCanvas(el) {
    root = el;
    on('structure', render);
    on('loading', render);
    on('device', render);
    on('selection', ({ source } = {}) => {
        render();
        if (source !== 'canvas') requestAnimationFrame(scrollToSelected);
    });
    render();
}
