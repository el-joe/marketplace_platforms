/**
 * Page Builder v2 — draws a template `layout[device]` grid ({cols, rows, cells, scroll?}) as CSS grid.
 * Used for the mini thumbnails (structure cards, library) and, with a cell renderer, for the canvas.
 */
import { h } from './util';

export function layoutFor(layout, device) {
    return layout?.[device] || layout?.desktop || { cols: 12, rows: 1, cells: [] };
}

function totalCols(grid) {
    if (!grid.scroll) return grid.cols;
    return Math.max(grid.cols, ...grid.cells.map((cell) => cell.x + cell.w));
}

function placeCell(el, cell) {
    el.style.gridColumn = `${cell.x + 1} / span ${cell.w}`;
    el.style.gridRow = `${cell.y + 1} / span ${cell.h}`;
}

/** Inner mini-grid of a schematic cell (cards per row × rows). */
function innerMini(cell) {
    if (!cell.inner) return null;
    const count = cell.inner.cols * cell.inner.rows;
    const inner = h('span', { class: 'pb2-wf-inner', style: { gridTemplateColumns: `repeat(${cell.inner.cols}, 1fr)` } });
    for (let i = 0; i < Math.min(count, 12); i++) inner.append(h('span', {}));
    return inner;
}

/**
 * Schematic thumbnail. `size`: 'xs' (structure card), 'md' (library card), 'lg' (library detail).
 */
export function miniWireframe(grid, size = 'xs') {
    const cols = totalCols(grid);
    const track = h('span', {
        class: 'pb2-wf-grid',
        style: {
            gridTemplateColumns: `repeat(${cols}, minmax(0, 1fr))`,
            gridTemplateRows: `repeat(${grid.rows}, minmax(0, 1fr))`,
            width: `${(cols / grid.cols) * 100}%`,
        },
    });

    grid.cells.forEach((cell, index) => {
        const el = h('span', { class: `pb2-wf-cell pb2-role-${cell.role}`, style: { zIndex: String(index + 1) } }, size === 'xs' ? null : innerMini(cell));
        placeCell(el, cell);
        track.append(el);
    });

    return h('span', { class: `pb2-wf pb2-wf--${size}${grid.scroll ? ' pb2-wf--scroll' : ''}`, 'aria-hidden': 'true' }, track);
}

/**
 * Canvas grid: real cells produced by `renderCell(cell, index)`.
 */
export function canvasGrid(grid, rowHeight, renderCell) {
    const cols = totalCols(grid);
    const track = h('div', {
        class: 'pb2-cv-grid',
        style: {
            gridTemplateColumns: `repeat(${cols}, minmax(0, 1fr))`,
            gridTemplateRows: `repeat(${grid.rows}, ${rowHeight}px)`,
            width: grid.scroll ? `${(cols / grid.cols) * 100}%` : '100%',
        },
    });

    grid.cells.forEach((cell, index) => {
        const el = renderCell(cell, index);
        if (!el) return;
        placeCell(el, cell);
        el.style.zIndex = String(index + 1);
        track.append(el);
    });

    return h('div', { class: `pb2-cv-gridwrap${grid.scroll ? ' pb2-cv-gridwrap--scroll' : ''}` }, track);
}
