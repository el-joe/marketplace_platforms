type LocalizedName = { en?: string | string[] | null; ar?: string | string[] | null };

/** True for a variant list that holds sizes (e.g. "Size", "Abaya size", «المقاس», «مقاس العباية»). */
export function isSizeAttribute(name: LocalizedName): boolean {
  return /size/i.test(String(name.en ?? "")) || /مقاس/.test(String(name.ar ?? ""));
}
