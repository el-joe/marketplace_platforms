/**
 * Delivery Agent Panel — app entry point
 * mobile-first, delivery.noon.loc
 */

import Alpine from 'alpinejs';
window.Alpine = Alpine;
Alpine.start();

import '../shared/echo-setup.js';

// CSRF token for AJAX
window.csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

// ── Location tracking ─────────────────────────────────────────────────────────

window.DeliveryLocation = {
    watchId: null,

    start(updateUrl) {
        if (!navigator.geolocation) return;

        this.watchId = navigator.geolocation.watchPosition(
            (pos) => this._send(updateUrl, pos.coords.latitude, pos.coords.longitude),
            null,
            { enableHighAccuracy: true, maximumAge: 15000 }
        );
    },

    stop() {
        if (this.watchId !== null) {
            navigator.geolocation.clearWatch(this.watchId);
            this.watchId = null;
        }
    },

    _send(url, lat, lng) {
        fetch(url, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': window.csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify({ latitude: lat, longitude: lng }),
        }).catch(() => {});
    },
};

// ── Availability toggle ───────────────────────────────────────────────────────

window.toggleAvailability = function(url, current) {
    const newState = !current;
    fetch(url, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': window.csrfToken,
            'Accept': 'application/json',
        },
        body: JSON.stringify({ is_available: newState }),
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            // Let Alpine.js handle the reactive update
            window.dispatchEvent(new CustomEvent('availability-changed', {
                detail: { is_available: data.is_available }
            }));
        }
    });
};

// ── OTP inputs ────────────────────────────────────────────────────────────────
// R9: the OTP boxes are wired once, by the inline script in delivery/assignments/show.blade.php
// (it also feeds Alpine's `otp`). The duplicate binding that lived here was removed; nothing
// listened to the 'otp-ready' event it dispatched.
