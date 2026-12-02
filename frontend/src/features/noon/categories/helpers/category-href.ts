import { Type } from "@/src/layout/noon/header/types/category-nav-tree.type";
import type { ICategoryNavTree } from "@/src/layout/noon/header/types";

/** Storefront link for a category-tree node (product, classified or travel). */
export function categoryHref(
  category: ICategoryNavTree,
  parent?: ICategoryNavTree,
): string {
  switch (category.type ?? parent?.type) {
    case Type.ClassiFied:
      return `/classified/${category.slug}`;
    case Type.Travel:
      return category.slug ? `/travel?category=${category.slug}` : "/travel";
    case Type.Product:
    default:
      return `/${category.slug}`;
  }
}

/** Same filter as the side drawer: classified sections only when placed in the nav. */
export function isNavCategory(category: ICategoryNavTree): boolean {
  return (
    category.type !== Type.ClassiFied ||
    (category.placements ?? ["nav"]).includes("nav")
  );
}
