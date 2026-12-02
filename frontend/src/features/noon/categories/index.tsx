import { getTranslations } from "next-intl/server";
import EmptyStateCard from "@/src/components/shared/empty-state-card";
import { Link } from "@/i18n/navigation";
import getLocale from "@/src/helpers/getLocale";
import CategoryTile from "./components/category-tile";
import ScopeTabs from "./components/scope-tabs";
import SortSelect from "./components/sort-select";
import { getScopedCategoriesService } from "./api/get-categories";
import { categoryHref, isNavCategory } from "./helpers/category-href";
import {
  CATEGORY_SCOPES,
  CATEGORY_SORTS,
  toCategoryScope,
  toCategorySort,
} from "./helpers/constants";

type Props = {
  scope?: string;
  sort?: string;
};

/**
 * "Categories" tab of the mobile bottom nav (/category): every top-level
 * category with its direct sub-categories as tiles, filtered by section
 * (M1-11: All / Nawy Options / General / Global) and sorted A–Z / newest / oldest.
 */
export default async function Categories({ scope: rawScope, sort: rawSort }: Props) {
  const scope = toCategoryScope(rawScope);
  const sort = toCategorySort(rawSort);
  const [t, tHome, tScopes, locale, tree] = await Promise.all([
    getTranslations("mobileNav"),
    getTranslations("home"),
    getTranslations("categoryScopes"),
    getLocale(),
    getScopedCategoriesService(scope, sort),
  ]);
  const categories = (tree ?? []).filter(isNavCategory);
  const scopeLabels = Object.fromEntries(
    CATEGORY_SCOPES.map((item) => [item, tScopes(item)]),
  ) as Record<(typeof CATEGORY_SCOPES)[number], string>;
  const sortLabels = Object.fromEntries(
    CATEGORY_SORTS.map((item) => [item, tScopes(`sort_${item}`)]),
  ) as Record<(typeof CATEGORY_SORTS)[number], string>;
  const leaves = categories.filter((category) => !category.children?.length);
  const parents = categories.filter((category) => !!category.children?.length);

  return (
    <main className="container py-4 lg:py-6 flex flex-col gap-6">
      <div className="flex items-center justify-between gap-3">
        <h1 className="text-xl lg:text-2xl font-bold text-light">{t("categories")}</h1>
        <SortSelect label={tScopes("sortLabel")} labels={sortLabels} />
      </div>
      <ScopeTabs
        scope={scope}
        sort={sort}
        labels={scopeLabels}
        ariaLabel={tScopes("tabsLabel")}
      />
      {categories.length === 0 && (
        <EmptyStateCard
          art="no-results"
          title={scope === "all" ? t("noCategories") : tScopes("empty")}
        />
      )}
      {!!leaves.length && (
        <div className="grid grid-cols-3 sm:grid-cols-4 lg:grid-cols-6 gap-3">
          {leaves.map((category) => (
            <CategoryTile key={category.id} category={category} locale={locale} />
          ))}
        </div>
      )}
      {parents.map((category) => (
        <section key={category.id} className="flex flex-col gap-3 rounded-2xl bg-gray-5 p-3 lg:p-4">
          <div className="flex items-center justify-between gap-2">
            <h2 className="text-base lg:text-lg font-bold text-light">
              {category.name?.[locale] || category.name?.en}
            </h2>
            <Link
              href={categoryHref(category)}
              className="text-sm font-semibold text-brand-700! hover:underline"
            >
              {tHome("viewAll")}
            </Link>
          </div>
          <div className="grid grid-cols-3 sm:grid-cols-4 lg:grid-cols-6 gap-3">
            {category.children.map((child) => (
              <CategoryTile
                key={child.id}
                category={child}
                parent={category}
                locale={locale}
              />
            ))}
          </div>
        </section>
      ))}
    </main>
  );
}
