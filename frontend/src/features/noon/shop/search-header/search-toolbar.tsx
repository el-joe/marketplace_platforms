import { getTranslations } from "next-intl/server";

import MobileFiltersSheet from "../filter/mobile-view";
import SortSelect from "./sort-select";
import { Facets } from "../types";

type Props = {
  categoryName: string;
  resultsCount: number;
  facets?: Facets | null;
  hasFilters?: boolean;
  locale: string;
};

const ShopToolbar = async ({
  categoryName,
  resultsCount,
  facets,
  hasFilters,
  locale,
}: Props) => {
  const t = await getTranslations("shop");

  return (
    <div className="mb-4 mt-2 flex flex-wrap items-center justify-between gap-3 lg:mb-6">
      <h1 className="text-base font-bold text-light lg:text-xl">
        {/* Exact total from the API (meta.total), so no "+" and proper plurals. */}
        {t("resultsCountFor", { count: resultsCount, name: categoryName })}
      </h1>
      <div className="flex items-center gap-2">
        {hasFilters && <MobileFiltersSheet facets={facets} locale={locale} />}
        <SortSelect />
      </div>
    </div>
  );
};

export default ShopToolbar;
