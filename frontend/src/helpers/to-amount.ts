/**
 * Money from the API as a number. Laravel decimal casts arrive as strings
 * ("1258.9500"); passed through as-is they render with 4 decimals and `+`
 * concatenates them instead of adding. Rounded to cents (money never shows
 * more than 2 decimals); non-numeric values become 0.
 */
export const toAmount = (value: unknown): number => {
  const amount = Number(value);
  return Number.isFinite(amount) ? Math.round(amount * 100) / 100 : 0;
};
