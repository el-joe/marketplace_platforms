import { ICategoryNavTree } from "../types";
import { Type } from "../types/category-nav-tree.type";
import enMessages from "../../../../../locale/en.json";
import arMessages from "../../../../../locale/ar.json";

export const VIRTUAL_CLASSIFIED_ID = "virtual-open-souq";
export const VIRTUAL_TRAVEL_ID = "virtual-travel";
export const VIRTUAL_MARKETERS_ID = "virtual-marketers";

type Labels = {
  openSouq: { ar: string; en: string };
  travel: { ar: string; en: string };
  marketers: { ar: string; en: string };
};

/** Bilingual labels of the virtual nav groups (both locales, the tree is locale-agnostic). */
export const NAV_TREE_LABELS: Labels = {
  openSouq: {
    en: enMessages.header.categoriesNav.openSouq,
    ar: arMessages.header.categoriesNav.openSouq,
  },
  travel: {
    en: enMessages.header.categoriesNav.travel,
    ar: arMessages.header.categoriesNav.travel,
  },
  marketers: {
    en: enMessages.header.categoriesNav.marketers,
    ar: arMessages.header.categoriesNav.marketers,
  },
};

/** True for the synthetic group nodes (Classifieds / Travel) built below. */
export const isVirtualGroup = (category: ICategoryNavTree) =>
  category.id === VIRTUAL_CLASSIFIED_ID || category.id === VIRTUAL_TRAVEL_ID;

/**
 * Takes the flat API array (product + classified + travel nodes at root level)
 * and returns a new array where:
 *  - Product nodes pass through unchanged
 *  - All ClassiFied nodes are nested under a single synthetic "Open Souq" parent
 *  - All Travel nodes are nested under a single synthetic "Travel" parent
 *
 * The two virtual parents are appended at the end so product categories come first.
 */
export function buildNavTree(
  nodes: ICategoryNavTree[],
  labels: Labels = NAV_TREE_LABELS,
  includeMarketers = false,
): ICategoryNavTree[] {
  const productNodes = nodes.filter((n) => n.type === Type.Product);
  // Only the sections the admin placed in the navigation (sections without placement data keep showing).
  const classifiedNodes = nodes.filter(
    (n) =>
      n.type === Type.ClassiFied && (n.placements ?? ["nav"]).includes("nav"),
  );
  const travelNodes = nodes.filter((n) => n.type === Type.Travel);

  const result: ICategoryNavTree[] = [...productNodes];

  if (classifiedNodes.length > 0) {
    result.push({
      id: VIRTUAL_CLASSIFIED_ID,
      type: Type.ClassiFied,
      name: labels.openSouq,
      slug: "open-sooq",
      parent_id: null,
      children: classifiedNodes,
    });
  }

  if (travelNodes.length > 0) {
    result.push({
      id: VIRTUAL_TRAVEL_ID,
      type: Type.Travel,
      name: labels.travel,
      slug: "travel",
      parent_id: null,
      children: travelNodes,
    });
  }

  if (includeMarketers) result.push({
    id: VIRTUAL_MARKETERS_ID,
    type: Type.Product,
    name: labels.marketers,
    slug: "marketers?gender=female",
    parent_id: null,
    children: [],
  });

  return result;
}
