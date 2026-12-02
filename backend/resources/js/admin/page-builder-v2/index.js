/**
 * Admin Page Builder v2 (docs/page-builder-v2/SPEC.md §8) — entry point.
 * Three panes (structure / canvas / properties) that become tabs below 1024px.
 */
import { state, on } from './store';
import { initStructure } from './structure';
import { initCanvas } from './canvas';
import { initProperties } from './properties';
import { initLibrary } from './library';
import { initPreview } from './preview';
import { initPage } from './page';

function initPaneTabs(app) {
    const tabs = [...app.querySelectorAll('[data-pb2-pane-tab]')];
    const setPane = (pane) => {
        app.dataset.pane = pane;
        tabs.forEach((tab) => {
            const active = tab.dataset.pb2PaneTab === pane;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
        });
    };
    tabs.forEach((tab) => tab.addEventListener('click', () => setPane(tab.dataset.pb2PaneTab)));
    setPane(app.dataset.pane || 'structure');

    // Same breakpoint as the CSS container query: the builder's own width, not the viewport.
    const narrow = { matches: false };
    const measure = () => {
        narrow.matches = app.clientWidth < 900;
        app.toggleAttribute('data-narrow', narrow.matches);
    };
    new ResizeObserver(measure).observe(app);
    measure();

    on('selection', ({ source } = {}) => {
        if (!narrow.matches || !state.selection.sectionId) return;
        if (['structure', 'canvas', 'action'].includes(source)) setPane('props');
    });
    on('dirty', () => {
        const tab = app.querySelector('[data-pb2-pane-tab="props"]');
        tab?.classList.toggle('has-dot', state.dirty);
    });
}

function boot() {
    const app = document.getElementById('pb2-app');
    if (!app || !window.PB2) return;

    initLibrary(document.getElementById('pb2-overlays'));
    initPreview(document.getElementById('pb2-overlays'));
    initStructure(document.getElementById('pb2-structure'));
    initCanvas(document.getElementById('pb2-canvas'));
    initProperties(document.getElementById('pb2-props'));
    initPaneTabs(app);
    initPage();
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
else boot();
