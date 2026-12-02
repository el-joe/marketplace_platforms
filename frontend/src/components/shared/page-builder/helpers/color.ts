/** True for a light hex colour ("#fff", "#F8B200"): text on it must be dark, text in it needs a dark backdrop. */
export function isLightColor(hex: string | null | undefined, fallback = true): boolean {
  const value = (hex ?? "").trim().replace(/^#/, "");
  const full =
    value.length === 3
      ? value
          .split("")
          .map((c) => c + c)
          .join("")
      : value;
  if (!/^[0-9a-f]{6}$/i.test(full)) return fallback;
  const r = parseInt(full.slice(0, 2), 16);
  const g = parseInt(full.slice(2, 4), 16);
  const b = parseInt(full.slice(4, 6), 16);
  // Perceived luminance (ITU-R BT.601).
  return (r * 299 + g * 587 + b * 114) / 1000 > 150;
}

/** A hex colour safe to drop into inline styles, or undefined. */
export function safeHex(hex: string | null | undefined): string | undefined {
  const value = (hex ?? "").trim();
  return /^#(?:[0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i.test(value) ? value : undefined;
}
