/**
 * Client note 23 (2026-12-09): on every panel form, empty required fields are
 * highlighted, the first one is scrolled into view, and a toast explains why
 * the form did not submit. Also marks required labels with * and highlights
 * fields named in server-side validation errors (window.__formErrors, set by
 * the panel layouts after a normal, non-AJAX submit).
 */
const tr = (key, fallback, vars) => {
    const v = typeof window.t === 'function' ? window.t(`shared.${key}`, vars) : null;
    return v && v !== `shared.${key}` ? v : fallback;
};

let lastToast = { msg: '', at: 0 };
const toastError = (msg) => {
    // Forms that also call reportValidity() themselves fire the check twice: show one toast.
    if (lastToast.msg === msg && Date.now() - lastToast.at < 1500) return;
    lastToast = { msg, at: Date.now() };
    if (window.Toast?.error) return window.Toast.error(msg);
    if (window.Toastify) {
        window.Toastify({ text: msg, duration: 4000, gravity: 'top', position: document.dir === 'rtl' ? 'left' : 'right', style: { background: '#dc2626' } }).showToast();
    }
};

const FIELDS = 'input:not([type=hidden]):not([type=submit]):not([type=button]), select, textarea';
const isVisible = (el) => !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length);

// The browser's validationMessage follows the browser language, not the panel's; use ours.
const messageFor = (el) => (el.validity && el.validity.valueMissing)
    ? tr('field_required', 'This field is required.')
    : tr('field_invalid', 'Please enter a valid value.');

function markInvalid(el, message) {
    el.classList.add('is-invalid');
    el.setAttribute('aria-invalid', 'true');
    const holder = el.closest('label') ? el.closest('label').parentElement : el.parentElement;
    if (message && holder && !holder.textContent.includes(message)) {
        const p = document.createElement('p');
        p.className = 'form-error js-required-error';
        p.textContent = message;
        (el.closest('label') || el).insertAdjacentElement('afterend', p);
    }
}

function clearInvalid(el) {
    el.classList.remove('is-invalid');
    el.removeAttribute('aria-invalid');
    const holder = (el.closest('label') || el).parentElement;
    holder?.querySelectorAll(':scope > .js-required-error').forEach((n) => n.remove());
}

function focusFirst(el) {
    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    try { el.focus({ preventScroll: true }); } catch (_) { /* not focusable */ }
}

// Native `invalid` events fire for every bad field on submit (forms without novalidate).
let pendingToast = null;
document.addEventListener('invalid', (e) => {
    const el = e.target;
    if (!(el instanceof HTMLElement)) return;
    markInvalid(el, messageFor(el));
    if (pendingToast) return;
    pendingToast = setTimeout(() => {
        const bad = el.form ? [...el.form.querySelectorAll('.is-invalid')] : [el];
        toastError(tr('required_fields_missing', `Please fill in the highlighted required fields (${bad.length}).`, { count: bad.length }));
        focusFirst(bad.find(isVisible) || el);
        pendingToast = null;
    }, 0);
}, true);

// Forms with `novalidate` skip the native check; still stop on visibly empty required fields.
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || !form.noValidate || form.hasAttribute('data-skip-required-check')) return;
    const empty = [...form.querySelectorAll('[required]')].filter((el) =>
        !el.disabled && isVisible(el) && !el.checkValidity());
    if (!empty.length) return;
    e.preventDefault();
    e.stopImmediatePropagation();
    empty.forEach((el) => markInvalid(el, messageFor(el)));
    toastError(tr('required_fields_missing', `Please fill in the highlighted required fields (${empty.length}).`, { count: empty.length }));
    focusFirst(empty[0]);
}, true);

// Clear the highlight as soon as the user fixes the field.
['input', 'change'].forEach((type) => document.addEventListener(type, (e) => {
    const el = e.target;
    if (el instanceof HTMLElement && el.classList.contains('is-invalid') && (!el.checkValidity || el.checkValidity())) clearInvalid(el);
}, true));

function labelFor(el) {
    if (el.id) {
        const l = document.querySelector(`label[for="${CSS.escape(el.id)}"]`);
        if (l) return l;
    }
    const wrap = el.closest('label');
    if (wrap) return wrap;
    const prev = el.previousElementSibling;
    if (prev?.tagName === 'LABEL') return prev;
    const parentPrev = el.parentElement?.previousElementSibling;
    return parentPrev?.tagName === 'LABEL' ? parentPrev : null;
}

function markRequiredLabels(root = document) {
    root.querySelectorAll('[required]').forEach((el) => {
        if (!el.matches(FIELDS) || el.type === 'checkbox' || el.type === 'radio') return;
        const label = labelFor(el);
        if (!label || label.dataset.requiredMarked || /\*/.test(label.textContent)) return;
        label.dataset.requiredMarked = '1';
        const star = document.createElement('span');
        star.className = 'text-danger-600 ms-0.5';
        star.setAttribute('aria-hidden', 'true');
        star.textContent = '*';
        label.appendChild(star);
    });
}

function highlightServerErrors() {
    const errors = window.__formErrors;
    if (!errors || typeof errors !== 'object') return;
    let first = null;
    Object.entries(errors).forEach(([key, messages]) => {
        const bracket = key.replace(/\.(\w+)/g, '[$1]');
        const el = document.querySelector(`[name="${CSS.escape(key)}"], [name="${CSS.escape(bracket)}"], [name="${CSS.escape(bracket)}[]"]`);
        if (!el) return;
        markInvalid(el, Array.isArray(messages) ? messages[0] : messages);
        if (!first && isVisible(el)) first = el;
    });
    if (first) focusFirst(first);
}

const boot = () => { markRequiredLabels(); highlightServerErrors(); };
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
else boot();
// Modals/Alpine sections rendered later.
new MutationObserver(() => markRequiredLabels()).observe(document.documentElement, { childList: true, subtree: true });
