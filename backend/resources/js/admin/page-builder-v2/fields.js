/**
 * Page Builder v2 — schema-driven field renderers. One renderer per type emitted by
 * App\Services\PageBuilder\Templates\Field (text_i18n, textarea_i18n, richtext_i18n, image_i18n, link, color,
 * select, product_source, toggle, number, datetime, flash_sale, banner, category, brand, categories, brands,
 * products, text, textarea).
 *
 * A renderer reads and writes `ctx.values[key]` for the field's concrete keys and calls `ctx.onChange()`.
 * ctx = {values, images, labels, lists, prefix, upload, readOnly, onChange, mount[], countryId}
 */
import Sortable from 'sortablejs';
import { PB, h, icon, t, api, route, toast, errorMessage, spinner, escapeHtml } from './util';

const $ = window.jQuery;
const LANGS = ['en', 'ar'];
const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif'];
const MAX_IMAGE_BYTES = (PB.media?.max_mb || 8) * 1024 * 1024;
let uid = 0;

const emptyToNull = (value) => (value === '' || value === undefined ? null : value);

function ruleNumber(field, name) {
    const rule = (field.rules || []).find((candidate) => typeof candidate === 'string' && candidate.startsWith(`${name}:`));

    return rule ? rule.split(':')[1] : null;
}

/* ───────────────────────────── wrappers ───────────────────────────── */

function wrap(field, ctx, keys, control, { langTag = false, labelFor = null } = {}) {
    const id = labelFor || null;

    return h('div', {
        class: `pb2-field pb2-field--${field.type}`,
        dataset: {
            field: field.name,
            keys: keys.map((key) => ctx.prefix + key).join(' '),
            ...(field.show_when ? { showWhen: JSON.stringify(field.show_when) } : {}),
        },
    },
        h('div', { class: 'pb2-field-head' },
            h(id ? 'label' : 'span', { class: 'pb2-field-label', ...(id ? { for: id } : {}) },
                field.label,
                field.required ? h('span', { class: 'pb2-required', 'aria-hidden': 'true' }, ' *') : null,
            ),
            langTag ? h('span', { class: 'pb2-langtag', 'aria-hidden': 'true' }, LANGS.map((code) => h('i', { dataset: { lang: code } }, code.toUpperCase()))) : null,
        ),
        control,
        field.help ? h('p', { class: 'pb2-help' }, field.help) : null,
        h('p', { class: 'pb2-error', role: 'alert', hidden: true }),
    );
}

/** Two inputs (EN / AR); CSS shows the one matching the pane's active language. */
function bilingual(field, ctx, build) {
    const keys = field.keys;

    return wrap(field, ctx, keys, LANGS.map((code, index) => {
        const key = keys[index];
        const control = build(key, code);

        return h('div', { class: 'pb2-lang', dataset: { lang: code } }, control);
    }), { langTag: true });
}

function textInput(field, ctx, key, code, multiline = false) {
    const el = h(multiline ? 'textarea' : 'input', {
        ...(multiline ? { rows: '3' } : { type: 'text' }),
        class: multiline ? 'form-textarea pb2-input' : 'form-input pb2-input',
        dir: code === 'ar' ? 'rtl' : (code === 'en' ? 'ltr' : null),
        lang: code || null,
        maxlength: field.max_length || null,
        required: field.required || null,
        disabled: ctx.readOnly || null,
        'aria-label': code ? `${field.label} (${code.toUpperCase()})` : field.label,
        dataset: { key: ctx.prefix + key },
        onInput: () => {
            ctx.values[key] = emptyToNull(el.value);
            ctx.onChange();
        },
    });
    el.value = ctx.values[key] ?? '';

    return el;
}

/* ───────────────────────────── images ───────────────────────────── */

const SWAL_BUTTON = 'inline-flex items-center rounded-md px-4 py-2 text-sm font-semibold transition-colors';

/**
 * Before upload: when the picture's shape is far (> 25%) from the slot's, offer a centred crop to the slot ratio
 * (with a preview), uploading it as is, or cancelling. Resolves the file to upload, or null when cancelled.
 * Pictures the browser cannot decode, and slots without a recommended size, pass unchanged.
 */
async function fitToSlot(file, rec) {
    if (!rec || !window.createImageBitmap || !window.Swal || file.type === 'image/gif') return file;

    let bitmap;
    try {
        bitmap = await createImageBitmap(file);
    } catch (error) {
        return file;
    }

    const wanted = rec[0] / rec[1];
    const actual = bitmap.width / bitmap.height;
    if (Math.abs(actual - wanted) / wanted <= 0.25) {
        bitmap.close?.();

        return file;
    }

    // Largest centred box of the wanted ratio inside the picture.
    const width = actual > wanted ? Math.round(bitmap.height * wanted) : bitmap.width;
    const height = actual > wanted ? bitmap.height : Math.round(bitmap.width / wanted);
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    canvas.getContext('2d').drawImage(bitmap, (bitmap.width - width) / 2, (bitmap.height - height) / 2, width, height, 0, 0, width, height);
    bitmap.close?.();
    const type = ['image/jpeg', 'image/png', 'image/webp'].includes(file.type) ? file.type : 'image/png';

    const result = await window.Swal.fire({
        title: t('fields.crop_title'),
        html: `<p>${escapeHtml(t('fields.crop_text', { actual: `${Math.round(actual * 100) / 100}:1`, wanted: `${Math.round(wanted * 100) / 100}:1`, size: `${rec[0]}×${rec[1]}` }))}</p>`
            + `<img src="${canvas.toDataURL(type, 0.8)}" alt="" style="max-width:100%;max-height:220px;margin:0.75rem auto 0;border-radius:0.5rem;border:1px solid #e4e7ec">`,
        showCancelButton: true,
        showDenyButton: true,
        confirmButtonText: t('fields.crop_confirm'),
        denyButtonText: t('fields.crop_keep'),
        cancelButtonText: t('actions.cancel'),
        reverseButtons: true,
        buttonsStyling: false,
        heightAuto: false,
        customClass: {
            popup: 'rounded-xl',
            actions: 'gap-2',
            confirmButton: `${SWAL_BUTTON} bg-primary-600 text-white hover:bg-primary-700`,
            denyButton: `${SWAL_BUTTON} border border-gray-300 bg-white text-gray-700 hover:bg-gray-50`,
            cancelButton: `${SWAL_BUTTON} text-gray-600 hover:bg-gray-100`,
        },
    });

    if (result.isDenied) return file;
    if (!result.isConfirmed) return null;

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, type, 0.92));

    return blob ? new File([blob], file.name.replace(/\.[^.]+$/, '') + (type === 'image/png' ? '.png' : type === 'image/webp' ? '.webp' : '.jpg'), { type }) : file;
}

function imageBox(field, ctx, key, role) {
    const isFile = field.storage === 'file';
    const currentUrl = () => (isFile ? ctx.images?.[key] : ctx.values[key]) || null;
    const box = h('div', { class: 'pb2-image', dataset: { key: ctx.prefix + key } });
    const input = h('input', { type: 'file', accept: IMAGE_TYPES.join(','), class: 'sr-only', tabindex: '-1', 'aria-hidden': 'true' });
    let recent = null;

    const set = (value, url) => {
        ctx.values[key] = value;
        if (isFile) ctx.images[key] = url;
        ctx.onChange({ image: true });
        draw();
    };

    const rec = field.recommended;
    const ratioNote = h('p', { class: 'pb2-help pb2-image-ratio', role: 'status', hidden: true });

    /** After an upload: warn when the picture's shape is far from the recommended one. */
    const warnRatio = async (file) => {
        ratioNote.hidden = true;
        if (!rec || !window.createImageBitmap) return;
        try {
            const bitmap = await createImageBitmap(file);
            const actual = bitmap.width / bitmap.height;
            const wanted = rec[0] / rec[1];
            const far = Math.abs(actual - wanted) / wanted > 0.25;
            ratioNote.textContent = far ? t('fields.ratio_warning', { actual: `${bitmap.width}×${bitmap.height}`, wanted: `${(wanted).toFixed(1)}:1`, size: `${rec[0]}×${rec[1]}` }) : '';
            ratioNote.hidden = !far;
            bitmap.close?.();
        } catch (error) {
            // Formats the browser cannot decode (e.g. AVIF on old browsers) are simply not checked.
        }
    };

    const upload = async (picked) => {
        if (!picked) return;
        if (!IMAGE_TYPES.includes(picked.type)) return toast.error(t('fields.image_type'));
        if (picked.size > MAX_IMAGE_BYTES) return toast.error(t('fields.image_size'));
        const file = await fitToSlot(picked, rec);
        if (!file) {
            input.value = '';

            return;
        }

        box.classList.add('is-busy');
        const body = new FormData();
        body.append('image', file);
        body.append('slot', role.startsWith('mobile') ? 'mobile' : 'desktop');
        body.append('locale', role.endsWith('ar') ? 'ar' : 'en');

        try {
            const response = await api('POST', ctx.upload.url, body);
            set(isFile ? response.file_id : response.url, response.url);
            toast.success(t('fields.image_uploaded'));
            await warnRatio(file);
        } catch (error) {
            toast.error(errorMessage(error));
        } finally {
            box.classList.remove('is-busy');
            input.value = '';
        }
    };

    const toggleRecent = async () => {
        if (recent) {
            recent.remove();
            recent = null;

            return;
        }
        recent = h('div', { class: 'pb2-recent' }, spinner());
        box.append(recent);
        try {
            const response = await api('GET', `${route('mediaLibrary')}?context=${encodeURIComponent(ctx.upload.context)}`);
            const items = response.items || [];
            if (!recent) return;
            recent.replaceChildren(items.length
                ? h('div', { class: 'pb2-recent-grid' }, items.slice(0, 18).map((item) => h('button', {
                    type: 'button',
                    class: 'pb2-recent-item',
                    title: item.name,
                    'aria-label': item.name,
                    onClick: () => {
                        recent = null;
                        set(isFile ? item.id : item.url, item.url);
                    },
                }, h('img', { src: item.url, alt: '', loading: 'lazy' }))))
                : h('p', { class: 'pb2-help' }, t('fields.recent_empty')));
        } catch (error) {
            recent?.replaceChildren(h('p', { class: 'pb2-help' }, errorMessage(error)));
        }
    };

    const draw = () => {
        const url = currentUrl();
        recent = null;
        const actions = ctx.readOnly ? null : h('div', { class: 'pb2-image-actions' },
            h('button', { type: 'button', class: 'pb2-textbtn pb2-textbtn--strong', onClick: () => input.click() }, icon('upload'), t(url ? 'fields.replace' : 'fields.upload')),
            ctx.upload.context ? h('button', { type: 'button', class: 'pb2-textbtn', onClick: toggleRecent }, t('fields.recent')) : null,
            url ? h('button', { type: 'button', class: 'pb2-textbtn pb2-danger-text', onClick: () => set(null, null) }, t('fields.remove')) : null,
        );

        box.replaceChildren(
            h('div', { class: 'pb2-image-row' },
                h(ctx.readOnly ? 'div' : 'button', {
                    ...(ctx.readOnly ? {} : { type: 'button', onClick: () => input.click(), 'aria-label': `${t(url ? 'fields.replace' : 'fields.upload')}: ${field.label} (${t('fields.roles.' + role)})` }),
                    class: `pb2-image-drop${url ? ' has-image' : ''}`,
                },
                    url ? h('img', { src: url, alt: '' }) : h('span', { class: 'pb2-image-empty' }, icon('photo'), h('span', {}, t('fields.drop'))),
                ),
                h('div', { class: 'pb2-image-meta' },
                    h('span', { class: 'pb2-image-role' }, t('fields.roles.' + role)),
                    url ? h('a', { class: 'pb2-image-name', href: url, target: '_blank', rel: 'noopener' }, decodeURIComponent(url.split('/').pop() || '')) : h('span', { class: 'pb2-image-name pb2-muted' }, t('fields.no_image')),
                ),
            ),
            actions,
            ctx.readOnly ? null : h('p', { class: 'pb2-help pb2-image-hint' }, t(rec ? 'fields.hint_size' : 'fields.hint_plain', {
                size: rec ? `${rec[0]}×${rec[1]}` : '',
                ratio: rec ? `${Math.round((rec[0] / rec[1]) * 100) / 100}:1` : '',
                formats: (PB.media?.formats || []).join(', '),
                max: PB.media?.max_mb || 8,
                px: PB.media?.max_px || 2400,
            })),
            ratioNote,
            input,
            h('span', { class: 'pb2-image-busy' }, spinner()),
        );
    };

    input.addEventListener('change', () => upload(input.files[0]));
    if (!ctx.readOnly) {
        box.addEventListener('dragover', (event) => {
            event.preventDefault();
            box.classList.add('is-over');
        });
        box.addEventListener('dragleave', () => box.classList.remove('is-over'));
        box.addEventListener('drop', (event) => {
            event.preventDefault();
            box.classList.remove('is-over');
            upload(event.dataTransfer?.files?.[0]);
        });
    }
    draw();

    return box;
}

function imageField(field, ctx) {
    const map = Array.isArray(field.keys) ? { en: field.keys[0], ar: field.keys[1] } : (field.keys || {});
    const keys = Object.values(map).filter(Boolean);

    return wrap(field, ctx, keys, LANGS.map((code) => h('div', { class: 'pb2-lang pb2-image-group', dataset: { lang: code } },
        map[code] ? imageBox(field, ctx, map[code], code) : null,
        map[`mobile_${code}`] ? imageBox(field, ctx, map[`mobile_${code}`], `mobile_${code}`) : null,
    )), { langTag: true });
}

/* ───────────────────────────── pickers ───────────────────────────── */

const SEARCH = {
    category: 'searchCategories',
    categories: 'searchCategories',
    brand: 'searchBrands',
    brands: 'searchBrands',
    product: 'searchProducts',
    products: 'searchProducts',
    flash_sale: 'searchFlashSales',
    banner: 'searchBanners',
    page: 'searchCustomPages',
};

/** Select2 over one of the Select2-shaped search endpoints. */
function asyncSelect(ctx, { type, value = null, label = null, placeholder, allowClear = true, onPick, labelText }) {
    const select = h('select', { class: 'form-select pb2-select2', disabled: ctx.readOnly || null, 'aria-label': labelText || placeholder });
    if (value) select.append(new Option(label || value, value, true, true));

    ctx.mount.push(() => {
        if (!$?.fn?.select2) return;
        $(select).select2({
            width: '100%',
            placeholder: placeholder || t('fields.search'),
            allowClear,
            dir: document.documentElement.dir || 'ltr',
            dropdownParent: $(select).closest('.pb2-props, .pb2-modal').length ? $(select).closest('.pb2-props, .pb2-modal') : $(document.body),
            ajax: {
                url: route(SEARCH[type]),
                dataType: 'json',
                delay: 250,
                data: (params) => ({ q: params.term || '', ...(['banner', 'product', 'products'].includes(type) && ctx.countryId ? { country_id: ctx.countryId } : {}) }),
                processResults: (data) => ({ results: data.results || [] }),
            },
        })
            .on('select2:select', (event) => onPick(event.params.data))
            .on('select2:clear', () => onPick(null));
    });

    return select;
}

function singlePicker(field, ctx) {
    const key = field.keys[0];
    const preview = h('div', { class: 'pb2-banner-preview', hidden: true });
    const showPreview = (url) => {
        preview.hidden = !url;
        preview.replaceChildren(url ? h('img', { src: url, alt: '' }) : '');
    };
    if (field.type === 'banner') showPreview(ctx.bannerImage || null);

    const select = asyncSelect(ctx, {
        type: field.type,
        value: ctx.values[key] || null,
        label: ctx.labels?.[key] || null,
        placeholder: t(`fields.pick.${field.type}`),
        labelText: field.label,
        allowClear: !field.required,
        onPick: (row) => {
            ctx.values[key] = row ? row.id : null;
            if (ctx.labels) ctx.labels[key] = row ? row.text : null;
            if (field.type === 'banner') showPreview(row?.image_url || null);
            ctx.onChange();
        },
    });

    const extra = field.type === 'flash_sale' && !field.help ? h('p', { class: 'pb2-help' }, t('fields.flash_sale_hint')) : null;
    const manage = field.type === 'banner' && PB.routes.bannersIndex ? h('a', { class: 'pb2-link', href: PB.routes.bannersIndex, target: '_blank', rel: 'noopener' }, t('fields.manage_banners'), icon('external')) : null;

    return wrap(field, ctx, [key], [h('div', { class: 'pb2-control', dataset: { key: ctx.prefix + key } }, select), preview, extra, manage]);
}

/** Products / categories / brands: search to add, drag to sort, remove; full replace on save. */
function listPicker(field, ctx) {
    const name = field.type;
    const rows = () => (ctx.lists[name] ||= []);
    const list = h('ul', { class: 'pb2-picklist' });
    const max = name === 'products' ? 50 : 40;
    const counter = h('span', { class: 'pb2-pane-meta' });
    const note = h('p', { class: 'pb2-help' });

    const draw = () => {
        counter.textContent = `${rows().length} / ${max}`;
        const visible = ctx.visibleMax?.[name];
        note.textContent = visible && rows().length > visible ? t('fields.visible_max', { max: visible }) : '';
        note.hidden = !note.textContent;
        list.replaceChildren(...(rows().length ? rows().map((row, index) => h('li', { class: 'pb2-pick', dataset: { id: row.id } },
            ctx.readOnly ? null : h('span', { class: 'pb2-pick-handle', 'aria-hidden': 'true' }, icon('grip')),
            h('span', { class: 'pb2-pick-text', title: row.text }, row.text),
            row.unavailable ? h('span', { class: 'pb2-chip pb2-chip--warn', title: t('fields.not_sold_here_hint') }, t('fields.not_sold_here')) : null,
            ctx.readOnly ? null : h('span', { class: 'pb2-pick-tools' },
                h('button', { type: 'button', class: 'pb2-iconbtn', 'aria-label': `${t('structure.move_up')}: ${row.text}`, disabled: index === 0, onClick: () => move(index, -1) }, icon('chevron-up')),
                h('button', { type: 'button', class: 'pb2-iconbtn', 'aria-label': `${t('structure.move_down')}: ${row.text}`, disabled: index === rows().length - 1, onClick: () => move(index, 1) }, icon('chevron-down')),
                h('button', { type: 'button', class: 'pb2-iconbtn pb2-iconbtn--danger', 'aria-label': `${t('fields.remove')}: ${row.text}`, onClick: () => {
                    rows().splice(index, 1);
                    changed();
                } }, icon('x')),
            ),
        )) : [h('li', { class: 'pb2-pick pb2-pick--empty' }, t(`fields.empty.${name}`))]));
    };
    const changed = () => {
        draw();
        ctx.onChange();
    };
    const move = (index, delta) => {
        const items = rows();
        items.splice(index + delta, 0, items.splice(index, 1)[0]);
        changed();
    };

    let select;
    select = asyncSelect(ctx, {
        type: name,
        placeholder: t(`fields.add.${name}`),
        labelText: t(`fields.add.${name}`),
        allowClear: false,
        onPick: (row) => {
            if (row) {
                if (rows().some((existing) => existing.id === row.id)) toast.info(t('fields.already_added'));
                else if (rows().length >= max) toast.warning(t('fields.list_full', { max }));
                else {
                    rows().push({ id: row.id, text: row.text });
                    changed();
                }
            }
            $(select).val(null).trigger('change');
        },
    });

    if (!ctx.readOnly) {
        ctx.mount.push(() => Sortable.create(list, {
            handle: '.pb2-pick-handle',
            draggable: '.pb2-pick[data-id]',
            animation: 150,
            onEnd: () => {
                const order = [...list.querySelectorAll('.pb2-pick[data-id]')].map((el) => el.dataset.id);
                const byId = new Map(rows().map((row) => [row.id, row]));
                ctx.lists[name] = order.map((id) => byId.get(id)).filter(Boolean);
                changed();
            },
        }));
    }
    draw();

    const el = wrap(field, ctx, [name], [ctx.readOnly ? null : h('div', { class: 'pb2-control' }, select), h('div', { class: 'pb2-picklist-head' }, h('span', { class: 'pb2-muted' }, t(`fields.chosen.${name}`)), counter), list, note]);
    // Child lists are top-level keys of the payload (`products`, `products.0`), not config keys.
    el.dataset.keys = name;

    return el;
}

/* ───────────────────────────── link ───────────────────────────── */

const LINK_TYPES = ['none', 'url', 'category', 'brand', 'product', 'flash_sale', 'page'];

function inferLinkType(value) {
    if (!value) return 'none';
    if (/^\/products\/[^/]+/.test(value)) return 'product';
    if (/^\/browse\/brand\//.test(value)) return 'brand';
    if (value === '/deals') return 'flash_sale';

    return 'url';
}

function linkField(field, ctx) {
    const key = field.keys[0];
    const id = `pb2-f-${++uid}`;
    let type = inferLinkType(ctx.values[key]);
    const body = h('div', { class: 'pb2-link-body' });
    const stored = h('p', { class: 'pb2-help pb2-stored' });

    const typeSelect = h('select', { id, class: 'form-select', disabled: ctx.readOnly || null },
        LINK_TYPES.map((value) => h('option', { value, selected: value === type || null }, t(`link.types.${value}`))));

    const set = (value) => {
        ctx.values[key] = emptyToNull(value);
        drawStored();
        ctx.onChange();
    };
    const drawStored = () => {
        const value = ctx.values[key];
        stored.hidden = !value || type === 'url';
        const [before, after] = t('link.stored').split(':path');
        stored.replaceChildren(...(value ? [before || '', h('bdi', { dir: 'ltr' }, value), after || ''] : []));
    };

    const draw = (fresh = false) => {
        body.replaceChildren();
        if (type === 'url') {
            const input = h('input', {
                type: 'text',
                class: 'form-input pb2-input',
                dir: 'ltr',
                placeholder: t('link.url_placeholder'),
                maxlength: field.max_length || 500,
                disabled: ctx.readOnly || null,
                'aria-label': t('link.types.url'),
                onInput: () => set(input.value.trim()),
            });
            input.value = ctx.values[key] || '';
            body.append(input, h('p', { class: 'pb2-help' }, t('link.url_help')));
        } else if (type === 'flash_sale') {
            body.append(h('p', { class: 'pb2-help' }, t('link.flash_sale_help')));
        } else if (type !== 'none') {
            const current = fresh ? null : ctx.values[key];
            const local = { ...ctx, mount: [] };
            body.append(asyncSelect(local, {
                type,
                value: current,
                label: current ? (ctx.labels?.[`${key}__label`] || current) : null,
                placeholder: t(`fields.pick.${type}`),
                labelText: `${field.label}: ${t('link.types.' + type)}`,
                onPick: (row) => {
                    if (row && !row.path) {
                        toast.error(t('link.no_path'));

                        return;
                    }
                    if (ctx.labels) ctx.labels[`${key}__label`] = row ? row.text : null;
                    set(row ? row.path : null);
                },
            }));
            // Mounted immediately when redrawn after the form is in the DOM, otherwise with the form.
            if (body.isConnected) local.mount.forEach((fn) => fn());
            else ctx.mount.push(...local.mount);
        }
        drawStored();
    };

    typeSelect.addEventListener('change', () => {
        type = typeSelect.value;
        if (type === 'none') set(null);
        else if (type === 'flash_sale') set('/deals');
        else if (type !== 'url') set(null);
        draw(true);
    });
    draw();

    return wrap(field, ctx, [key], h('div', { class: 'pb2-linkfield', dataset: { key: ctx.prefix + key } }, typeSelect, body, stored), { labelFor: id });
}

/* ───────────────────────────── simple types ───────────────────────────── */

function colorField(field, ctx) {
    const key = field.keys[0];
    const id = `pb2-f-${++uid}`;
    const valid = (value) => /^#([0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i.test(value || '');
    const swatch = h('input', { type: 'color', class: 'pb2-color-swatch', disabled: ctx.readOnly || null, 'aria-label': `${field.label} (${t('fields.color_picker')})` });
    const text = h('input', { id, type: 'text', class: 'form-input pb2-input', dir: 'ltr', placeholder: '#06807F', maxlength: '9', disabled: ctx.readOnly || null, dataset: { key: ctx.prefix + key } });
    const clear = h('button', { type: 'button', class: 'pb2-iconbtn', 'aria-label': `${t('fields.clear')}: ${field.label}`, title: t('fields.clear') }, icon('x'));

    const sync = () => {
        const value = ctx.values[key] || '';
        text.value = value;
        swatch.value = /^#[0-9a-f]{6}$/i.test(value) ? value : '#ffffff';
        swatch.classList.toggle('is-empty', !value);
        clear.hidden = !value || ctx.readOnly;
    };
    swatch.addEventListener('input', () => {
        ctx.values[key] = swatch.value;
        sync();
        ctx.onChange();
    });
    text.addEventListener('input', () => {
        ctx.values[key] = emptyToNull(text.value.trim());
        if (valid(text.value.trim())) swatch.value = text.value.trim().slice(0, 7);
        swatch.classList.toggle('is-empty', !text.value.trim());
        clear.hidden = !text.value.trim();
        ctx.onChange();
    });
    clear.addEventListener('click', () => {
        ctx.values[key] = null;
        sync();
        ctx.onChange();
    });
    sync();

    return wrap(field, ctx, [key], h('div', { class: 'pb2-color' }, swatch, text, clear), { labelFor: id });
}

function selectField(field, ctx) {
    const key = field.keys[0];
    const id = `pb2-f-${++uid}`;
    const current = ctx.values[key] ?? field.default ?? '';
    const options = [...(field.options || [])];
    const hasCurrent = options.some((option) => String(option.value) === String(current));
    const select = h('select', { id, class: 'form-select', disabled: ctx.readOnly || null, dataset: { key: ctx.prefix + key } },
        (!field.required && (field.default === null || field.default === undefined)) || current === '' ? h('option', { value: '' }, t('fields.none')) : null,
        !hasCurrent && current !== '' ? h('option', { value: current }, String(current)) : null,
        options.map((option) => h('option', { value: option.value }, option.label)),
    );
    select.value = String(current);
    select.addEventListener('change', () => {
        ctx.values[key] = emptyToNull(select.value);
        ctx.onChange({ structural: true });
    });

    return wrap(field, ctx, [key], select, { labelFor: id });
}

function toggleField(field, ctx) {
    const key = field.keys[0];
    const button = h('button', {
        type: 'button',
        role: 'switch',
        class: 'pb2-switch',
        'aria-checked': ctx.values[key] ? 'true' : 'false',
        'aria-label': field.label,
        disabled: ctx.readOnly || null,
        dataset: { key: ctx.prefix + key },
        onClick: () => {
            ctx.values[key] = !ctx.values[key];
            button.setAttribute('aria-checked', ctx.values[key] ? 'true' : 'false');
            ctx.onChange({ structural: true });
        },
    }, h('span', { class: 'pb2-switch-knob' }));
    const el = wrap(field, ctx, [key], null);
    el.querySelector('.pb2-field-head').append(button);

    return el;
}

function numberField(field, ctx) {
    const key = field.keys[0];
    const id = `pb2-f-${++uid}`;
    const input = h('input', {
        id,
        type: 'number',
        class: 'form-input pb2-input',
        dir: 'ltr',
        min: ruleNumber(field, 'min'),
        max: ruleNumber(field, 'max'),
        step: (field.rules || []).includes('integer') ? '1' : 'any',
        disabled: ctx.readOnly || null,
        dataset: { key: ctx.prefix + key },
        onInput: () => {
            ctx.values[key] = input.value === '' ? null : Number(input.value);
            ctx.onChange();
        },
    });
    input.value = ctx.values[key] ?? '';

    return wrap(field, ctx, [key], input, { labelFor: id });
}

function datetimeField(field, ctx) {
    const key = field.keys[0];
    const id = `pb2-f-${++uid}`;
    const input = h('input', {
        id,
        type: 'text',
        class: 'form-input pb2-input',
        dir: 'ltr',
        placeholder: 'YYYY-MM-DD HH:MM',
        autocomplete: 'off',
        disabled: ctx.readOnly || null,
        'data-flatpickr': 'true',
        'data-enable-time': 'true',
        dataset: { key: ctx.prefix + key },
    });
    input.value = ctx.values[key] || '';
    const clear = h('button', { type: 'button', class: 'pb2-iconbtn', 'aria-label': `${t('fields.clear')}: ${field.label}`, title: t('fields.clear'), hidden: !input.value || ctx.readOnly }, icon('x'));
    const update = () => {
        ctx.values[key] = emptyToNull(input.value.trim());
        clear.hidden = !input.value || ctx.readOnly;
        ctx.onChange();
    };
    input.addEventListener('change', update);
    clear.addEventListener('click', () => {
        if (input._flatpickr) input._flatpickr.clear();
        input.value = '';
        update();
    });
    const control = h('div', { class: 'pb2-datetime' }, input, clear);
    ctx.mount.push(() => window.initDatePickers?.($(control)));

    return wrap(field, ctx, [key], [control, field.help ? null : h('p', { class: 'pb2-help' }, t('fields.datetime_hint'))], { labelFor: id });
}

function richTextField(field, ctx) {
    return bilingual(field, ctx, (key, code) => {
        const area = h('textarea', { class: 'form-textarea', rows: '6', dir: code === 'ar' ? 'rtl' : 'ltr', 'data-rich-editor': 'default', 'data-min-height': '160', disabled: ctx.readOnly || null, dataset: { key: ctx.prefix + key }, 'aria-label': `${field.label} (${code.toUpperCase()})` });
        area.value = ctx.values[key] || '';
        ctx.mount.push(() => {
            if (ctx.readOnly || !window.initRichEditors) return;
            window.initRichEditors($(area.parentElement));
            // Summernote reports edits through jQuery events.
            $(area).on('change', () => {
                const html = area.value;
                const next = html.replace(/<[^>]*>/g, '').replace(/&nbsp;/g, ' ').trim() === '' && !/<img|<iframe/i.test(html) ? null : html;
                if (next === (ctx.values[key] ?? null)) return;
                ctx.values[key] = next;
                ctx.onChange();
            });
        });

        return area;
    });
}

/* ───────────────────────────── public API ───────────────────────────── */

export function renderField(field, ctx) {
    switch (field.type) {
        case 'text_i18n':
            return bilingual(field, ctx, (key, code) => textInput(field, ctx, key, code));
        case 'textarea_i18n':
            return bilingual(field, ctx, (key, code) => textInput(field, ctx, key, code, true));
        case 'richtext_i18n':
            return richTextField(field, ctx);
        case 'image_i18n':
            return imageField(field, ctx);
        case 'link':
            return linkField(field, ctx);
        case 'color':
            return colorField(field, ctx);
        case 'select':
        case 'product_source':
            return selectField(field, ctx);
        case 'toggle':
            return toggleField(field, ctx);
        case 'number':
            return numberField(field, ctx);
        case 'datetime':
            return datetimeField(field, ctx);
        case 'flash_sale':
        case 'banner':
        case 'category':
        case 'brand':
            return singlePicker(field, ctx);
        case 'categories':
        case 'brands':
        case 'products':
            return listPicker(field, ctx);
        case 'textarea': {
            const key = field.keys[0];

            return wrap(field, ctx, [key], textInput(field, ctx, key, null, true));
        }
        case 'text':
        default: {
            const key = field.keys[0];
            const input = textInput(field, ctx, key, null);
            input.id = `pb2-f-${++uid}`;
            if (/url|width|height/.test(field.name)) input.dir = 'ltr';

            return wrap(field, ctx, [key], input, { labelFor: input.id });
        }
    }
}

/** Show / hide fields according to their `show_when` conditions against `values`. */
export function applyShowWhen(container, values) {
    container.querySelectorAll('.pb2-field[data-show-when]').forEach((el) => {
        let conditions = {};
        try {
            conditions = JSON.parse(el.dataset.showWhen);
        } catch (e) {
            conditions = {};
        }
        const visible = Object.entries(conditions).every(([key, expected]) => {
            const actual = values[key] ?? null;

            return Array.isArray(expected) ? expected.map(String).includes(String(actual)) : String(expected) === String(actual);
        });
        el.hidden = !visible;
    });
}

export function clearErrors(container) {
    container.querySelectorAll('.pb2-field.has-error').forEach((el) => {
        el.classList.remove('has-error');
        const message = el.querySelector(':scope > .pb2-error');
        message.hidden = true;
        message.textContent = '';
    });
}

/**
 * Map 422 errors (`config.title_en`, `items.2.link_url`, `settings.cta_url`, `products.0`) onto fields.
 * Returns {unmatched: [messages], first: element|null}.
 */
export function showErrors(container, errors) {
    const fields = [...container.querySelectorAll('.pb2-field')];
    const unmatched = [];
    let first = null;

    for (const [key, messages] of Object.entries(errors || {})) {
        const message = Array.isArray(messages) ? messages[0] : messages;
        const base = key.replace(/^(products|categories|brands)\.\d+$/, '$1');
        const el = fields.find((candidate) => (candidate.dataset.keys || '').split(' ').includes(base));
        if (!el) {
            unmatched.push({ key, message });
            continue;
        }
        el.classList.add('has-error');
        const slot = el.querySelector(':scope > .pb2-error');
        slot.textContent = message;
        slot.hidden = false;
        first ||= el;
    }

    return { unmatched, first };
}
