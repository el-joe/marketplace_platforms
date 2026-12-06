const isAbsoluteUrl = (url: string) => /^https?:\/\//i.test(url);

/**
 * Admins often paste a storefront path with its locale ("/uae-en/sale"). The
 * i18n Link adds the visitor's locale itself, so the "{country}-{lang}" prefix
 * is stripped (same rule as SponsoredLink).
 */
const stripLocalePrefix = (url: string) =>
  url.replace(/^\/[a-z]{2,3}-(?:en|ar)(?=\/|$|\?|#)/i, "") || "/";

/** A full URL on the storefront's own domain (http or https, with or without www) → its path; anything else → null. */
const ownPath = (url: string): string | null => {
  if (!isAbsoluteUrl(url)) return null;
  try {
    const target = new URL(url);
    const hosts = [process.env.NEXT_PUBLIC_APP_URL, typeof window !== "undefined" ? window.location.origin : undefined]
      .filter((value): value is string => Boolean(value))
      .map((value) => new URL(value).hostname.replace(/^www\./, ""));
    if (!hosts.includes(target.hostname.replace(/^www\./, ""))) return null;
    return `${target.pathname}${target.search}${target.hash}`;
  } catch {
    return null;
  }
};

/** A page-builder link as the i18n `Link` (internal path) or a plain anchor (absolute URL) needs it. */
export function storefrontHref(
  raw: string | null | undefined,
): { href: string; external: boolean } | null {
  const url = (raw ?? "").trim();
  if (!url || url === "#") return null;
  const own = ownPath(url);
  if (own === null && isAbsoluteUrl(url)) return { href: url, external: true };
  const relative = own ?? url;
  const path = stripLocalePrefix(relative.startsWith("/") ? relative : `/${relative}`);
  return { href: path, external: false };
}
