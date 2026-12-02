import { fetchInstance } from "@/src/lib/utils";
import type { ICategoryNavTree } from "@/src/layout/noon/header/types";
import type { CategoryScope, CategorySort } from "../helpers/constants";

/** Category tree for one section (M1-11 scope) in the requested order. */
export const getScopedCategoriesService = async (
  scope: CategoryScope,
  sort: CategorySort,
) => {
  const params = new URLSearchParams();
  if (scope !== "all") params.set("scope", scope);
  if (sort !== "default") params.set("sort", sort);
  const query = params.toString();
  const { data } = await fetchInstance<{ data: ICategoryNavTree[] }>(
    `/categories${query ? `?${query}` : ""}`,
  );
  return data ?? [];
};
