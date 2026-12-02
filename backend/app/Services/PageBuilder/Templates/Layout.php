<?php

namespace App\Services\PageBuilder\Templates;

/**
 * Builders for the machine-readable wireframe grid returned by SectionTemplate::layout() (SPEC §3).
 */
final class Layout
{
    public const ROLES = ['slider', 'image', 'products', 'categories', 'brands', 'text', 'countdown', 'video', 'form', 'chips', 'avatars'];

    /**
     * @param  list<array<string, mixed>>  $cells
     * @return array{cols: int, rows: int, cells: list<array<string, mixed>>}
     */
    public static function grid(int $cols, int $rows, array $cells, bool $scroll = false): array
    {
        $grid = ['cols' => $cols, 'rows' => $rows, 'cells' => $cells];

        // Horizontal snap-scroll rail: cells may extend past `cols`.
        if ($scroll) {
            $grid['scroll'] = true;
        }

        return $grid;
    }

    /**
     * @param  array{cols: int, rows: int}|null  $inner  inner grid of a products/categories cell (cards per row x rows)
     * @return array{slot: string, x: int, y: int, w: int, h: int, role: string, item?: int, inner?: array{cols: int, rows: int}}
     */
    public static function cell(string $slot, int $x, int $y, int $w, int $h, string $role, ?int $item = null, ?array $inner = null): array
    {
        $cell = ['slot' => $slot, 'x' => $x, 'y' => $y, 'w' => $w, 'h' => $h, 'role' => $role];

        if ($item !== null) {
            $cell['item'] = $item;
        }

        if ($inner !== null) {
            $cell['inner'] = $inner;
        }

        return $cell;
    }

    /**
     * `$count` items of one slot in a single horizontally scrolling row, each `$width` columns wide.
     *
     * @return array{cols: int, rows: int, cells: list<array<string, mixed>>, scroll: bool}
     */
    public static function rail(string $slot, int $count, int $width, string $role = 'image', int $rows = 1, int $y = 0): array
    {
        $cells = [];
        for ($i = 0; $i < $count; $i++) {
            $cells[] = self::cell($slot, $i * $width, $y, $width, $rows, $role, $i);
        }

        return self::grid(12, $y + $rows, $cells, true);
    }

    /**
     * One slot filling the whole grid.
     *
     * @param  array{cols: int, rows: int}|null  $inner
     * @return array{cols: int, rows: int, cells: list<array<string, mixed>>}
     */
    public static function single(string $slot, string $role, int $rows = 1, ?array $inner = null): array
    {
        return self::grid(12, $rows, [self::cell($slot, 0, 0, 12, $rows, $role, null, $inner)]);
    }

    /**
     * `$count` items of one slot laid out left to right, wrapping every `$perRow`.
     *
     * @return array{cols: int, rows: int, cells: list<array<string, mixed>>}
     */
    public static function itemGrid(string $slot, int $count, int $perRow, string $role = 'image', int $rowHeight = 1): array
    {
        return self::grid(12, (int) ceil($count / $perRow) * $rowHeight, self::itemCells($slot, $count, $perRow, $role, 0, 0, 12, $rowHeight));
    }

    /**
     * Cells for `$count` items of one slot inside the box starting at ($x, $y), `$width` columns wide.
     *
     * @return list<array<string, mixed>>
     */
    public static function itemCells(string $slot, int $count, int $perRow, string $role, int $x, int $y, int $width, int $rowHeight = 1): array
    {
        $cellWidth = intdiv($width, $perRow);
        $cells = [];

        for ($i = 0; $i < $count; $i++) {
            $cells[] = self::cell($slot, $x + ($i % $perRow) * $cellWidth, $y + intdiv($i, $perRow) * $rowHeight, $cellWidth, $rowHeight, $role, $i);
        }

        return $cells;
    }

    /**
     * The same layout on desktop, tablet and mobile.
     *
     * @param  array{cols: int, rows: int, cells: list<array<string, mixed>>}  $grid
     * @return array<string, array{cols: int, rows: int, cells: list<array<string, mixed>>}>
     */
    public static function same(array $grid): array
    {
        return ['desktop' => $grid, 'tablet' => $grid, 'mobile' => $grid];
    }
}
