<?php

namespace App\Support;

use App\Models\Currency;

/**
 * Display + rounding helpers for DECIMAL(19,4) money, so a 2.00 fee reads "2" and a 0.10 VAT reads "0.10".
 */
final class Money
{
    /** @var array<string, int>|null decimal places per currency code */
    private static ?array $decimalsByCurrency = null;

    /**
     * Whole amounts without decimals ("5,900"), fractional ones with the currency's precision ("5,900.50",
     * OMR "49.900"). Without a precision: two decimals, or three when the amount has a third one, so a
     * 3-decimal price (49.125) is never shown cut to 49.13.
     */
    public static function format(int|float|string|null $amount, ?int $decimals = null): string
    {
        $decimals ??= self::neededDecimals($amount);
        $value = round((float) $amount, $decimals);
        $isWhole = abs($value - round($value)) < 0.000001;

        return number_format($value, $isWhole ? 0 : $decimals);
    }

    /** Decimal places of a currency (OMR, KWD, BHD, JOD: 3), from the currencies table; 2 when unknown. */
    public static function decimals(?string $currencyCode): int
    {
        self::$decimalsByCurrency ??= rescue(
            fn () => Currency::query()->pluck('decimal_places', 'code')->map(fn ($places) => (int) $places)->all(),
            [],
            false,
        );

        return self::$decimalsByCurrency[strtoupper((string) $currencyCode)] ?? 2;
    }

    /** Amount in a currency's precision: "49.900" for OMR, "49.90" for AED (whole amounts stay "50"). */
    public static function formatIn(int|float|string|null $amount, ?string $currencyCode): string
    {
        return self::format($amount, max(self::decimals($currencyCode), self::neededDecimals($amount)));
    }

    /** 3 when the amount has a third decimal (49.125), else 2. */
    private static function neededDecimals(int|float|string|null $amount): int
    {
        return abs(round((float) $amount, 3) - round((float) $amount, 2)) > 0.0000001 ? 3 : 2;
    }

    /** Whole amounts as int, fractional as float: keeps JSON like 1000 (not 1000.0) for existing API clients. */
    public static function number(int|float|string|null $amount): int|float
    {
        $value = round((float) $amount, 4);

        return abs($value - round($value)) < 0.00005 ? (int) round($value) : $value;
    }

    /** Round half up to 2 decimals (the precision money is charged and displayed at). */
    public static function round(int|float|string|null $amount): float
    {
        return round((float) $amount, 2);
    }
}
