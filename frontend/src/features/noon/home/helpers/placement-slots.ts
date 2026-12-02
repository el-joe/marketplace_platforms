import type { PageBuilderSection } from "@/src/components/shared/page-builder/types";

/** Where the home-page banner placements go, as "render after section index N" (-1 = before all). */
export type PlacementSlots = {
  hero: number;
  secondary: number;
  midpage: number;
};

/**
 * - Hero: if the page builder opens with a section that only holds a hero slider,
 *   directly under it (one hero, then the admin banner) instead of a second
 *   competing hero above it; otherwise at the very top.
 * - Secondary (left + right): after the first section.
 * - Mid-page: after the middle section.
 * A page with a single section (e.g. only loose blocks) gets hero + secondary on
 * top and mid-page at the end, so nothing is pushed below the whole page.
 */
export function placementSlots(sections: PageBuilderSection[]): PlacementSlots {
  if (sections.length <= 1) {
    return { hero: -1, secondary: -1, midpage: sections.length - 1 };
  }
  const first = sections[0]?.blocks ?? [];
  const opensWithHero =
    (sections[0]?.template ?? "").startsWith("hero_") ||
    (first.length > 0 &&
      first.every((block) => block?.block_type === "hero_slider"));

  return {
    hero: opensWithHero ? 0 : -1,
    secondary: 0,
    midpage: Math.floor(sections.length / 2),
  };
}

/** Keys of `placement_banners` in the home payload. */
export type PlacementCode = "hero" | "secondary_left" | "secondary_right" | "midpage";

const PLACEMENT_ALIASES: Record<string, PlacementCode[]> = {
  homepage_hero: ["hero"],
  hero: ["hero"],
  homepage_secondary_left: ["secondary_left"],
  homepage_secondary_right: ["secondary_right"],
  secondary: ["secondary_left", "secondary_right"],
  homepage_midpage: ["midpage"],
  midpage: ["midpage"],
};

/** Placements a v2 `placement_banner` section already renders (so the legacy slot must not). */
export function coveredPlacements(sections: PageBuilderSection[]): Set<PlacementCode> {
  const covered = new Set<PlacementCode>();
  sections.forEach((section) => {
    if (section.template !== "placement_banner") return;
    Object.values(section.slots ?? {}).forEach((block) => {
      const code = String(block?.placement ?? block?.config?.placement ?? "");
      (PLACEMENT_ALIASES[code] ?? []).forEach((key) => covered.add(key));
    });
  });
  return covered;
}
