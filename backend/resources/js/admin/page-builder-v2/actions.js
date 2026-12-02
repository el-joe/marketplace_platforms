/**
 * Page Builder v2 — data loading and section-level mutations (optimistic where it is safe).
 */
import { PB, api, route, t, toast, errorMessage, confirmDialog, withBookingConfirm } from './util';
import { state, emit, findSection, replaceSection, select, setDirty } from './store';

let loadToken = 0;

export async function loadLibrary() {
    if (state.library) return state.library;
    const pageType = state.page?.page_type ? `?page_type=${encodeURIComponent(state.page.page_type)}` : '';
    const response = await api('GET', route('templates') + pageType);
    state.library = response.data;
    state.libraryPageType = state.page?.page_type || null;

    return state.library;
}

/** Load (or reload) the structure of a page. `keepSelection` keeps the selected section if it still exists. */
export async function loadStructure(pageId, { keepSelection = false, silent = false } = {}) {
    const token = ++loadToken;
    state.pageId = pageId;
    state.loadError = null;

    if (!silent) {
        state.loading = true;
        emit('loading');
    }

    try {
        const response = await api('GET', route('structure', pageId));
        if (token !== loadToken) return;

        const data = response.data;
        if (state.libraryPageType !== data.page.page_type) state.library = null;
        applyStructure(data, keepSelection);
    } catch (error) {
        if (token !== loadToken) return;
        state.loadError = errorMessage(error);
        state.page = null;
        state.sections = [];
    } finally {
        if (token === loadToken) {
            state.loading = false;
            emit('loading');
            emit('page');
            emit('structure');
            emit('selection', { source: 'load' });
        }
    }
}

export function applyStructure(data, keepSelection = false) {
    state.page = data.page;
    state.sections = data.sections || [];
    state.looseBlocks = data.loose_blocks || [];
    state.needsConversion = !!data.needs_conversion;

    const listed = PB.pages.find((page) => page.id === data.page.id);
    if (listed) Object.assign(listed, { status: data.page.status, version: data.page.version, name: data.page.name });

    if (!keepSelection || !findSection(state.selection.sectionId)) {
        state.selection = { sectionId: null, slotKey: null, item: null };
        setDirty(false);
    }
}

export function clearPage() {
    loadToken++;
    Object.assign(state, { pageId: null, page: null, sections: [], looseBlocks: [], needsConversion: false, loading: false, loadError: null });
    state.selection = { sectionId: null, slotKey: null, item: null };
    setDirty(false);
    emit('loading');
    emit('page');
    emit('structure');
    emit('selection', { source: 'load' });
}

const pending = new Set();
export const isBusy = (id) => pending.has(id);

async function busy(id, work) {
    if (pending.has(id)) return null;
    pending.add(id);
    emit('structure');
    try {
        return await work();
    } finally {
        pending.delete(id);
        emit('structure');
    }
}

/** Enable / disable with optimistic UI; rolls back when the server refuses. */
export async function toggleSection(id) {
    const section = findSection(id);
    if (!section) return;

    const target = !section.is_visible;
    const before = { is_visible: section.is_visible, hidden: section.status.hidden, chips: section.chips };

    await busy(id, async () => {
        section.is_visible = target;
        section.status.hidden = !target;
        section.chips = target ? section.chips.filter((chip) => chip.key !== 'hidden') : [{ key: 'hidden', label: t('chips.hidden') }, ...section.chips];
        emit('structure');

        try {
            const response = await withBookingConfirm((confirm) => api('POST', route('sectionToggle', id), { is_visible: target, confirm }));
            if (response === null) throw new Error('cancelled');
            replaceSection(response.data.section);
            toast.success(response.message);
        } catch (error) {
            Object.assign(section, { is_visible: before.is_visible, chips: before.chips });
            section.status.hidden = before.hidden;
            if (error.message !== 'cancelled') toast.error(errorMessage(error));
        }
    });
}

export async function duplicateSection(id) {
    const index = state.sections.findIndex((section) => section.id === id);
    if (index === -1) return;

    await busy(id, async () => {
        try {
            const response = await api('POST', route('sectionDuplicate', id));
            state.sections.splice(index + 1, 0, response.data.section);
            emit('structure');
            toast.success(response.message);
            await select({ sectionId: response.data.section.id }, { source: 'action' });
        } catch (error) {
            toast.error(errorMessage(error));
        }
    });
}

export async function deleteSection(id) {
    const section = findSection(id);
    if (!section) return;

    const ok = await confirmDialog({
        title: t('confirm.delete_title'),
        text: t(state.page?.is_published && section.is_visible ? 'confirm.delete_text_live' : 'confirm.delete_text', { name: section.label || section.template_name || '' }),
        confirmText: t('actions.delete'),
        danger: true,
    });
    if (!ok) return;

    await busy(id, async () => {
        try {
            const response = await withBookingConfirm((confirm) => api('DELETE', route('sectionDelete', id), { confirm }));
            if (response === null) return;

            state.sections = state.sections.filter((row) => row.id !== id);
            if (state.selection.sectionId === id) {
                setDirty(false);
                await select({ sectionId: null }, { force: true, source: 'action' });
            }
            emit('structure');
            toast.success(response.message);
        } catch (error) {
            toast.error(errorMessage(error));
        }
    });
}

/** Persist a new order (array of section ids); optimistic with rollback. */
export async function reorderSections(ids) {
    const before = state.sections;
    const byId = new Map(before.map((section) => [section.id, section]));
    state.sections = ids.map((id) => byId.get(id)).filter(Boolean);
    emit('structure');

    try {
        const response = await api('POST', route('reorder', state.pageId), { sections: ids });
        toast.success(response.message);

        return true;
    } catch (error) {
        state.sections = before;
        emit('structure');
        toast.error(errorMessage(error));

        return false;
    }
}

export function moveSection(id, delta) {
    const ids = state.sections.map((section) => section.id);
    const from = ids.indexOf(id);
    const to = from + delta;
    if (from === -1 || to < 0 || to >= ids.length) return Promise.resolve(false);
    ids.splice(to, 0, ids.splice(from, 1)[0]);

    return reorderSections(ids);
}

export async function renameSection(id, label) {
    const section = findSection(id);
    const name = label.trim();
    if (!section || name === '' || name === section.label) return;

    const key = document.documentElement.lang === 'ar' ? 'name_ar' : 'name_en';
    const before = section.label;
    section.label = name;
    emit('structure');

    try {
        const response = await api('PUT', route('sectionUpdate', id), { [key]: name });
        replaceSection(response.data.section);
        emit('selection', { source: 'refresh', sameForm: true });
        toast.success(response.message);
    } catch (error) {
        section.label = before;
        emit('structure');
        toast.error(errorMessage(error));
    }
}

/** Insert a template at `position` (0-based index in the list), select it and scroll to it. */
export async function addSection(templateKey, position) {
    const response = await api('POST', route('sectionStore', state.pageId), { template_key: templateKey, position });
    const section = response.data.section;
    const index = Math.max(0, Math.min(position ?? state.sections.length, state.sections.length));
    state.sections.splice(index, 0, section);
    emit('structure');
    toast.success(response.message);
    await select({ sectionId: section.id }, { source: 'action' });

    return section;
}
