/**
 * Page Builder v2 — the one shared state object plus a tiny event bus.
 * Events: page (page switched / reloaded), structure (sections changed), selection, device, dirty, loading.
 */

const listeners = {};

export const state = {
    pageId: null,
    page: null,
    sections: [],
    looseBlocks: [],
    needsConversion: false,
    library: null,
    device: 'desktop',
    selection: { sectionId: null, slotKey: null, item: null },
    dirty: false,
    loading: false,
    loadError: null,
    /** Set by the properties pane: resolves true when it is safe to drop the current form. */
    guard: async () => true,
};

export function on(event, callback) {
    (listeners[event] ||= []).push(callback);
}

export function emit(event, payload) {
    (listeners[event] || []).forEach((callback) => callback(payload));
}

export const findSection = (id) => state.sections.find((section) => section.id === id) || null;

export function findSlot(sectionId, slotKey) {
    return findSection(sectionId)?.slots.find((slot) => slot.key === slotKey) || null;
}

/** Replace one section in place (payload of a write endpoint) and notify. */
export function replaceSection(section) {
    const index = state.sections.findIndex((row) => row.id === section.id);
    if (index === -1) return;
    section.position = state.sections[index].position;
    state.sections[index] = section;
    emit('structure');
}

export function setDirty(dirty) {
    if (state.dirty === dirty) return;
    state.dirty = dirty;
    emit('dirty');
}

/**
 * Change the selection after the open form agreed (unsaved-changes guard).
 * `selection` = {sectionId, slotKey?, item?}; pass `force` to skip the guard.
 */
export async function select(selection, { force = false, source = null } = {}) {
    const next = { sectionId: null, slotKey: null, item: null, ...selection };
    const current = state.selection;

    // A section with a single block opens straight on that block.
    if (next.sectionId && !next.slotKey) {
        const slots = findSection(next.sectionId)?.slots || [];
        if (slots.length === 1) next.slotKey = slots[0].key;
    }
    const sameForm = current.sectionId === next.sectionId && current.slotKey === next.slotKey;

    if (!force && !sameForm && !(await state.guard())) return false;

    state.selection = next;
    emit('selection', { source, sameForm });

    return true;
}
