<?php

use App\Support\Bilingual;
use Illuminate\Support\Facades\Lang;

if (! function_exists('localized')) {
    /**
     * {field}_{current locale} of a model, row object or array, falling back
     * to the other language when empty. Works for Eloquent models and plain
     * query-builder rows alike, e.g. localized($product) / localized($row, 'title').
     */
    function localized(mixed $source, string $field = 'name'): string
    {
        return $source === null ? '' : Bilingual::localized($source, $field);
    }
}

if (! function_exists('activity_label')) {
    /** Activity-log description in the panel language (lang/{en,ar}/activity_events.php); free-text descriptions pass through. */
    function activity_label(?string $description): string
    {
        $description = (string) $description;
        $key = 'activity_events.'.$description;

        if (preg_match('/^[a-z_]+$/', $description) && Lang::has($key)) {
            return __($key);
        }

        return preg_match('/^[a-z_]+$/', $description) ? ucwords(str_replace('_', ' ', $description)) : $description;
    }
}
