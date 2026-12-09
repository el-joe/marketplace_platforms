/**
 * Client item 14: globals the admin product form scripts (resources/js/admin/products.js and the
 * inline form scripts) expect, for seller panels whose layout bundle does not set them
 * (the marketer panel has no global jQuery, AJAX CSRF setup or Toast helper).
 */
import $ from 'jquery';
import Toastify from 'toastify-js';
import 'toastify-js/src/toastify.css';

window.$ = window.jQuery = window.jQuery || $;

window.jQuery.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'application/json',
    },
});

if (!window.Toast) {
    const toast = (background) => (text) => Toastify({ text, duration: 4000, gravity: 'top', position: 'right', style: { background } }).showToast();
    window.Toast = {
        success: toast('#16a34a'),
        error: toast('#dc2626'),
        warning: toast('#d97706'),
        info: toast('#0284c7'),
    };
}
