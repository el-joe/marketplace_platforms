/** M1-11 category sections (query param `scope`); "all" = no filter. */
export const CATEGORY_SCOPES = [
  "all",
  "nawy_options",
  "general",
  "global",
] as const;

/** M1-11 orderings (query param `sort`); "default" = the admin's manual order. */
export const CATEGORY_SORTS = ["default", "name", "newest", "oldest"] as const;

export type CategoryScope = (typeof CATEGORY_SCOPES)[number];
export type CategorySort = (typeof CATEGORY_SORTS)[number];

export function toCategoryScope(value?: string | null): CategoryScope {
  return (CATEGORY_SCOPES as readonly string[]).includes(value ?? "")
    ? (value as CategoryScope)
    : "all";
}

export function toCategorySort(value?: string | null): CategorySort {
  return (CATEGORY_SORTS as readonly string[]).includes(value ?? "")
    ? (value as CategorySort)
    : "default";
}
