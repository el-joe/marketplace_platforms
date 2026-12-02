/**
 * Page Builder v2 — preview drawer: the signed storefront preview (hidden sections included) in an iframe
 * at the chosen device width, EN/AR switch, "open in new tab". When the storefront cannot be reached the
 * drawer says so and lists what the preview API returns instead.
 */
import { h, icon, t, api, route, errorMessage, spinner, trapFocus } from './util';
import { state, on, emit } from './store';

let host;
let drawer = null;
let releaseFocus = null;
let opener = null;
let token = 0;
const view = { lang: 'en', status: 'loading', link: null, summary: null, error: null };

const WIDTHS = { desktop: '100%', tablet: '768px', mobile: '390px' };

export function initPreview(el) {
    host = el;
    on('device', () => drawer && load());
}

export async function openPreview() {
    if (!state.page) return;
    opener = document.activeElement;
    view.lang = document.documentElement.lang === 'ar' ? 'ar' : 'en';
    document.body.classList.add('overflow-hidden');
    document.addEventListener('keydown', onKeydown, true);
    await load();
}

function close() {
    if (!drawer) return;
    token++;
    releaseFocus?.();
    drawer.remove();
    drawer = null;
    document.body.classList.remove('overflow-hidden');
    document.removeEventListener('keydown', onKeydown, true);
    if (opener?.isConnected) opener.focus();
}

function onKeydown(event) {
    if (event.key === 'Escape' && drawer) {
        event.preventDefault();
        event.stopPropagation();
        close();
    }
}

/** A cross-origin page cannot be inspected; an opaque response still proves the host answers. */
async function reachable(url) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 8000);
    try {
        await fetch(url, { mode: 'no-cors', cache: 'no-store', credentials: 'omit', signal: controller.signal });

        return true;
    } catch (e) {
        return false;
    } finally {
        clearTimeout(timer);
    }
}

async function apiSummary(url) {
    try {
        const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'omit' });
        if (!response.ok) return null;
        const json = await response.json();
        const sections = json?.data?.page_builder?.sections;
        if (!Array.isArray(sections)) return null;

        return sections.map((section) => ({
            name: section.name_i18n?.[view.lang] || section.name || section.template,
            template: section.template,
            hidden: !!section.is_hidden,
            blocks: Object.keys(section.slots || {}).length,
        }));
    } catch (e) {
        return null;
    }
}

async function load() {
    const current = ++token;
    Object.assign(view, { status: 'loading', link: null, summary: null, error: null });
    draw();

    try {
        const response = await api('GET', `${route('previewUrl', state.pageId)}?hidden=1&device=${state.device}&lang=${view.lang}`);
        if (current !== token) return;
        view.link = response.data;

        if (await reachable(view.link.storefront_url)) {
            if (current !== token) return;
            view.status = 'ready';
        } else {
            const summary = await apiSummary(view.link.api_url);
            if (current !== token) return;
            view.summary = summary || state.sections.map((section) => ({ name: section.label, template: section.template, hidden: !section.is_visible, blocks: section.slots.length }));
            view.status = 'unreachable';
        }
    } catch (error) {
        if (current !== token) return;
        view.status = 'error';
        view.error = errorMessage(error);
    }
    draw();
}

function body() {
    if (view.status === 'loading') {
        return h('div', { class: 'pb2-pv-state' }, spinner(), h('p', {}, t('preview.loading')));
    }
    if (view.status === 'error') {
        return h('div', { class: 'pb2-pv-state' }, icon('warning', 'pb2-empty-ico'), h('p', { class: 'pb2-empty-title' }, t('preview.error')), h('p', {}, view.error),
            h('button', { type: 'button', class: 'btn-secondary btn-sm', onClick: load }, t('actions.retry')));
    }
    if (view.status === 'unreachable') {
        return h('div', { class: 'pb2-pv-state pb2-pv-state--summary' },
            h('div', { class: 'pb2-notice pb2-notice--warning' }, icon('warning'), h('div', {},
                h('strong', {}, t('preview.unreachable_title')),
                h('p', {}, t('preview.unreachable_text', { url: new URL(view.link.storefront_url).origin })),
            )),
            h('h3', { class: 'pb2-group-title' }, t('preview.summary_title', { count: view.summary.length })),
            h('ol', { class: 'pb2-pv-summary' }, view.summary.map((row) => h('li', { class: row.hidden ? 'is-hidden' : '' },
                h('strong', {}, row.name || row.template || '—'),
                h('span', { class: 'pb2-muted' }, [row.template, t('library.blocks', { count: row.blocks })].filter(Boolean).join(' · ')),
                row.hidden ? h('span', { class: 'badge badge-secondary pb2-chip' }, t('chips.hidden')) : null,
            ))),
            h('button', { type: 'button', class: 'btn-secondary btn-sm', onClick: load }, icon('refresh'), t('actions.retry')),
        );
    }

    return h('div', { class: `pb2-pv-stage pb2-pv-stage--${state.device}` },
        h('iframe', {
            class: 'pb2-pv-frame',
            src: view.link.storefront_url,
            title: t('preview.frame_title'),
            style: { width: WIDTHS[state.device] || '100%' },
            referrerpolicy: 'no-referrer',
        }),
    );
}

function segmented(label, options, active, onPick) {
    return h('div', { class: 'pb2-seg', role: 'group', 'aria-label': label }, options.map((option) => h('button', {
        type: 'button',
        class: `pb2-seg-btn${option.value === active ? ' is-active' : ''}`,
        'aria-pressed': option.value === active ? 'true' : 'false',
        title: option.label,
        onClick: () => onPick(option.value),
    }, option.label)));
}

function draw() {
    const hadFocus = drawer?.contains(document.activeElement) ? document.activeElement?.dataset?.pvFocus : null;
    const next = h('div', { class: 'pb2-drawer-backdrop', onMousedown: (event) => event.target === next && close() },
        h('aside', { class: 'pb2-drawer pb2-pv', role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'pb2-pv-title' },
            h('header', { class: 'pb2-pv-head' },
                h('div', { class: 'pb2-pv-titles' },
                    h('h2', { id: 'pb2-pv-title' }, t('preview.title')),
                    h('p', { class: 'pb2-muted' }, t('preview.subtitle')),
                ),
                segmented(t('topbar.device'), ['desktop', 'tablet', 'mobile'].map((value) => ({ value, label: t('devices.' + value) })), state.device, (value) => {
                    state.device = value;
                    emit('device');
                }),
                segmented(t('props.language'), [{ value: 'en', label: 'EN' }, { value: 'ar', label: 'AR' }], view.lang, (value) => {
                    view.lang = value;
                    load();
                }),
                view.link ? h('a', { class: 'btn-secondary btn-sm', href: view.link.storefront_url, target: '_blank', rel: 'noopener' }, icon('external'), h('span', {}, t('preview.new_tab'))) : null,
                h('button', { type: 'button', class: 'pb2-iconbtn', 'aria-label': t('actions.close'), dataset: { pvFocus: 'close' }, onClick: close }, icon('x')),
            ),
            h('div', { class: 'pb2-pv-body' }, body()),
        ),
    );

    if (drawer) {
        releaseFocus?.();
        drawer.replaceWith(next);
    } else {
        host.append(next);
    }
    drawer = next;
    releaseFocus = trapFocus(drawer);
    if (!hadFocus || hadFocus === 'close') drawer.querySelector('[data-pv-focus="close"]').focus();
}
