{{-- Nawy AI form helpers (M2-09 / M2-35): shared JS for <x-ai.assist>, <x-ai.category-suggest>, <x-ai.price-suggest>, <x-ai.insights>. --}}
@once
@push('scripts')
<script>
window.NawyAi = window.NawyAi || (function () {
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

    async function call(url, payload, method = 'POST') {
        const isForm = payload instanceof FormData;
        const res = await fetch(url, {
            method,
            headers: Object.assign({ 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' }, isForm || method === 'GET' ? {} : { 'Content-Type': 'application/json' }),
            body: method === 'GET' ? undefined : (isForm ? payload : JSON.stringify(payload || {})),
            credentials: 'same-origin',
        });
        let json = {};
        try { json = await res.json(); } catch (e) { /* non-JSON error page */ }
        if (!res.ok || json.success === false) {
            const first = json.errors ? Object.values(json.errors)[0] : null;
            throw new Error(json.message && json.message !== 'The given data was invalid.' ? json.message : (Array.isArray(first) ? first[0] : (json.message || 'Error')));
        }
        return json;
    }

    function field(form, name) {
        return form.querySelector('[name="' + name + '"]');
    }

    function isRich(el) {
        return !!(el && window.jQuery && window.jQuery(el).next('.note-editor').length);
    }

    function getValue(el) {
        if (!el) return '';
        if (isRich(el)) {
            const html = window.jQuery(el).summernote('code') || '';
            const tmp = document.createElement('div');
            tmp.innerHTML = html.replace(/<\/(p|li|div|h\d)>/gi, '\n').replace(/<br\s*\/?>/gi, '\n');
            return (tmp.textContent || '').replace(/\n{3,}/g, '\n\n').trim();
        }
        return (el.value || '').trim();
    }

    function toHtml(text) {
        const esc = (s) => s.replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
        const blocks = [];
        let list = [];
        text.split(/\n/).forEach((line) => {
            const t = line.trim();
            if (/^[-•]\s+/.test(t)) { list.push('<li>' + esc(t.replace(/^[-•]\s+/, '')) + '</li>'); return; }
            if (list.length) { blocks.push('<ul>' + list.join('') + '</ul>'); list = []; }
            if (t) blocks.push('<p>' + esc(t) + '</p>');
        });
        if (list.length) blocks.push('<ul>' + list.join('') + '</ul>');
        return blocks.join('');
    }

    function setValue(el, value, note) {
        if (!el) return;
        if (isRich(el)) {
            window.jQuery(el).summernote('code', toHtml(value));
        } else {
            const max = parseInt(el.getAttribute('maxlength') || '0', 10);
            el.value = max > 0 ? value.slice(0, max) : value;
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
        }
        markReview(el, note);
    }

    function markReview(el, note) {
        const target = isRich(el) ? window.jQuery(el).next('.note-editor')[0] : el;
        if (!target) return;
        target.classList.add('ring-2', 'ring-amber-400');
        const holder = target.parentElement;
        if (holder && !holder.querySelector('.ai-review-note')) {
            const p = document.createElement('p');
            p.className = 'ai-review-note mt-1 text-xs text-amber-700';
            p.textContent = '✨ ' + note;
            target.insertAdjacentElement('afterend', p);
        }
        const clear = () => { target.classList.remove('ring-2', 'ring-amber-400'); holder?.querySelector('.ai-review-note')?.remove(); };
        el.addEventListener('input', clear, { once: true });
    }

    function toast(message, type) {
        if (window.Toastify) {
            window.Toastify({ text: message, duration: 3500, gravity: 'top', position: document.dir === 'rtl' ? 'left' : 'right', style: { background: type === 'error' ? '#dc2626' : '#16a34a' } }).showToast();
        } else {
            alert(message);
        }
    }

    function setSelect(select, id, label) {
        if (!select) return;
        if (!Array.from(select.options).some((o) => o.value === id)) {
            select.appendChild(new Option(label, id, true, true));
        }
        select.value = id;
        if (window.jQuery) window.jQuery(select).val(id).trigger('change'); else select.dispatchEvent(new Event('change', { bubbles: true }));
    }

    return { call, field, getValue, setValue, toast, setSelect, markReview };
})();
</script>
@endpush
@endonce
