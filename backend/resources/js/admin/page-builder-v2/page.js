/**
 * Page Builder v2 — top bar: page picker, status, device switch and the page-level actions
 * (create / settings / copy / delete / publish / clear cache / version history / reset to default).
 * The create, edit and copy modals and the version drawer are the existing Blade partials.
 */
import { PB, h, t, api, route, toast, errorMessage, confirmDialog, withBookingConfirm, escapeHtml, isBlocking } from './util';
import { state, on, emit, setDirty } from './store';
import { loadStructure, applyStructure, clearPage } from './actions';
import { openPreview } from './preview';
import { openLibrary } from './library';

const $ = window.jQuery;
const el = (id) => document.getElementById(id);
const STORAGE_KEY = 'pb2:last-page';

/* ───────────────────────────── page picker ───────────────────────────── */

function countryName(id) {
    const country = PB.countries.find((row) => row.id === id);

    return country ? `${country.name}${country.code ? ` (${country.code.toUpperCase()})` : ''}` : t('topbar.no_country');
}

function rebuildPicker() {
    const select = el('pb2-page-select');
    if (!select) return;

    const groups = new Map();
    PB.pages.forEach((page) => {
        const key = page.country_id || '';
        if (!groups.has(key)) groups.set(key, []);
        groups.get(key).push(page);
    });

    select.replaceChildren(h('option', { value: '' }, t('topbar.select_page')));
    [...groups.entries()]
        .sort((a, b) => countryName(a[0]).localeCompare(countryName(b[0])))
        .forEach(([countryId, pages]) => {
            const group = h('optgroup', { label: countryName(countryId) });
            pages
                .sort((a, b) => (a.page_type === 'home' ? -1 : 0) - (b.page_type === 'home' ? -1 : 0) || a.name.localeCompare(b.name))
                .forEach((page) => {
                    const type = t('page_types.' + page.page_type) === 'page_types.' + page.page_type ? page.page_type : t('page_types.' + page.page_type);
                    const status = page.status || 'draft';
                    // Status before opening, so a live page is never edited by mistake for its draft twin.
                    group.append(h('option', { value: page.id, dataset: { status } }, `${status === 'published' ? '●' : '○'} ${page.name} · ${type} · ${t('status.' + status)}`));
                });
            select.append(group);
        });
    select.value = state.pageId || '';
}

async function switchPage(id) {
    if (id === (state.pageId || '')) return;
    if (!(await state.guard())) {
        el('pb2-page-select').value = state.pageId || '';

        return;
    }
    setDirty(false);

    const url = new URL(window.location.href);
    if (id) {
        url.searchParams.set('page', id);
        try { localStorage.setItem(STORAGE_KEY, id); } catch (e) { /* private mode */ }
        window.history.replaceState({}, '', url);
        await loadStructure(id);
    } else {
        url.searchParams.delete('page');
        window.history.replaceState({}, '', url);
        clearPage();
    }
}

/* ───────────────────────────── top bar state ───────────────────────────── */

function drawTopbar() {
    const page = state.page;
    // The picker shows each page's status: refresh it when the open page's status changes (publish).
    const option = page && el('pb2-page-select')?.querySelector(`option[value="${page.id}"]`);
    if (option && option.dataset.status !== (page.status || 'draft')) rebuildPicker();
    const pill = el('pb2-status');
    if (pill) {
        pill.hidden = !page;
        if (page) {
            pill.dataset.status = page.status || 'draft';
            pill.textContent = `${t('status.' + (page.status || 'draft'))}${page.is_published ? ` · v${page.version}` : ''}`;
        }
    }

    document.querySelectorAll('[data-pb2-needs-page]').forEach((node) => {
        node.disabled = !page;
        node.classList.toggle('is-disabled', !page);
    });
    const reset = el('pb2-reset');
    if (reset) reset.hidden = !(page && page.can_reset_default);
    const publish = el('pb2-publish');
    if (publish) publish.querySelector('[data-label]').textContent = t(page?.is_published ? 'topbar.republish' : 'topbar.publish');

    drawSaveState();
}

function drawSaveState() {
    const node = el('pb2-save-state');
    if (!node) return;
    node.hidden = !state.page;
    node.dataset.state = state.dirty ? 'dirty' : 'saved';
    node.querySelector('[data-label]').textContent = t(state.dirty ? 'topbar.unsaved' : 'topbar.saved');
}

function drawDevice() {
    document.querySelectorAll('[data-pb2-device]').forEach((button) => {
        const active = button.dataset.pb2Device === state.device;
        button.classList.toggle('is-active', active);
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    el('pb2-app')?.setAttribute('data-device', state.device);
}

/* ───────────────────────────── page actions ───────────────────────────── */

async function publish() {
    if (!state.page || !(await state.guard())) return;
    const problems = state.sections.filter((section) => section.is_visible && section.issues.some(isBlocking));
    const list = problems.length
        ? `<p>${escapeHtml(t('confirm.incomplete_title', { count: problems.length }))}</p><ul class="pb2-swal-list">${problems.map((section) => `<li><strong>${escapeHtml(section.label || section.template_name || '')}</strong>: ${escapeHtml(section.issues.filter(isBlocking).map((issue) => issue.message).join(' '))}</li>`).join('')}</ul>`
        : '';
    const ok = await confirmDialog({
        title: t('confirm.publish_title'),
        html: `${list}<p>${escapeHtml(t(state.page.is_published ? 'confirm.republish_text' : 'confirm.publish_text'))}</p>`,
        confirmText: t('topbar.publish'),
    });
    if (!ok) return;

    const button = el('pb2-publish');
    button.disabled = true;
    try {
        await api('POST', route('pagePublish', state.pageId), { reason: 'Published from page builder' });
        toast.success(t('messages.published'));
        await loadStructure(state.pageId, { keepSelection: true, silent: true });
    } catch (error) {
        toast.error(errorMessage(error));
    } finally {
        button.disabled = false;
    }
}

async function resetDefault() {
    if (!state.page?.can_reset_default || !(await state.guard())) return;
    const ok = await confirmDialog({
        title: t('confirm.reset_title'),
        html: `<p>${escapeHtml(t('confirm.reset_text', { name: state.page.name }))}</p><p class="pb2-swal-hint">${escapeHtml(t(state.page.is_published ? 'confirm.reset_live' : 'confirm.reset_history'))}</p>`,
        confirmText: t('confirm.reset_confirm'),
        danger: true,
    });
    if (!ok) return;

    const button = el('pb2-reset');
    button.disabled = true;
    try {
        const response = await withBookingConfirm((confirm) => api('POST', route('pageReset', state.pageId), { confirm }));
        if (response === null) return;
        applyStructure(response.data);
        emit('page');
        emit('structure');
        emit('selection', { source: 'load' });
        toast.success(response.message);
    } catch (error) {
        toast.error(errorMessage(error));
    } finally {
        button.disabled = false;
    }
}

async function clearCache() {
    if (!state.page) return;
    try {
        await api('POST', route('pageClearCache', state.pageId));
        toast.success(t('messages.cache_cleared'));
    } catch (error) {
        toast.error(errorMessage(error));
    }
}

async function deletePage() {
    if (!state.page) return;
    const ok = await confirmDialog({ title: t('confirm.delete_page_title'), text: t('confirm.delete_page_text', { name: state.page.name }), confirmText: t('actions.delete'), danger: true });
    if (!ok) return;

    const id = state.pageId;
    try {
        const response = await withBookingConfirm((confirm) => api('DELETE', route('pageDelete', id), { confirm }));
        if (response === null) return;
        PB.pages = PB.pages.filter((page) => page.id !== id);
        setDirty(false);
        try { localStorage.removeItem(STORAGE_KEY); } catch (e) { /* ignore */ }
        clearPage();
        rebuildPicker();
        const url = new URL(window.location.href);
        url.searchParams.delete('page');
        window.history.replaceState({}, '', url);
        toast.success(t('messages.page_deleted'));
    } catch (error) {
        toast.error(errorMessage(error));
    }
}

function toggleReference($modal, typeSelector) {
    const type = $(typeSelector).val();
    $modal.find('[data-reference-field]').addClass('hidden');
    if (type) $modal.find(`[data-reference-field="${type}"]`).removeClass('hidden');
}

function submitting(form, work) {
    const button = document.querySelector(`button[type="submit"][form="${form.id}"]`);
    if (button?.disabled) return;
    if (button) button.disabled = true;
    work().finally(() => {
        if (button) button.disabled = false;
    });
}

// Inline Arabic/English messages instead of the browser's native validation bubbles.
function validateRequired(form) {
    form.querySelectorAll('.form-error-message').forEach((node) => node.remove());
    let first = null;
    form.querySelectorAll('[required]').forEach((field) => {
        if (field.value.trim() || field.closest('.hidden')) return;
        const p = h('p', { class: 'form-error-message text-xs text-danger-600 mt-1', role: 'alert' }, t(field.tagName === 'SELECT' ? 'messages.field_select_required' : 'messages.field_required'));
        (field.closest('.space-y-1') || field.parentElement).append(p);
        field.setAttribute('aria-invalid', 'true');
        field.addEventListener('input', () => { p.remove(); field.setAttribute('aria-invalid', 'false'); }, { once: true });
        field.addEventListener('change', () => { p.remove(); field.setAttribute('aria-invalid', 'false'); }, { once: true });
        first = first || field;
    });
    first?.focus();
    return !first;
}

function initModals() {
    if (!$) return;

    // Create
    el('pb2-new-page')?.addEventListener('click', async () => {
        if (!(await state.guard())) return;
        el('create-page-form').reset();
        $('#create-page-modal [data-reference-field] select').val(null).trigger('change');
        toggleReference($('#create-page-modal'), '#page_type');
        $('#create-page-modal').modal('open');
    });
    $('#page_type').on('change', () => toggleReference($('#create-page-modal'), '#page_type'));
    $('#edit_page_type').on('change', () => toggleReference($('#edit-page-modal'), '#edit_page_type'));

    $('#create-page-form').on('submit', function (event) {
        event.preventDefault();
        if (!validateRequired(this)) return;
        const raw = Object.fromEntries(new FormData(this).entries());
        const body = { name: raw.name, page_type: raw.page_type, country_id: raw.country_id };
        if (raw.page_type && raw.page_type !== 'home') body.reference_id = raw[`reference_${raw.page_type}_id`] || null;

        submitting(this, async () => {
            try {
                const response = await api('POST', route('pageCreate'), body);
                const page = response.page;
                PB.pages.unshift({ id: page.id, name: page.name, page_type: page.page_type, country_id: page.country_id, status: page.status || 'draft', version: page.version || 1, reference_id: page.reference_id || null });
                $('#create-page-modal').modal('close');
                toast.success(t('messages.page_created'));
                setDirty(false);
                rebuildPicker();
                el('pb2-page-select').value = page.id;
                await switchPage(page.id);
            } catch (error) {
                toast.error(errorMessage(error));
            }
        });
    });

    // Settings (edit)
    el('pb2-settings')?.addEventListener('click', async () => {
        const page = state.page;
        if (!page) return;
        const listed = PB.pages.find((row) => row.id === page.id) || {};
        $('#edit_name').val(page.name || '');
        $('#edit_page_type').val(page.page_type || '');
        $('#edit_country_id').val(page.country_id || '');
        $('#edit-page-modal [data-reference-field] select').empty().trigger('change');
        // Type and country are fixed once the page exists (moving a page to another store is a separate action).
        $('#edit_page_type, #edit_country_id').prop('disabled', true).trigger('change');
        toggleReference($('#edit-page-modal'), '#edit_page_type');
        $('#edit-page-modal').modal('open');

        if (listed.reference_id && page.page_type !== 'home') {
            let name = listed.reference_id;
            try {
                const meta = await api('GET', `${route('pageLoad')}?page_id=${page.id}`);
                name = meta?.page?.reference_name || name;
            } catch (e) { /* the id is shown instead */ }
            $(`#edit_reference_${page.page_type}_id`).append(new Option(name, listed.reference_id, true, true)).trigger('change');
        }
    });

    $('#edit-page-form').on('submit', function (event) {
        event.preventDefault();
        if (!state.page || !validateRequired(this)) return;
        const raw = Object.fromEntries(new FormData(this).entries());
        const type = state.page.page_type;
        const body = { name: raw.edit_name, page_type: type, country_id: state.page.country_id, reference_id: type && type !== 'home' ? raw[`edit_reference_${type}_id`] || null : null };

        submitting(this, async () => {
            try {
                await api('PUT', route('pageUpdate', state.pageId), body);
                const listed = PB.pages.find((row) => row.id === state.pageId);
                if (listed) Object.assign(listed, { name: body.name, page_type: body.page_type, country_id: body.country_id, reference_id: body.reference_id });
                $('#edit-page-modal').modal('close');
                toast.success(t('messages.page_updated'));
                await loadStructure(state.pageId, { keepSelection: true, silent: true });
                rebuildPicker();
            } catch (error) {
                toast.error(errorMessage(error));
            }
        });
    });

    // Copy to countries
    el('pb2-copy')?.addEventListener('click', () => {
        if (!state.page) return;
        $('#copy_name').val(state.page.name || '');
        $('#copy-country-list input[type="checkbox"]').prop('checked', false);
        $('#copy-country-list label').each(function () {
            $(this).toggleClass('hidden', String($(this).data('country-id')) === String(state.page.country_id));
        });
        $('#copy-select-all').prop('checked', false);
        refreshCopyCheck();
        $('#copy-page-modal').modal('open');
    });

    // Select all (only the countries that are shown) and the "same name already exists" pre-check.
    $('#copy-select-all').on('change', function () {
        $('#copy-country-list label:not(.hidden) input[type="checkbox"]').prop('checked', this.checked);
    });
    $('#copy-country-list').on('change', 'input', () => {
        const boxes = $('#copy-country-list label:not(.hidden) input[type="checkbox"]');
        $('#copy-select-all').prop('checked', boxes.length > 0 && boxes.filter(':checked').length === boxes.length);
    });
    let copyCheckTimer = null;
    $('#copy_name').on('input', () => {
        clearTimeout(copyCheckTimer);
        copyCheckTimer = setTimeout(refreshCopyCheck, 400);
    });

    async function refreshCopyCheck() {
        const warning = $('#copy-exists-warning').addClass('hidden');
        $('#copy-country-list .copy-exists-badge').addClass('hidden');
        if (!state.page) return;
        try {
            const response = await api('GET', `${route('pageCopyCheck', state.pageId)}?name=${encodeURIComponent($('#copy_name').val() || '')}`);
            const ids = (response.data?.existing_country_ids || []).map(String);
            const names = [];
            $('#copy-country-list label').each(function () {
                const found = ids.includes(String($(this).data('country-id')));
                $(this).find('.copy-exists-badge').toggleClass('hidden', !found);
                if (found) names.push($(this).find('span').first().text().trim());
            });
            if (names.length) warning.text(String(warning.data('template')).replace(':countries', names.join('، '))).removeClass('hidden');
        } catch (error) {
            // The pre-check is advisory; copying still works without it.
        }
    }

    $('#copy-page-form').on('submit', function (event) {
        event.preventDefault();
        if (!state.page) return;
        const ids = $('#copy-country-list input:checked').map((_, input) => input.value).get();
        if (!ids.length) {
            toast.error(t('messages.copy_pick_country'));

            return;
        }

        submitting(this, async () => {
            try {
                const response = await api('POST', route('pageCopy', state.pageId), { country_ids: ids, name: $('#copy_name').val() });
                (response.data?.pages || []).forEach((page) => PB.pages.unshift({ id: page.id, name: page.name, page_type: state.page.page_type, country_id: page.country_id, status: 'draft', version: 1 }));
                (response.data?.warnings || []).forEach((warning) => toast.warning(warning));
                $('#copy-page-modal').modal('close');
                rebuildPicker();
                toast.success(response.message || t('messages.page_copied'));
            } catch (error) {
                toast.error(errorMessage(error));
            }
        });
    });
}

/* ───────────────────────────── version history ───────────────────────────── */

async function openHistory() {
    if (!state.page) return;
    const drawer = el('version-drawer');
    const data = drawer?._x_dataStack?.[0];
    if (data) {
        data.revisions = [];
        data.loading = true;
    }
    window.dispatchEvent(new CustomEvent('open-version-drawer'));

    try {
        const response = await api('GET', route('pageRevisions', state.pageId));
        if (data) {
            data.revisions = (response.data || []).map((row) => ({ id: row.id, version: row.version, publish_reason: row.reason, published_by: row.published_by, created_at: row.created_at }));
        }
    } catch (error) {
        toast.error(errorMessage(error));
    } finally {
        if (data) data.loading = false;
    }
}

async function restoreRevision(id) {
    if (!(await state.guard())) return;
    const ok = await confirmDialog({ title: t('confirm.restore_title'), text: t('confirm.restore_text'), confirmText: t('confirm.restore_confirm'), danger: true });
    if (!ok) return;

    try {
        const response = await withBookingConfirm((confirm) => api('POST', route('revisionRestore', id), { confirm }));
        if (response === null) return;
        const drawer = el('version-drawer')?._x_dataStack?.[0];
        if (drawer) drawer.open = false;
        toast.success(t('messages.restored'));
        setDirty(false);
        await loadStructure(state.pageId);
    } catch (error) {
        toast.error(errorMessage(error));
    }
}

/* ───────────────────────────── boot ───────────────────────────── */

function initMenu() {
    const menu = el('pb2-more-menu');
    const button = el('pb2-more');
    if (!menu || !button) return;

    const set = (open) => {
        menu.hidden = !open;
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) menu.querySelector('button:not([disabled])')?.focus();
    };
    button.addEventListener('click', (event) => {
        event.stopPropagation();
        set(menu.hidden);
    });
    menu.addEventListener('click', () => set(false));
    document.addEventListener('click', (event) => {
        if (!menu.hidden && !menu.contains(event.target)) set(false);
    });
    menu.addEventListener('keydown', (event) => {
        const items = [...menu.querySelectorAll('button:not([disabled])')];
        const index = items.indexOf(document.activeElement);
        if (event.key === 'Escape') {
            set(false);
            button.focus();
        } else if (event.key === 'ArrowDown') {
            event.preventDefault();
            items[(index + 1) % items.length]?.focus();
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            items[(index - 1 + items.length) % items.length]?.focus();
        }
    });
}

export function initPage() {
    rebuildPicker();
    initModals();
    initMenu();

    el('pb2-page-select')?.addEventListener('change', (event) => switchPage(event.target.value));
    document.querySelectorAll('[data-pb2-device]').forEach((button) => button.addEventListener('click', () => {
        state.device = button.dataset.pb2Device;
        emit('device');
    }));
    el('pb2-preview')?.addEventListener('click', openPreview);
    el('pb2-history')?.addEventListener('click', openHistory);
    el('pb2-publish')?.addEventListener('click', publish);
    el('pb2-reset')?.addEventListener('click', resetDefault);
    el('pb2-clear-cache')?.addEventListener('click', clearCache);
    el('pb2-delete-page')?.addEventListener('click', deletePage);
    el('pb2-add-top')?.addEventListener('click', () => openLibrary(state.sections.length));

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-action="restore-page-revision"]');
        if (button) restoreRevision(button.dataset.revisionId);
    });

    on('page', () => {
        drawTopbar();
        rebuildPicker();
    });
    on('dirty', drawSaveState);
    on('device', drawDevice);
    drawTopbar();
    drawDevice();

    const requested = new URL(window.location.href).searchParams.get('page');
    let last = null;
    try { last = localStorage.getItem(STORAGE_KEY); } catch (e) { last = null; }
    const initial = [requested, last].find((id) => id && PB.pages.some((page) => page.id === id));
    if (initial) {
        el('pb2-page-select').value = initial;
        switchPage(initial);
    }
}
