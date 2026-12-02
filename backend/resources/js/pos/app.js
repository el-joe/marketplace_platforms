/**
 * M1-02 In-store cashier panel (pos. subdomain) — tablet-first sale screen.
 * Prices of catalogue lines, points and identification are always decided by the server; this file only keeps
 * the cart, shows previews and talks to the POS JSON endpoints. Works with a keyboard-wedge barcode scanner
 * (scan field + Enter) and, where the browser supports BarcodeDetector, the camera for the customer QR.
 */
import Alpine from 'alpinejs';

window.Alpine = Alpine;

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

async function api(url, { method = 'GET', body, headers = {} } = {}) {
    const response = await fetch(url, {
        method,
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest', ...headers },
        body: body ? JSON.stringify(body) : undefined,
        credentials: 'same-origin',
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        const firstError = data.errors ? Object.values(data.errors)[0]?.[0] : null;
        const error = new Error(firstError || data.message || 'Error');
        error.status = response.status;
        error.errors = data.errors || {};
        throw error;
    }
    return data;
}

window.posApi = api;

const uuid = () => (crypto.randomUUID ? crypto.randomUUID() : `${Date.now()}-${Math.random().toString(16).slice(2)}`);

Alpine.data('posSale', (config) => ({
    currency: config.currency,
    vatRate: config.vatRate || 0,
    program: config.program,
    canManual: config.canManual,
    routes: config.routes,
    customer: config.customer,
    lines: [],
    scanInput: '',
    results: [],
    scanError: '',
    phone: '',
    notFound: false,
    enrolName: '',
    method: 'cash',
    cashInput: null,
    cardReference: '',
    externalReceipt: '',
    pointsToUse: 0,
    error: '',
    busy: false,
    modal: null,
    lastSale: null,
    otpCode: '',
    otpError: '',
    otpMessage: '',
    pin: '',
    pinError: '',
    pendingAfterPin: null,
    manual: { description: '', price: null },
    qrToken: '',
    qrError: '',
    cameraOn: false,
    stream: null,
    idempotencyKey: uuid(),

    init() {
        this.$nextTick(() => this.$refs.scan?.focus());
    },

    t(path, vars) { return window.t(path, vars); },
    money(value) {
        const n = Number(value || 0);
        return `${n.toLocaleString(document.documentElement.lang === 'ar' ? 'ar-EG' : 'en-US', { minimumFractionDigits: n % 1 ? 2 : 0, maximumFractionDigits: 2 })} ${this.currency}`;
    },
    points(value) { return Number(value || 0).toLocaleString('en-US', { maximumFractionDigits: 2 }); },

    get subtotal() { return this.round(this.lines.reduce((sum, l) => sum + l.unit_price * l.qty, 0)); },
    get maxRedeemablePoints() {
        if (!this.program || !this.customer) return 0;
        const capValue = Math.floor(this.subtotal * this.program.maxPct) / 100;
        return Math.min(this.customer.balance || 0, Math.ceil(capValue / (this.program.pointValue || 1)));
    },
    get pointsDiscount() {
        if (!this.program || !this.customer?.verified || !(this.pointsToUse >= this.program.minRedeem)) return 0;
        const pts = Math.min(this.pointsToUse, this.customer.balance || 0);
        const value = Math.floor(pts * this.program.pointValue * 100 + 1e-9) / 100;
        return this.round(Math.min(value, Math.floor(this.subtotal * this.program.maxPct) / 100));
    },
    get due() { return this.round(this.subtotal - this.pointsDiscount); },
    get vat() { return this.vatRate > 0 ? this.round(this.subtotal * this.vatRate / (100 + this.vatRate)) : 0; },
    get change() { return this.method === 'cash' && this.cashInput ? Math.max(0, this.round(this.cashInput - this.due)) : 0; },
    get earnPreview() {
        if (!this.program?.enabled || !this.customer) return 0;
        const net = this.due * (this.vatRate > 0 ? 100 / (100 + this.vatRate) : 1);
        const raw = net * this.program.rate * (this.customer.tier_multiplier || 1);
        return this.program.rounding === 'round' ? Math.round(raw) : Math.floor(raw + 1e-9);
    },
    round(n) { return Math.round((n + Number.EPSILON) * 100) / 100; },

    // ── items ──────────────────────────────────────────────
    async scanOrSearch() {
        const code = this.scanInput.trim();
        if (!code) return;
        this.scanError = '';
        try {
            const data = await api(`${this.routes.scan}?code=${encodeURIComponent(code)}`);
            this.addItem(data.item);
        } catch (e) {
            if (e.status === 404) {
                await this.liveSearch(true);
                if (!this.results.length) this.scanError = e.message;
            } else {
                this.scanError = e.message;
            }
        }
    },
    async liveSearch(force = false) {
        const q = this.scanInput.trim();
        if (q.length < 2 || (!force && /^\d{6,}$/.test(q))) { this.results = []; return; }
        try { this.results = (await api(`${this.routes.search}?q=${encodeURIComponent(q)}`)).items || []; } catch { this.results = []; }
    },
    addItem(item) {
        const existing = this.lines.find((l) => l.listing_id && l.listing_id === item.listing_id);
        if (existing) existing.qty += 1;
        else this.lines.push({ key: uuid(), listing_id: item.listing_id, description: item.description, sku: item.sku, unit_price: Number(item.unit_price), qty: 1, is_manual: false });
        this.scanInput = '';
        this.results = [];
        this.$refs.scan?.focus();
    },
    changeQty(index, delta) {
        const line = this.lines[index];
        line.qty = Math.max(1, Math.min(999, line.qty + delta));
    },
    openManual() { this.manual = { description: '', price: null }; this.modal = 'manual'; },
    addManual() {
        if (!this.manual.description || !(this.manual.price > 0)) return;
        this.lines.push({ key: uuid(), listing_id: null, description: this.manual.description, sku: null, unit_price: Number(this.manual.price), qty: 1, is_manual: true });
        this.closeModal();
    },

    // ── customer ──────────────────────────────────────────
    async lookup() {
        if (!this.phone.trim()) return;
        this.error = '';
        try {
            const data = await api(this.routes.lookup, { method: 'POST', body: { phone: this.phone } });
            this.notFound = !data.found;
            if (data.found) this.customer = data.customer;
        } catch (e) { this.error = e.message; }
    },
    async enrol() {
        try {
            const data = await api(this.routes.enrol, { method: 'POST', body: { phone: this.phone, name: this.enrolName } });
            this.customer = data.customer;
            this.notFound = false;
        } catch (e) { this.error = e.message; }
    },
    async clearCustomer() {
        await api(this.routes.clearCustomer, { method: 'POST' }).catch(() => {});
        this.customer = null; this.pointsToUse = 0; this.phone = ''; this.notFound = false;
    },
    async sendOtp() {
        this.otpError = ''; this.otpCode = '';
        try {
            const data = await api(this.routes.otpSend, { method: 'POST' });
            this.otpMessage = data.message;
            this.modal = 'otp';
            this.$nextTick(() => this.$refs.otp?.focus());
        } catch (e) { this.error = e.message; }
    },
    async verifyOtp() {
        this.otpError = '';
        try {
            const data = await api(this.routes.otpVerify, { method: 'POST', body: { code: this.otpCode } });
            this.customer = data.customer;
            this.closeModal();
            if (this.pendingAfterPin === 'complete') { this.pendingAfterPin = null; this.complete(); }
        } catch (e) { this.otpError = e.message; }
    },
    async openQr() {
        this.qrToken = ''; this.qrError = ''; this.modal = 'qr';
        this.$nextTick(() => this.$refs.qrInput?.focus());
        if (!('BarcodeDetector' in window) || !navigator.mediaDevices?.getUserMedia) return;
        try {
            this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
            this.cameraOn = true;
            const video = this.$refs.video;
            video.srcObject = this.stream;
            await video.play();
            const detector = new window.BarcodeDetector({ formats: ['qr_code'] });
            const tick = async () => {
                if (!this.cameraOn) return;
                try {
                    const codes = await detector.detect(video);
                    if (codes.length) { this.scanCustomer(codes[0].rawValue); return; }
                } catch { /* keep trying */ }
                requestAnimationFrame(tick);
            };
            tick();
        } catch { this.cameraOn = false; }
    },
    stopCamera() {
        this.cameraOn = false;
        this.stream?.getTracks().forEach((track) => track.stop());
        this.stream = null;
    },
    async scanCustomer(token) {
        if (!token) return;
        this.qrError = '';
        try {
            const data = await api(this.routes.scanCustomer, { method: 'POST', body: { token: token.trim() } });
            this.customer = data.customer;
            this.notFound = false;
            this.closeModal();
        } catch (e) { this.qrError = e.message; }
    },

    // ── complete ──────────────────────────────────────────
    paymentsPayload() {
        const due = this.due;
        if (due <= 0) return [];
        if (this.method === 'card') return [{ method: 'card', amount: due, reference: this.cardReference || null }];
        if (this.method === 'split') {
            const cash = Math.min(due, Number(this.cashInput || 0));
            const parts = [];
            if (cash > 0) parts.push({ method: 'cash', amount: this.round(cash) });
            if (due - cash > 0) parts.push({ method: 'card', amount: this.round(due - cash), reference: this.cardReference || null });
            return parts;
        }
        return [{ method: 'cash', amount: due, tendered: this.cashInput ? Number(this.cashInput) : null }];
    },
    async complete(pin = null) {
        if (this.busy || !this.lines.length) return;
        this.busy = true; this.error = '';
        try {
            const data = await api(this.routes.complete, {
                method: 'POST',
                headers: { 'Idempotency-Key': this.idempotencyKey },
                body: {
                    lines: this.lines.map((l) => (l.listing_id
                        ? { listing_id: l.listing_id, qty: l.qty }
                        : { description: l.description, unit_price: l.unit_price, qty: l.qty })),
                    payments: this.paymentsPayload(),
                    points_to_use: this.pointsDiscount > 0 ? Math.min(this.pointsToUse, this.customer?.balance || 0) : 0,
                    supervisor_pin: pin,
                    external_receipt_no: this.externalReceipt || null,
                },
            });
            this.lastSale = data.sale;
            this.modal = 'success';
        } catch (e) {
            if (e.status === 423) { this.pinError = pin ? e.message : ''; this.pendingAfterPin = 'complete'; this.modal = 'pin'; this.$nextTick(() => this.$refs.pin?.focus()); }
            else if (e.status === 428 && e.errors.otp) { this.pendingAfterPin = 'complete'; this.error = e.message; await this.sendOtp(); }
            else { this.error = e.message; }
        } finally { this.busy = false; }
    },
    submitPin() {
        const pin = this.pin; this.pin = '';
        this.modal = null;
        if (this.pendingAfterPin === 'complete') this.complete(pin);
    },
    newSale() {
        this.lines = []; this.customer = null; this.pointsToUse = 0; this.cashInput = null; this.cardReference = '';
        this.externalReceipt = ''; this.phone = ''; this.notFound = false; this.method = 'cash'; this.error = '';
        this.lastSale = null; this.idempotencyKey = uuid(); this.closeModal();
    },
    closeModal() {
        if (this.modal === 'qr') this.stopCamera();
        this.modal = null;
        this.$nextTick(() => this.$refs.scan?.focus());
    },
}));

/**
 * Redesign 2026-12: styled replacement for window.prompt() (void reason, supervisor PIN).
 * Same contract as prompt(): resolves to the typed string (possibly empty) on confirm, or null on cancel/Esc.
 * The markup lives in <template id="pos-ask-dialog"> in layouts/pos.blade.php; without it we fall back to prompt().
 */
function posAsk(kind) {
    const tpl = document.getElementById('pos-ask-dialog');
    const fallbackText = kind === 'pin' ? window.t('pos.pin_prompt') : window.t('pos.void_reason');
    if (!tpl) return Promise.resolve(window.prompt(fallbackText));

    return new Promise((resolve) => {
        const root = tpl.content.firstElementChild.cloneNode(true);
        const input = root.querySelector('[data-ask-input]');
        const title = root.querySelector('[data-ask-title]');
        const hint = root.querySelector('[data-ask-hint]');
        const confirmBtn = root.querySelector('[data-ask-confirm]');
        const previousFocus = document.activeElement;

        if (kind === 'pin') {
            title.textContent = tpl.dataset.pinTitle || fallbackText;
            hint.textContent = tpl.dataset.pinHint || '';
            confirmBtn.textContent = tpl.dataset.pinConfirm || confirmBtn.textContent;
            input.type = 'password';
            input.inputMode = 'numeric';
            input.autocomplete = 'off';
            input.maxLength = 12;
            input.dir = 'ltr';
            input.classList.add('text-center', 'text-xl', 'tracking-[0.3em]');
        } else {
            title.textContent = fallbackText;
            hint.remove();
            confirmBtn.textContent = tpl.dataset.reasonConfirm || confirmBtn.textContent;
            input.type = 'text';
            input.maxLength = 255;
        }

        let done = false;
        const finish = (value) => {
            if (done) return;
            done = true;
            document.removeEventListener('keydown', onKey, true);
            root.remove();
            previousFocus?.focus?.();
            resolve(value);
        };
        const onKey = (e) => {
            if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); finish(null); }
        };

        root.querySelector('[data-ask-form]').addEventListener('submit', (e) => { e.preventDefault(); finish(input.value); });
        root.querySelector('[data-ask-cancel]').addEventListener('click', () => finish(null));
        root.addEventListener('mousedown', (e) => { if (e.target === root) finish(null); });
        document.addEventListener('keydown', onKey, true);

        document.body.appendChild(root);
        input.focus();
    });
}

/** Today's sales: void / send receipt actions, supervisor PIN prompt when needed. */
Alpine.data('posSaleActions', (urls) => ({
    busy: false,
    message: '',
    async voidSale() {
        const reason = await posAsk('reason');
        if (!reason) return;
        await this.send(urls.void, { reason });
    },
    async sendReceipt() { await this.send(urls.sendReceipt, {}); },
    async send(url, body, pin = null) {
        this.busy = true; this.message = '';
        try {
            const data = await api(url, { method: 'POST', body: { ...body, supervisor_pin: pin } });
            this.message = data.message;
            if (data.voided) setTimeout(() => window.location.reload(), 800);
        } catch (e) {
            if (e.status === 423) {
                const entered = await posAsk('pin');
                if (entered) { this.busy = false; return this.send(url, body, entered); }
            }
            this.message = e.message;
        } finally { this.busy = false; }
    },
}));

/** Refund screen: choose quantities per line, method and reason. */
Alpine.data('posRefund', (config) => ({
    quantities: config.quantities,
    method: 'cash',
    reason: '',
    busy: false,
    message: '',
    error: '',
    async submit(pin = null) {
        this.busy = true; this.error = '';
        try {
            const data = await api(config.url, { method: 'POST', body: { items: this.quantities, method: this.method, reason: this.reason, supervisor_pin: pin } });
            this.message = data.message;
            setTimeout(() => { window.location.href = data.receipt_url; }, 900);
        } catch (e) {
            if (e.status === 423) {
                const entered = await posAsk('pin');
                if (entered) { this.busy = false; return this.submit(entered); }
            }
            this.error = e.message;
        } finally { this.busy = false; }
    },
}));

Alpine.start();
