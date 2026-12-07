/**
 * Page Builder v2 — left pane "Page structure": ordered section cards with drag + keyboard reorder,
 * inline rename, enable switch, duplicate, delete and the "+ Add section" affordances.
 */
import Sortable from 'sortablejs';
import { PB, h, icon, t, spinner } from './util';
import { state, on, select } from './store';
import { layoutFor, miniWireframe } from './wireframe';
import * as actions from './actions';
import { openLibrary } from './library';

let root;
let sortable = null;
let renamingId = null;
let focusAfterRender = null;

const CHIP_CLASS = {
    hidden: 'badge-secondary',
    scheduled: 'badge-info',
    expired: 'badge-secondary',
    device: 'badge-primary',
    incomplete: 'badge-warning',
    legacy: 'badge-secondary',
};

export function initStructure(el) {
    root = el;
    on('structure', render);
    on('loading', render);
    on('device', render);
    on('selection', ({ source } = {}) => {
        markSelected();
        if (source !== 'structure') scrollToSelected();
    });
    render();
}

function skeleton() {
    return h('div', { class: 'pb2-st-list', 'aria-busy': 'true' },
        Array.from({ length: 6 }, () => h('div', { class: 'pb2-st-card pb2-st-card--skeleton' },
            h('span', { class: 'pb2-skel pb2-skel--thumb' }),
            h('span', { class: 'pb2-skel-lines' }, h('span', { class: 'pb2-skel pb2-skel--line' }), h('span', { class: 'pb2-skel pb2-skel--line pb2-skel--short' })),
        )));
}

function addRow(position, primary = false) {
    if (!PB.canManage) return null;

    return h('button', {
        type: 'button',
        class: primary ? 'pb2-st-add pb2-st-add--primary' : 'pb2-st-add',
        'aria-label': t('structure.add_here'),
        onClick: () => openLibrary(position),
    }, icon('plus'), h('span', {}, t('structure.add_section')));
}

function card(section, index) {
    const selected = state.selection.sectionId === section.id;
    const busy = actions.isBusy(section.id);
    const grid = layoutFor(section.layout, state.device);
    const label = section.label || section.template_name || t('structure.untitled');

    const labelEl = renamingId === section.id
        ? h('input', {
            type: 'text',
            class: 'pb2-st-rename',
            value: label,
            maxlength: '150',
            'aria-label': t('structure.rename'),
            onClick: (event) => event.stopPropagation(),
            onKeydown: (event) => {
                event.stopPropagation();
                if (event.key === 'Enter') event.target.blur();
                if (event.key === 'Escape') {
                    renamingId = null;
                    focusAfterRender = `[data-section-id="${section.id}"] .pb2-st-main`;
                    render();
                }
            },
            onBlur: (event) => {
                if (renamingId !== section.id) return;
                renamingId = null;
                const value = event.target.value;
                render();
                actions.renameSection(section.id, value);
            },
        })
        : h('span', { class: 'pb2-st-label', title: label }, label);

    const chips = section.chips.length
        ? h('span', { class: 'pb2-st-chips' }, section.chips.map((chip) => h('span', { class: `badge ${CHIP_CLASS[chip.key] || 'badge-secondary'} pb2-chip pb2-chip--${chip.key}` }, chip.label)))
        : null;

    const main = h(renamingId === section.id ? 'div' : 'button', renamingId === section.id ? { class: 'pb2-st-main' } : {
        type: 'button',
        class: 'pb2-st-main',
        'aria-pressed': selected ? 'true' : 'false',
        'aria-label': t('structure.select', { name: label }),
        onClick: () => select({ sectionId: section.id }, { source: 'structure' }),
        onDblclick: () => PB.canManage && startRename(section.id),
    },
        miniWireframe(grid, 'xs'),
        h('span', { class: 'pb2-st-text' },
            labelEl,
            h('span', { class: 'pb2-st-template' }, section.template_name || t('structure.no_template')),
            chips,
        ),
    );

    const toggle = PB.canManage ? h('button', {
        type: 'button',
        role: 'switch',
        class: 'pb2-switch',
        'aria-checked': section.is_visible ? 'true' : 'false',
        'aria-label': t(section.is_visible ? 'structure.disable' : 'structure.enable', { name: label }),
        title: t(section.is_visible ? 'structure.visible_on' : 'structure.visible_off'),
        disabled: busy,
        onClick: (event) => {
            event.stopPropagation();
            actions.toggleSection(section.id);
        },
    }, h('span', { class: 'pb2-switch-knob' })) : null;

    const tool = (name, labelKey, handler, extra = {}) => h('button', {
        type: 'button',
        class: `pb2-iconbtn${extra.danger ? ' pb2-iconbtn--danger' : ''}`,
        title: t(labelKey),
        'aria-label': `${t(labelKey)}: ${label}`,
        disabled: busy || extra.disabled,
        dataset: { tool: name },
        onClick: async (event) => {
            event.stopPropagation();
            await handler();
        },
    }, icon(extra.icon || name));

    const tools = PB.canManage ? h('div', { class: 'pb2-st-tools' },
        tool('up', 'structure.move_up', async () => {
            focusAfterRender = `[data-section-id="${section.id}"] [data-tool="up"]`;
            await actions.moveSection(section.id, -1);
        }, { icon: 'chevron-up', disabled: index === 0 }),
        tool('down', 'structure.move_down', async () => {
            focusAfterRender = `[data-section-id="${section.id}"] [data-tool="down"]`;
            await actions.moveSection(section.id, 1);
        }, { icon: 'chevron-down', disabled: index === state.sections.length - 1 }),
        tool('rename', 'structure.rename', () => startRename(section.id), { icon: 'pencil' }),
        section.can_duplicate ? tool('duplicate', 'structure.duplicate', () => actions.duplicateSection(section.id)) : null,
        tool('delete', 'structure.delete', () => actions.deleteSection(section.id), { icon: 'trash', danger: true }),
        busy ? spinner() : null,
    ) : null;

    return h('li', {
        class: `pb2-st-item${selected ? ' is-selected' : ''}${section.is_visible ? '' : ' is-hidden'}`,
        dataset: { sectionId: section.id },
    },
        h('div', { class: 'pb2-st-card' },
            PB.canManage ? h('span', { class: 'pb2-st-handle', title: t('structure.drag'), 'aria-hidden': 'true' }, icon('grip')) : null,
            main,
            toggle,
            tools,
        ),
        addRow(index + 1),
    );
}

function startRename(id) {
    renamingId = id;
    render();
    const input = root.querySelector('.pb2-st-rename');
    input?.focus();
    input?.select();
}

function notice() {
    const pageNotices = (state.page?.notices || []).map((text) => h('div', { class: 'pb2-notice pb2-notice--warning', role: 'note' }, icon('warning'), h('p', {}, text)));
    if (!state.needsConversion && !state.looseBlocks.length) return pageNotices.length ? h('div', {}, ...pageNotices) : null;

    return h('div', { class: 'pb2-notice pb2-notice--warning', role: 'note' },
        icon('warning'),
        h('div', {},
            h('strong', {}, t('structure.conversion_title')),
            h('p', {}, t('structure.conversion_text')),
            state.looseBlocks.length ? h('p', {}, t('structure.loose_blocks', { count: state.looseBlocks.length })) : null,
        ),
    );
}

function render() {
    if (!root) return;
    sortable?.destroy();
    sortable = null;

    const head = h('div', { class: 'pb2-pane-head' },
        h('h2', { class: 'pb2-pane-title' }, t('structure.title')),
        state.page && !state.loading ? h('span', { class: 'pb2-pane-meta' }, t('structure.count', { count: state.sections.length })) : null,
    );

    let body;
    if (state.loading) {
        body = skeleton();
    } else if (state.loadError) {
        body = h('div', { class: 'pb2-empty' }, icon('warning', 'pb2-empty-ico'), h('p', { class: 'pb2-empty-title' }, t('errors.load_title')), h('p', {}, state.loadError),
            h('button', { type: 'button', class: 'btn-secondary btn-sm', onClick: () => actions.loadStructure(state.pageId) }, t('actions.retry')));
    } else if (!state.page) {
        body = h('div', { class: 'pb2-empty' }, icon('layers', 'pb2-empty-ico'), h('p', { class: 'pb2-empty-title' }, t('structure.no_page_title')), h('p', {}, t('structure.no_page_text')));
    } else if (!state.sections.length) {
        body = h('div', { class: 'pb2-empty' },
            icon('layers', 'pb2-empty-ico'),
            h('p', { class: 'pb2-empty-title' }, t('structure.empty_title')),
            h('p', {}, t(PB.canManage ? 'structure.empty_text' : 'structure.empty_text_readonly')),
            addRow(0, true),
        );
    } else {
        const list = h('ol', { class: 'pb2-st-list', 'aria-label': t('structure.title') }, state.sections.map(card));
        body = h('div', {}, notice(), addRow(0), list, addRow(state.sections.length, true));

        if (PB.canManage) {
            sortable = Sortable.create(list, {
                handle: '.pb2-st-handle',
                draggable: '.pb2-st-item',
                animation: 150,
                ghostClass: 'pb2-st-ghost',
                chosenClass: 'pb2-st-chosen',
                onEnd: (event) => {
                    if (event.oldIndex === event.newIndex) return;
                    actions.reorderSections([...list.querySelectorAll(':scope > .pb2-st-item')].map((item) => item.dataset.sectionId));
                },
            });
        }
    }

    const scrollTop = root.querySelector('.pb2-pane-scroll')?.scrollTop || 0;
    root.replaceChildren(head, h('div', { class: 'pb2-pane-scroll' }, body));
    root.querySelector('.pb2-pane-scroll').scrollTop = scrollTop;

    if (focusAfterRender) {
        root.querySelector(focusAfterRender)?.focus();
        focusAfterRender = null;
    }
}

function markSelected() {
    root?.querySelectorAll('.pb2-st-item').forEach((item) => {
        const selected = item.dataset.sectionId === state.selection.sectionId;
        item.classList.toggle('is-selected', selected);
        item.querySelector('.pb2-st-main')?.setAttribute('aria-pressed', selected ? 'true' : 'false');
    });
}

function scrollToSelected() {
    const item = root?.querySelector('.pb2-st-item.is-selected');
    item?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
}
