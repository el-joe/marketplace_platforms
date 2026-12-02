{{--
    Seller dashboard campaign popup (client note M2-17). Fetches the campaigns targeting the seller and shows them one
    at a time (image, countdown, "Add products"). Shown on every dashboard open; "Close" hides it for this browser
    session only.
    @param  string  $popupsUrl
--}}
<div x-data="campaignPopup(@js($popupsUrl))" x-init="load()" x-cloak>
    <template x-if="current">
        <div class="fixed inset-0 z-[70] flex items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true" data-testid="campaign-popup">
            <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-xl">
                <template x-if="current.image_url">
                    <img :src="current.image_url" alt="" class="w-full max-h-72 object-cover">
                </template>
                <div class="p-5 text-center">
                    <h3 class="text-lg font-bold text-gray-900" x-text="current.name"></h3>
                    <template x-if="current.countdown_to">
                        <div class="mt-3">
                            <p class="text-xs text-gray-500" x-text="current.countdown_label"></p>
                            <p class="mt-1 font-mono text-2xl font-bold text-primary-600 tabular-nums" dir="ltr" x-text="countdown" data-testid="campaign-popup-countdown"></p>
                        </div>
                    </template>
                    <div class="mt-5 flex gap-2 justify-center">
                        <a :href="current.link_url" class="rounded-lg bg-primary-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-primary-700" data-testid="campaign-popup-cta">{{ __('promotions.popup.add_products') }}</a>
                        <button type="button" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm text-gray-700" @click="dismiss()">{{ __('promotions.popup.close') }}</button>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
<script>
    window.campaignPopup = window.campaignPopup || function (url) {
        const units = @js(['d' => __('promotions.popup.days'), 'h' => __('promotions.popup.hours'), 'm' => __('promotions.popup.minutes'), 's' => __('promotions.popup.seconds')]);
        const dismissedKey = 'campaign_popups_dismissed';
        const dismissed = () => { try { return JSON.parse(sessionStorage.getItem(dismissedKey) || '[]'); } catch (e) { return []; } };
        return {
            queue: [], current: null, countdown: '', timer: null,
            async load() {
                try {
                    const res = await fetch(url, { headers: { Accept: 'application/json' } });
                    const data = await res.json();
                    const hidden = dismissed();
                    this.queue = (data.popups || []).filter(p => !hidden.includes(p.id));
                    this.next();
                } catch (e) {}
            },
            next() {
                this.current = this.queue.shift() || null;
                clearInterval(this.timer);
                if (this.current && this.current.countdown_to) {
                    this.tick();
                    this.timer = setInterval(() => this.tick(), 1000);
                }
            },
            tick() {
                const ms = Math.max(0, new Date(this.current.countdown_to) - new Date());
                const s = Math.floor(ms / 1000);
                const d = Math.floor(s / 86400), h = Math.floor((s % 86400) / 3600), m = Math.floor((s % 3600) / 60), sec = s % 60;
                this.countdown = `${d}${units.d} ${String(h).padStart(2, '0')}${units.h} ${String(m).padStart(2, '0')}${units.m} ${String(sec).padStart(2, '0')}${units.s}`;
            },
            dismiss() {
                try { sessionStorage.setItem(dismissedKey, JSON.stringify([...dismissed(), this.current.id])); } catch (e) {}
                this.next();
            },
        };
    };
</script>
