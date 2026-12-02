<?php

namespace App\Support;

/**
 * Translation for generic API messages that were historically hard-coded in
 * English. The client's language is used only when it explicitly opted in
 * with `X-Locale: ar|en` (the same header SetApiLocale honours); every other
 * request keeps the English line byte-for-byte, even though the application
 * default locale is Arabic.
 *
 * The header is read directly rather than relying on SetApiLocale having run,
 * because auth middleware is prioritised ahead of it (401s are rendered first).
 */
class ApiLocale
{
    /** The locale the client explicitly asked for via `X-Locale`, or null. */
    public static function requestedLocale(): ?string
    {
        if (! app()->bound('request')) {
            return null;
        }

        $locale = strtolower(trim((string) request()->header('X-Locale', '')));

        return in_array($locale, config('app.available_locales', ['ar', 'en']), true) ? $locale : null;
    }

    /** Whether the current request explicitly chose a language via `X-Locale`. */
    public static function requested(): bool
    {
        return static::requestedLocale() !== null;
    }

    /**
     * @param  array<string, mixed>  $replace
     */
    public static function trans(string $key, array $replace = []): string
    {
        return (string) __($key, $replace, static::requestedLocale() ?? 'en');
    }

    /**
     * Pick the English or Arabic variant of a value: the `X-Locale` language when the client
     * sent one, otherwise $default (so header-less responses keep their historical language).
     * Falls back to the other variant when the preferred one is empty.
     */
    public static function pick(?string $english, ?string $arabic, string $default = 'en'): ?string
    {
        $locale = static::requestedLocale() ?? $default;

        return $locale === 'ar' ? ($arabic ?: $english) : ($english ?: $arabic);
    }

    /**
     * For notifications.data payloads that store both languages (title_ar / title_en,
     * message_ar / message_en): when the client sent `X-Locale`, point `title` / `message`
     * at that language. The original values stay available under the *_en keys.
     * Payloads without variants, and header-less requests, are returned unchanged.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function notificationData(array $data): array
    {
        if (! static::requested()) {
            return $data;
        }

        $locale = static::requestedLocale() === 'ar' ? 'ar' : 'en';

        foreach (['title', 'message'] as $field) {
            $localized = $data[$field.'_'.$locale] ?? null;

            if (! is_string($localized) || trim($localized) === '') {
                continue;
            }

            if ($locale === 'ar' && ! array_key_exists($field.'_en', $data) && isset($data[$field])) {
                $data[$field.'_en'] = $data[$field];
            }

            $data[$field] = $localized;
        }

        return $data;
    }
}
