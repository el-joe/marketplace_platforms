import { fetchInstance } from "@/src/lib/utils";

import { ICategoryNavTree } from "../types";

export const getCategoriesTreeService = async () => {
  const { data: res } = await fetchInstance<{ data: ICategoryNavTree[] }>(
    // M1-11: only categories the admin placed in Nawy Options.
    "/categories?scope=nawy_options",
  );
  return res;
};
