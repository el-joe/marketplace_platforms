/**
 * R12 (owner-approved): the classified price select maps its options onto the
 * listing API's existing `min_price` / `max_price` filters
 * (BrowseController::classifiedCategory → ListingQueryService).
 */
export const CLASSIFIED_PRICE_PARAMS = ["min_price", "max_price"] as const;

export const CLASSIFIED_PRICE_RANGES: Record<
  string,
  { min?: string; max?: string }
> = {
  "0-500k": { max: "500000" },
  "500k-1m": { min: "500000", max: "1000000" },
  "1m-2m": { min: "1000000", max: "2000000" },
  "2m+": { min: "2000000" },
};

/** The select value that matches the URL, or "" when no (known) range is set. */
export function priceRangeFromParams(params: URLSearchParams): string {
  const min = params.get("min_price") ?? undefined;
  const max = params.get("max_price") ?? undefined;
  if (!min && !max) return "";
  const match = Object.entries(CLASSIFIED_PRICE_RANGES).find(
    ([, range]) => range.min === min && range.max === max,
  );
  return match?.[0] ?? "";
}
