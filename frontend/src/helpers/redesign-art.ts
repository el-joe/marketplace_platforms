import fs from "node:fs";
import path from "node:path";

/**
 * Optional decorative art generated for the redesign into
 * `public/images/redesign/` (by another stream; may not exist yet).
 * Returns the public URL of the first file whose name contains one of the
 * keywords (matching the page direction when given), preferring AVIF > WebP — or null when nothing is there,
 * so callers simply fall back to their CSS-only background.
 */
const ART_DIR = path.join(process.cwd(), "public", "images", "redesign");
const EXT_ORDER = [".avif", ".webp", ".png", ".jpg", ".jpeg"];

export function findRedesignArt(
  keywords: string[],
  dir?: "ltr" | "rtl",
): string | null {
  let files: string[];
  try {
    files = fs
      .readdirSync(ART_DIR, { recursive: true, encoding: "utf8" })
      .filter((f) => EXT_ORDER.includes(path.extname(f).toLowerCase()));
  } catch {
    return null;
  }
  const lower = keywords.map((k) => k.toLowerCase());
  const matches = files.filter((f) =>
    lower.some((k) => f.toLowerCase().includes(k)),
  );
  if (!matches.length) return null;
  // Prefer the art drawn for the page direction, then the full-size file
  // (not the `-768` mobile cut), then the lighter format.
  const score = (f: string) => {
    const name = f.toLowerCase();
    const other = dir === "rtl" ? "-ltr" : "-rtl";
    return (
      (dir && name.includes(other) ? 100 : 0) +
      (name.includes("-768") ? 10 : 0) +
      EXT_ORDER.indexOf(path.extname(name))
    );
  };
  matches.sort((a, b) => score(a) - score(b));
  return `/images/redesign/${matches[0].split(path.sep).join("/")}`;
}
