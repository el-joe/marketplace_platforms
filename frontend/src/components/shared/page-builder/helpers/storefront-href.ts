const isAbsoluteUrl = (url: string) => /^https?:\/\//i.test(url);

/**
 * Admins often paste a storefront path with its locale ("/uae-en/sale"). The
 * i18n Link adds the visitor's locale itself, so the "{country}-{lang}" prefix
 * is stripped (same rule as SponsoredLink).
 */
const stripLocalePrefix = (url: string) =>
  url.replace(/^\/[a-z]{2,3}-(?:en|ar)(?=\/|$|\?|#)/i, "") || "/";

/** A page-builder link as the i18n `Link` (internal path) or a plain anchor (absolute URL) needs it. */
export function storefrontHref(
  raw: string | null | undefined,
): { href: string; external: boolean } | null {
  const url = (raw ?? "").trim();
  if (!url || url === "#") return null;
  if (isAbsoluteUrl(url)) return { href: url, external: true };
  const path = stripLocalePrefix(url.startsWith("/") ? url : `/${url}`);
  return { href: path, external: false };
}
