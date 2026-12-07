/**
 * Page Builder v2 — right pane "Properties": Content (schema-driven form of the selected block / block item)
 * and Section (settings, background, device, schedule, admin label). Explicit Save, dirty state, Ctrl/⌘+S.
 */
import Sortable from 'sortablejs';
import { PB, h, icon, t, api, route, toast, errorMessage, confirmDialog, withBookingConfirm, clone, spinner, ApiError, isBlocking } from './util';
import { state, on, emit, findSection, findSlot, replaceSection, setDirty, select } from './store';
import { renderField, applyShowWhen, showErrors, clearErrors } from './fields';
import { loadLibrary } from './actions';

let root;
let form = null;
let saving = false;
let itemSortable = null;

const adminLang = () => (document.documentElement.lang === 'ar' ? 'ar' : 'en');
const SECTION_KEYS = ['name_en', 'name_ar', 'background_color', 'background_image_url_en', 'background_image_url_ar', 'background_image_type', 'device_target', 'visible_from', 'visible_until'];
const UPLOADS = {
    slides: { route: 'uploadSlide', context: 'slides' },
    ad_images: { route: 'uploadAdImage', context: 'ad-images' },
    config: { route: 'uploadPromoTile', context: 'promo-tiles' },
    section: { route: 'uploadBackground', context: 'section-backgrounds' },
};

/* ───────────────────────────── drafts ───────────────────────────── */

function contentDraft(slot) {
    const list = (rows, idKey) => (rows ? rows.manual.map((row) => ({ id: row[idKey], text: row.name || row[idKey], unavailable: row.available === false })) : null);

    return {
        config: clone(slot.config) || {},
        images: clone(slot.config_images) || {},
        labels: clone(slot.config_labels) || {},
        items: (slot.items || []).map((item) => ({
            id: item.id,
            isExtra: item.is_extra,
            isPaid: item.is_paid,
            values: clone(item.values) || {},
            images: clone(item.images) || {},
            labels: {},
        })),
        lists: {
            products: slot.child_lists.includes('products') ? list(slot.products, 'product_variant_id') || [] : null,
            categories: slot.child_lists.includes('categories') ? list(slot.categories, 'category_id') || [] : null,
            brands: slot.child_lists.includes('brands') ? list(slot.brands, 'brand_id') || [] : null,
        },
    };
}

function sectionDraft(section) {
    const draft = { settings: clone(section.settings) || {}, images: {}, labels: {} };
    SECTION_KEYS.forEach((key) => {
        draft[key] = section[key] ?? null;
    });

    return draft;
}

const isTableStore = (slot) => slot.item_store === 'slides' || slot.item_store === 'ad_images';
const isFixed = (slot) => slot.fixed_items !== null && slot.fixed_items !== undefined;

/** Items that go into the request, in order (see SPEC §8: fixed vs slider vs config-stored). */
function payloadItems(slot, draft) {
    if (!slot.item_store) return [];
    if (isTableStore(slot) && isFixed(slot)) return draft.items.filter((item) => !item.isExtra);

    return draft.items;
}

function contentPayload(slot, draft) {
    const payload = {};
    const keys = (slot.fields || []).filter((field) => !field.child_list).flatMap((field) => (Array.isArray(field.keys) ? field.keys : Object.values(field.keys || {})));

    if (keys.length) {
        payload.config = Object.fromEntries(keys.map((key) => [key, draft.config[key] ?? null]));
    }
    if (slot.item_store) {
        const itemKeys = (slot.item_fields || []).flatMap((field) => (Array.isArray(field.keys) ? field.keys : Object.values(field.keys || {})));
        payload.items = payloadItems(slot, draft).map((item) => ({
            ...(isTableStore(slot) && item.id ? { id: item.id } : {}),
            ...Object.fromEntries(itemKeys.map((key) => [key, item.values[key] ?? null])),
        }));
    }
    for (const name of ['products', 'categories', 'brands']) {
        if (draft.lists[name]) payload[name] = draft.lists[name].map((row) => row.id);
    }

    return payload;
}

function sectionPayload(draft) {
    const payload = { settings: { ...draft.settings } };
    SECTION_KEYS.forEach((key) => {
        payload[key] = draft[key] ?? null;
    });

    return payload;
}

const contentSnapshot = (slot, draft) => JSON.stringify(contentPayload(slot, draft));
const sectionSnapshot = (draft) => JSON.stringify(sectionPayload(draft));

function buildForm(keep = {}) {
    const { sectionId, slotKey, item } = state.selection;
    const section = findSection(sectionId);
    if (!section) return null;

    const slot = slotKey ? findSlot(sectionId, slotKey) : null;
    const content = slot ? contentDraft(slot) : null;
    const sectionState = sectionDraft(section);
    let itemIndex = null;
    if (slot && content.items.length) {
        itemIndex = Math.min(Math.max(item ?? keep.itemIndex ?? 0, 0), content.items.length - 1);
    }

    return {
        sectionId,
        slotKey: slot ? slotKey : null,
        source: section,
        tab: keep.tab || (slot ? 'content' : (section.slots.length === 1 ? 'content' : 'section')),
        lang: keep.lang || adminLang(),
        itemIndex,
        content,
        contentInitial: slot ? contentSnapshot(slot, content) : null,
        section: sectionState,
        sectionInitial: sectionSnapshot(sectionState),
        errors: null,
        blockOpen: keep.blockOpen ?? false,
    };
}

const currentSection = () => (form ? findSection(form.sectionId) : null);
const currentSlot = () => (form?.slotKey ? findSlot(form.sectionId, form.slotKey) : null);

function contentDirty() {
    const slot = currentSlot();

    return !!(slot && form.content && contentSnapshot(slot, form.content) !== form.contentInitial);
}

const sectionDirty = () => !!(form && sectionSnapshot(form.section) !== form.sectionInitial);

function refreshDirty() {
    setDirty(contentDirty() || sectionDirty());
    drawFooter();
}

/* ───────────────────────────── rendering ───────────────────────────── */

/** An item is named by its own title when it has one, otherwise "Block N" (slides: "Slide N"). */
function itemLabel(slot, index) {
    const values = form?.content?.items?.[index]?.values || {};
    const mine = PB.locale === 'ar' ? 'ar' : 'en';
    const title = String(values[`title_${mine}`] || values[`title_${mine === 'ar' ? 'en' : 'ar'}`] || '').trim();
    if (title) return title.length > 28 ? `${title.slice(0, 27)}…` : title;

    return t(slot.item_store === 'slides' ? 'props.slide_n' : 'props.block_n', { number: index + 1 });
}

function fieldCtx(values, extra) {
    return {
        values,
        images: extra.images || {},
        labels: extra.labels || {},
        lists: extra.lists || {},
        visibleMax: extra.visibleMax || {},
        prefix: extra.prefix || '',
        upload: { url: route(extra.upload.route), context: extra.upload.context },
        readOnly: !PB.canManage,
        countryId: state.page?.country_id,
        bannerImage: extra.bannerImage || null,
        mount: extra.mount,
        onChange: (info) => {
            if (extra.scope) applyShowWhen(extra.scope(), values);
            refreshDirty();
            extra.onChange?.(info);
        },
    };
}

function langSwitch() {
    return h('div', { class: 'pb2-langswitch', role: 'tablist', 'aria-label': t('props.language') },
        ['en', 'ar'].map((code) => h('button', {
            type: 'button',
            role: 'tab',
            class: `pb2-langbtn${form.lang === code ? ' is-active' : ''}`,
            'aria-selected': form.lang === code ? 'true' : 'false',
            dataset: { langBtn: code },
            onClick: () => setLang(code),
        }, t(`props.lang_${code}`))));
}

function setLang(code) {
    form.lang = code;
    root.querySelector('.pb2-form')?.setAttribute('data-lang', code);
    root.querySelectorAll('[data-lang-btn]').forEach((button) => {
        const active = button.dataset.langBtn === code;
        button.classList.toggle('is-active', active);
        button.setAttribute('aria-selected', active ? 'true' : 'false');
    });
}

function issuesList(issues) {
    if (!issues?.length) return null;

    return h('ul', { class: 'pb2-issues' }, issues.map((issue) => h('li', { class: `pb2-issue pb2-issue--${issue.level}` }, icon(issue.level === 'error' ? 'warning' : 'info'), h('span', {}, issue.message))));
}

function itemSwitcher(slot) {
    const draft = form.content;
    const fixed = isFixed(slot);
    const canEdit = PB.canManage && !fixed;
    const max = slot.max_items ?? 24;
    const min = slot.min_items ?? 0;

    const chips = h('div', { class: 'pb2-itemchips', role: 'tablist', 'aria-label': t('props.items') },
        draft.items.map((item, index) => h('button', {
            type: 'button',
            role: 'tab',
            class: `pb2-itemchip${index === form.itemIndex ? ' is-active' : ''}${item.isExtra ? ' is-extra' : ''}`,
            'aria-selected': index === form.itemIndex ? 'true' : 'false',
            dataset: { index: String(index) },
            title: item.isExtra ? t('props.extra_item') : null,
            onClick: () => selectItem(index),
        },
            canEdit ? h('span', { class: 'pb2-itemchip-grip', 'aria-hidden': 'true' }, icon('grip')) : null,
            itemLabel(slot, index),
            item.isPaid ? h('span', { class: 'pb2-dot pb2-dot--paid', title: t('props.paid') }) : null,
        )),
        canEdit && draft.items.length < max ? h('button', { type: 'button', class: 'pb2-itemchip pb2-itemchip--add', onClick: () => addItem(slot) }, icon('plus'), t(slot.item_store === 'slides' ? 'props.add_slide' : 'props.add_item')) : null,
    );

    const current = draft.items[form.itemIndex];
    const label = itemLabel(slot, form.itemIndex ?? 0);
    const tools = canEdit && current ? h('div', { class: 'pb2-itemtools' },
        h('span', { class: 'pb2-muted' }, t('props.item_count', { count: draft.items.length, min, max })),
        h('button', { type: 'button', class: 'pb2-iconbtn', disabled: form.itemIndex === 0, title: t('props.move_earlier'), 'aria-label': `${t('props.move_earlier')}: ${label}`, onClick: () => moveItem(-1) }, icon('chevron-left', 'pb2-ico pb2-flip')),
        h('button', { type: 'button', class: 'pb2-iconbtn', disabled: form.itemIndex >= draft.items.length - 1, title: t('props.move_later'), 'aria-label': `${t('props.move_later')}: ${label}`, onClick: () => moveItem(1) }, icon('chevron-right', 'pb2-ico pb2-flip')),
        h('button', { type: 'button', class: 'pb2-iconbtn pb2-iconbtn--danger', disabled: draft.items.length <= min, title: draft.items.length <= min ? t('props.min_reached', { min }) : t('fields.remove'), 'aria-label': `${t('fields.remove')}: ${label}`, onClick: () => removeItem() }, icon('trash')),
    ) : null;

    return h('div', { class: 'pb2-items' }, chips, tools);
}

function selectItem(index) {
    form.itemIndex = index;
    state.selection = { ...state.selection, item: index };
    emit('selection', { source: 'props', sameForm: true });
}

function addItem(slot) {
    const values = {};
    (slot.item_fields || []).forEach((field) => {
        if (field.default !== null && field.default !== undefined && Array.isArray(field.keys)) values[field.keys[0]] = field.default;
    });
    form.content.items.push({ id: null, isExtra: false, isPaid: false, values, images: {}, labels: {} });
    form.itemIndex = form.content.items.length - 1;
    refreshDirty();
    render();
}

function removeItem() {
    form.content.items.splice(form.itemIndex, 1);
    form.itemIndex = Math.max(0, Math.min(form.itemIndex, form.content.items.length - 1));
    if (!form.content.items.length) form.itemIndex = null;
    refreshDirty();
    render();
}

function moveItem(delta) {
    const items = form.content.items;
    const to = form.itemIndex + delta;
    if (to < 0 || to >= items.length) return;
    items.splice(to, 0, items.splice(form.itemIndex, 1)[0]);
    form.itemIndex = to;
    refreshDirty();
    render();
}

function extraNotice(slot) {
    if (!slot.extra_items) return null;

    return h('div', { class: 'pb2-notice pb2-notice--warning' }, icon('warning'), h('div', {},
        h('p', {}, t('props.extra_text', { count: slot.extra_items, fixed: slot.fixed_items })),
        PB.canManage ? h('button', { type: 'button', class: 'btn-secondary btn-xs', onClick: () => removeExtra(slot) }, t('props.remove_extra')) : null,
    ));
}

async function removeExtra(slot) {
    if (!(await state.guard())) return;
    const ok = await confirmDialog({ title: t('props.remove_extra'), text: t('props.remove_extra_confirm', { count: slot.extra_items }), confirmText: t('fields.remove'), danger: true });
    if (!ok) return;
    try {
        const response = await withBookingConfirm((confirm) => api('POST', route('blockRemoveExtra', slot.block_id), { confirm }));
        if (response === null) return;
        toast.success(response.message);
        await reloadSection();
    } catch (error) {
        toast.error(errorMessage(error));
    }
}

async function reloadSection() {
    const response = await api('GET', route('sectionShow', form.sectionId));
    replaceSection(response.data.section);
    form = buildForm({ tab: form.tab, lang: form.lang, itemIndex: form.itemIndex, blockOpen: form.blockOpen });
    setDirty(false);
    render();
}

function contentTab(mount) {
    const section = currentSection();
    const slot = currentSlot();

    if (!slot) {
        return h('div', { class: 'pb2-form', dataset: { lang: form.lang } },
            h('p', { class: 'pb2-help' }, t(section.slots.length ? 'props.pick_block' : 'props.no_blocks')),
            h('ul', { class: 'pb2-slotlist' }, section.slots.map((row) => h('li', {}, h('button', {
                type: 'button',
                class: 'pb2-slotbtn',
                onClick: () => select({ sectionId: section.id, slotKey: row.key, item: null }, { source: 'props' }),
            },
                h('span', { class: `pb2-slotbtn-ico pb2-role-${row.role}` }, icon('grid')),
                h('span', { class: 'pb2-slotbtn-text' }, h('strong', {}, row.label), h('small', {}, row.kind_label + (row.items.length ? ` · ${row.items.length}` : ''))),
                row.issues.some(isBlocking) ? h('span', { class: 'badge badge-warning pb2-chip' }, t('chips.incomplete')) : null,
                icon('chevron-right', 'pb2-ico pb2-flip'),
            )))),
        );
    }

    const draft = form.content;
    const hasItems = !!slot.item_store && (slot.item_fields || []).length > 0;
    const item = hasItems && form.itemIndex !== null ? draft.items[form.itemIndex] : null;
    const upload = UPLOADS[slot.item_store === 'slides' ? 'slides' : slot.item_store === 'ad_images' ? 'ad_images' : 'config'];
    const parts = [issuesList(slot.issues), extraNotice(slot)];

    if (hasItems) {
        parts.push(itemSwitcher(slot));
        if (item) {
            const index = payloadItems(slot, draft).indexOf(item);
            const scope = h('div', { class: 'pb2-fields pb2-fields--item' });
            const ctx = fieldCtx(item.values, { images: item.images, labels: item.labels, prefix: index === -1 ? 'extra.' : `items.${index}.`, upload, mount, scope: () => scope });
            if (item.isExtra && isTableStore(slot)) ctx.readOnly = true;
            scope.append(...slot.item_fields.map((field) => renderField(field, ctx)));
            applyShowWhen(scope, item.values);
            parts.push(scope);
        } else {
            parts.push(h('p', { class: 'pb2-help' }, t('props.no_items')));
        }
    }

    const blockFields = slot.fields || [];
    if (blockFields.length) {
        const scope = h('div', { class: 'pb2-fields pb2-fields--block' });
        const ctx = fieldCtx(draft.config, { images: draft.images, labels: draft.labels, lists: draft.lists, visibleMax: { products: slot.products?.visible_max }, prefix: 'config.', upload: UPLOADS.config, mount, bannerImage: slot.banner?.image_url || slot.banner?.mobile_image_url, scope: () => scope });
        scope.append(...blockFields.map((field) => renderField(field, ctx)));
        applyShowWhen(scope, draft.config);

        parts.push(hasItems
            ? h('details', { class: 'pb2-group', open: form.blockOpen || null, onToggle: (event) => { form.blockOpen = event.target.open; } },
                h('summary', {}, icon('chevron-right', 'pb2-ico pb2-group-caret'), t('props.block_settings', { name: slot.label })),
                scope)
            : scope);
    }

    if (!hasItems && !blockFields.length) parts.push(h('p', { class: 'pb2-help' }, t('props.nothing_to_edit')));

    return h('div', { class: 'pb2-form', dataset: { lang: form.lang } }, parts);
}

function group(title, fields, ctx, scope) {
    if (!fields.length) return null;
    scope.append(h('h3', { class: 'pb2-group-title' }, title), ...fields.map((field) => renderField(field, ctx)));

    return scope;
}

function sectionTab(mount) {
    const section = currentSection();
    const draft = form.section;
    const common = state.library?.section_fields;
    if (!common) {
        loadLibrary().then(() => form && render()).catch(() => {});

        return h('div', { class: 'pb2-form' }, Array.from({ length: 5 }, () => h('span', { class: 'pb2-skel pb2-skel--field' })));
    }

    const byName = Object.fromEntries(common.map((field) => [field.name, field]));
    const schema = section.settings_schema || [];
    const heading = schema.filter((field) => !['spacing', 'container'].includes(field.name));
    const layout = schema.filter((field) => ['spacing', 'container'].includes(field.name));
    const scope = h('div', { class: 'pb2-fields' });
    const settingsCtx = fieldCtx(draft.settings, { prefix: 'settings.', upload: UPLOADS.section, labels: draft.labels, mount, scope: () => scope });
    const commonCtx = fieldCtx(draft, { prefix: '', upload: UPLOADS.section, images: draft.images, labels: draft.labels, mount, scope: () => scope });
    const pick = (...names) => names.map((name) => byName[name]).filter(Boolean);

    group(t('props.groups.label'), pick('name'), commonCtx, scope);
    group(t('props.groups.heading'), heading, settingsCtx, scope);
    group(t('props.groups.layout'), layout, settingsCtx, scope);
    group(t('props.groups.background'), pick('background_color', 'background_image', 'background_image_type'), commonCtx, scope);
    group(t('props.groups.visibility'), pick('device_target', 'visible_from', 'visible_until'), commonCtx, scope);
    applyShowWhen(scope, { ...draft, ...draft.settings });

    return h('div', { class: 'pb2-form', dataset: { lang: form.lang } },
        issuesList(section.issues),
        section.is_legacy ? h('div', { class: 'pb2-notice pb2-notice--info' }, icon('info'), h('p', {}, t('props.legacy_note'))) : null,
        scope,
    );
}

function header() {
    const section = currentSection();
    const slot = currentSlot();
    const sectionName = section.label || section.template_name;
    let title = sectionName;
    if (form.tab === 'content' && slot) {
        title = form.itemIndex !== null && slot.item_fields?.length
            ? t('props.item_of', { label: itemLabel(slot, form.itemIndex), count: form.content.items.length })
            : slot.label;
    }

    return h('div', { class: 'pb2-pane-head pb2-props-head' },
        h('nav', { class: 'pb2-crumbs', 'aria-label': t('props.breadcrumb') },
            h('button', { type: 'button', class: 'pb2-crumb', onClick: () => select({ sectionId: section.id }, { source: 'props' }) }, sectionName),
            slot ? [icon('chevron-right', 'pb2-ico pb2-flip'), h('span', { class: 'pb2-crumb is-current' }, slot.label)] : null,
        ),
        h('h2', { class: 'pb2-props-title' }, title),
        h('div', { class: 'pb2-tabs', role: 'tablist' },
            ['content', 'section'].map((tab) => h('button', {
                type: 'button',
                role: 'tab',
                id: `pb2-tab-${tab}`,
                class: `pb2-tab${form.tab === tab ? ' is-active' : ''}`,
                'aria-selected': form.tab === tab ? 'true' : 'false',
                onClick: () => {
                    form.tab = tab;
                    render();
                },
            }, t(`props.tab_${tab}`), (tab === 'content' ? contentDirty() : sectionDirty()) ? h('span', { class: 'pb2-dot', title: t('topbar.unsaved') }) : null)),
            langSwitch(),
        ),
    );
}

function drawFooter() {
    const footer = root?.querySelector('.pb2-props-foot');
    if (!footer || !form) return;

    if (!PB.canManage) {
        footer.replaceChildren(h('span', { class: 'pb2-muted' }, icon('info'), t('props.read_only')));

        return;
    }

    const live = state.page?.is_published && currentSection()?.is_visible;
    footer.replaceChildren(
        h('span', { class: `pb2-dirty${state.dirty ? ' is-dirty' : ''}`, 'aria-live': 'polite' },
            h('span', { class: 'pb2-dot' }),
            t(state.dirty ? 'topbar.unsaved' : 'topbar.saved'),
            state.dirty && live ? h('small', {}, t('props.live_warning')) : null,
        ),
        h('kbd', { class: 'pb2-kbd', title: t('props.shortcut') }, /Mac|iPhone|iPad/.test(navigator.platform) ? '⌘S' : 'Ctrl+S'),
        h('button', { type: 'button', class: 'btn-secondary btn-sm', disabled: !state.dirty || saving, onClick: discard }, t('actions.discard')),
        h('button', { type: 'button', class: 'btn-primary btn-sm pb2-save', disabled: !state.dirty || saving, onClick: save }, saving ? spinner() : null, t(saving ? 'actions.saving' : 'actions.save')),
    );

    root.querySelectorAll('.pb2-tab').forEach((tab) => {
        const dirty = tab.id === 'pb2-tab-content' ? contentDirty() : sectionDirty();
        let dot = tab.querySelector('.pb2-dot');
        if (dirty && !dot) tab.append(h('span', { class: 'pb2-dot', title: t('topbar.unsaved') }));
        if (!dirty && dot) dot.remove();
    });
}

function applyErrors() {
    const container = root.querySelector('.pb2-form');
    if (!container || !form?.errors) return;
    clearErrors(container);
    const { unmatched } = showErrors(container, form.errors);
    const general = unmatched.filter((row) => !/^(items\.\d+\.|config\.|settings\.)/.test(row.key) || row.key === 'items');
    const box = root.querySelector('.pb2-form-errors');
    if (box) {
        box.hidden = !general.length;
        box.replaceChildren(...general.map((row) => h('p', {}, row.message)));
    }
}

function render() {
    if (!root) return;
    itemSortable?.destroy();
    itemSortable = null;

    if (!form) {
        root.replaceChildren(
            h('div', { class: 'pb2-pane-head' }, h('h2', { class: 'pb2-pane-title' }, t('props.title'))),
            h('div', { class: 'pb2-pane-scroll' }, state.loading
                ? h('div', { class: 'pb2-form' }, Array.from({ length: 4 }, () => h('span', { class: 'pb2-skel pb2-skel--field' })))
                : h('div', { class: 'pb2-empty' }, icon('pencil', 'pb2-empty-ico'), h('p', { class: 'pb2-empty-title' }, t('props.empty_title')), h('p', {}, t(state.page ? 'props.empty_text' : 'structure.no_page_text')))),
        );

        return;
    }

    const mount = [];
    const body = form.tab === 'content' ? contentTab(mount) : sectionTab(mount);
    const scroller = root.querySelector('.pb2-pane-scroll');
    const keepScroll = scroller && root.dataset.formKey === `${form.sectionId}:${form.slotKey}:${form.tab}` ? scroller.scrollTop : 0;
    root.dataset.formKey = `${form.sectionId}:${form.slotKey}:${form.tab}`;

    root.replaceChildren(
        header(),
        h('div', { class: 'pb2-pane-scroll', role: 'tabpanel', 'aria-labelledby': `pb2-tab-${form.tab}` }, h('div', { class: 'pb2-form-errors pb2-notice pb2-notice--danger', role: 'alert', hidden: true }), body),
        h('div', { class: 'pb2-props-foot' }),
    );
    mount.forEach((fn) => fn());
    root.querySelector('.pb2-pane-scroll').scrollTop = keepScroll;

    const chips = root.querySelector('.pb2-itemchips');
    const slot = currentSlot();
    if (chips && slot && PB.canManage && !isFixed(slot)) {
        itemSortable = Sortable.create(chips, {
            draggable: '.pb2-itemchip[data-index]',
            handle: '.pb2-itemchip-grip',
            animation: 150,
            onEnd: (event) => {
                if (event.oldIndex === event.newIndex) return;
                const items = form.content.items;
                const moved = items.splice(event.oldIndex, 1)[0];
                items.splice(event.newIndex, 0, moved);
                form.itemIndex = event.newIndex;
                refreshDirty();
                render();
            },
        });
    }

    drawFooter();
    applyErrors();
}

/* ───────────────────────────── save / discard ───────────────────────────── */

function focusFirstError() {
    const errors = form.errors || {};
    const keys = Object.keys(errors);
    if (!keys.length) return;

    const settingsError = keys.some((key) => key.startsWith('settings.') || SECTION_KEYS.includes(key));
    const contentError = keys.some((key) => /^(config\.|items|products|categories|brands)/.test(key));
    if (form.tab === 'content' && !contentError && settingsError) form.tab = 'section';
    if (form.tab === 'section' && !settingsError && contentError) form.tab = 'content';

    const slot = currentSlot();
    const itemKey = keys.find((key) => /^items\.\d+\./.test(key));
    if (form.tab === 'content' && slot && itemKey && !keys.some((key) => key.startsWith(`items.${payloadItems(slot, form.content).indexOf(form.content.items[form.itemIndex])}.`))) {
        const target = payloadItems(slot, form.content)[Number(itemKey.split('.')[1])];
        const index = form.content.items.indexOf(target);
        if (index !== -1) form.itemIndex = index;
    }
    if (keys.some((key) => key.startsWith('config.')) && !keys.some((key) => key.startsWith('items.'))) form.blockOpen = true;

    const first = keys.find((key) => /_(en|ar)$/.test(key));
    if (first && !keys.some((key) => key.endsWith(`_${form.lang}`))) form.lang = first.slice(-2);

    render();
    const el = root.querySelector('.pb2-field.has-error');
    if (el) {
        if (el.closest('details')) el.closest('details').open = true;
        el.scrollIntoView({ block: 'center', behavior: 'smooth' });
        el.querySelector('input:not([type="file"]), textarea, select, button')?.focus({ preventScroll: true });
    }
}

export async function save() {
    if (!form || saving || !state.dirty || !PB.canManage) return false;

    const slot = currentSlot();
    saving = true;
    form.errors = null;
    drawFooter();
    let ok = true;
    let message = null;

    try {
        if (contentDirty()) {
            const payload = contentPayload(slot, form.content);
            const response = await withBookingConfirm((confirm) => api('POST', route('blockContent', slot.block_id), { ...payload, confirm }));
            if (response === null) {
                ok = false;
            } else {
                message = response.message;
                form.contentInitial = contentSnapshot(slot, form.content);
                if (response.data.section) replaceSection(response.data.section);
            }
        }
        if (ok && sectionDirty()) {
            const response = await api('PUT', route('sectionUpdate', form.sectionId), sectionPayload(form.section));
            message = response.message;
            replaceSection(response.data.section);
        }
    } catch (error) {
        ok = false;
        if (error instanceof ApiError && error.status === 422 && error.data?.errors) {
            form.errors = error.data.errors;
            toast.error(t('errors.validation'));
        } else {
            toast.error(errorMessage(error));
        }
    }

    saving = false;

    if (ok) {
        const keep = { tab: form.tab, lang: form.lang, itemIndex: form.itemIndex, blockOpen: form.blockOpen };
        state.selection = { ...state.selection, item: form.itemIndex };
        form = buildForm(keep);
        setDirty(false);
        render();
        emit('saved');
        if (message) toast.success(message);
    } else if (form.errors) {
        focusFirstError();
        refreshDirty();
    } else {
        drawFooter();
    }

    return ok;
}

async function discard() {
    if (!form || !state.dirty) return;
    const ok = await confirmDialog({ title: t('confirm.discard_title'), text: t('confirm.discard_text'), confirmText: t('actions.discard'), danger: true });
    if (!ok) return;
    form = buildForm({ tab: form.tab, lang: form.lang, itemIndex: form.itemIndex, blockOpen: form.blockOpen });
    setDirty(false);
    render();
}

/** Unsaved-changes guard used before the selection or the page changes. */
async function guard() {
    if (!state.dirty) return true;
    const ok = await confirmDialog({ title: t('confirm.leave_title'), text: t('confirm.leave_text'), confirmText: t('actions.discard'), danger: true });
    if (ok) setDirty(false);

    return ok;
}

export function initProperties(el) {
    root = el;
    state.guard = guard;

    on('selection', ({ source, sameForm } = {}) => {
        const selection = state.selection;
        if (!selection.sectionId || !findSection(selection.sectionId)) {
            form = null;
            render();

            return;
        }

        const same = form && form.sectionId === selection.sectionId && form.slotKey === (selection.slotKey || null);
        if (same && sameForm && source !== 'load') {
            if (source === 'refresh' && !state.dirty) {
                form = buildForm({ tab: form.tab, lang: form.lang, itemIndex: form.itemIndex, blockOpen: form.blockOpen });
            } else if (selection.item !== null && selection.item !== undefined && form.content?.items.length) {
                form.itemIndex = Math.min(selection.item, form.content.items.length - 1);
                form.tab = 'content';
            }
            render();

            return;
        }

        form = buildForm(same ? { tab: form.tab, lang: form.lang } : (form ? { lang: form.lang } : {}));
        render();
    });

    on('structure', () => {
        if (!form) return;
        const section = findSection(form.sectionId);
        if (!section) return;
        if (section !== form.source && !state.dirty && !saving) {
            form = buildForm({ tab: form.tab, lang: form.lang, itemIndex: form.itemIndex, blockOpen: form.blockOpen });
            render();
        } else {
            form.source = section;
        }
    });

    on('loading', () => {
        if (state.loading) {
            form = null;
            render();
        }
    });

    document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
            if (!state.page) return;
            event.preventDefault();
            if (state.dirty) save();
            else toast.info(t('props.nothing_to_save'));
        }
    });

    window.addEventListener('beforeunload', (event) => {
        if (!state.dirty) return;
        event.preventDefault();
        event.returnValue = '';
    });

    render();
}
