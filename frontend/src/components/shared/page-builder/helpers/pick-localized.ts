type Pair = { en?: string | null; ar?: string | null } | null | undefined;

/**
 * X-03: a page-builder text/image in the visitor's language, falling back to the other
 * language when only one was filled in (e.g. an Egypt banner with only the Arabic image),
 * instead of rendering nothing.
 */
export function pickLocalized(pair: Pair, locale: string): string {
  if (!pair) return "";
  const primary = locale === "ar" ? pair.ar : pair.en;
  const secondary = locale === "ar" ? pair.en : pair.ar;
  return (primary || secondary || "").toString();
}
