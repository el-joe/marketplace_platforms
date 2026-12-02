import { notFound, permanentRedirect } from "next/navigation";
import { formatCategoryName } from "@/src/utils/formatCategoryName";
import { ApiRequestError, fetchInstance } from "@/src/lib/utils";
import Shop from "@/src/features/noon/shop";
import { Product } from "@/types/globals";
import { PageBuilder } from "@/src/components/shared/page-builder/types";
import { ShopResponse } from "@/src/features/noon/shop/types";
import FilterSidebar from "@/src/features/noon/shop/filter/desktop-view";
import getLocale from "@/src/helpers/getLocale";
import {
  FILTER_PREFIX,
  resolveApiFilters,
} from "@/src/helpers/resolveApiFilters";
import MobileFiltersSheet from "@/src/features/noon/shop/filter/mobile-view";
import { getCategoriesTreeService } from "@/src/layout/noon/header/api/get";
import { ICategoryNavTree } from "@/src/layout/noon/header/types";

const TOTAL_PAGES = 5;

type Props = {
  params: Promise<{ categorySlug: string[]; locale: string }>;
  searchParams: Promise<Record<string, string>>;
};

export default async function ShopPage({ params, searchParams }: Props) {
  const { categorySlug, locale: localeSegment } = await params;
  const sp = await searchParams;
  const locale = await getLocale();

  const isSearch = categorySlug?.[0] === "search" || !!sp.q;
  // The catch-all route's first segment is a bare slug (no scheme/host/query) —
  // the backend resolves it against the polymorphic `slugs` table, so the exact
  // same value works whether it points at a real category or a custom page
  // (an aggregate landing page spanning several categories, e.g. noon-deals-ae).
  const slug = categorySlug?.[0];

  let pageBuilderData: PageBuilder | null = null;
  let facets = null;
  let products: Product[] = [];
  let totalPages = TOTAL_PAGES;
  let totalCount = 0;
  let hasFilters = false;
  let topBanner: ShopResponse["data"]["top_banner"] = null;
  let categoryName = isSearch && sp.q ? sp.q : formatCategoryName(categorySlug);
  let canonicalSlug: string | null = null;
  let resolvedEntity = false;

  try {
    const queryParams = new URLSearchParams();
    if (slug && !isSearch) queryParams.set("category", slug);
    Object.entries(sp).forEach(([key, value]) => {
      if (!value || key.startsWith(`${FILTER_PREFIX}_`)) return;
      if (key.startsWith("attr.")) {
        // Backend expects attributes[code][]=value
        value
          .split(",")
          .filter(Boolean)
          .forEach((v) =>
            queryParams.append(`attributes[${key.slice(5)}][]`, v),
          );
      } else {
        const apiKey =
          key === "min_price" ? "price_min" : key === "max_price" ? "price_max" : key;
        queryParams.set(apiKey, value);
      }
    });

    const endpoint = isSearch ? "/search" : "/products";
    const urlSegments = endpoint.split("/").filter(Boolean);
    const apiFilters = await resolveApiFilters();
    const endpointFilter = apiFilters.find((filter) =>
      urlSegments.includes(filter.targetEndpoint),
    );
    if (endpointFilter) {
      Object.entries(endpointFilter.filters).forEach(([key, value]) => {
        queryParams.set(key, value);
      });
    }

    const query = queryParams.toString();

    const res = await fetchInstance<ShopResponse>(
      `${endpoint}${query ? `?${query}` : ""}`,
    );

    products = res.data?.items ?? [];
    pageBuilderData = res?.data?.page_builder;
    facets = res.data?.facets;
    totalPages = res.data?.meta?.last_page ?? TOTAL_PAGES;
    totalCount = res.data?.meta?.total ?? products.length;
    hasFilters = isSearch ? true : (res.data?.category?.has_filters ?? false);
    topBanner = res.data?.top_banner ?? null;

    // Prefer the resolved entity's own localized name (works identically for a
    // category or a custom page — the API returns the same shape either way)
    // over the slug-guessed fallback set above.
    resolvedEntity = !!res.data?.category || !!res.data?.page_builder;
    canonicalSlug = isSearch ? null : (res.data?.category?.slug ?? null);
    if (!isSearch && res.data?.category?.name) {
      categoryName = res.data.category.name[locale] || categoryName;
    }
  } catch (error) {
    // Inactive category (or one not offered in this country): the API answers
    // 404, so the storefront shows its not-found page instead of an empty grid.
    if (!isSearch && error instanceof ApiRequestError && error.status === 404) {
      notFound();
    }
    products = [];
    totalCount = 0;
    totalPages = 1;
  }

  // R13 (owner-approved): an unknown path such as /celebrities or /classifieds
  // used to render this catch-all as an empty grid with HTTP 200 (soft 404).
  // The API answers 200 with `category: null` for an unknown slug, and also for
  // some real categories whose slug record is missing, so a slug is only
  // treated as unknown when it is absent from the category tree as well.
  if (
    !isSearch &&
    slug &&
    !resolvedEntity &&
    products.length === 0 &&
    Object.keys(sp).length === 0 &&
    !(await isKnownCategorySlug(decodeURIComponent(slug)))
  ) {
    notFound();
  }

  // A merged (X-04) or renamed category answers with its canonical slug: 301 there.
  if (slug && canonicalSlug && canonicalSlug !== decodeURIComponent(slug)) {
    const qs = new URLSearchParams(sp).toString();
    permanentRedirect(
      `/${localeSegment}/${encodeURIComponent(canonicalSlug)}${qs ? `?${qs}` : ""}`,
    );
  }

  return (
    <main className="container flex flex-col gap-4 py-4 lg:flex-row lg:items-start lg:gap-6 lg:py-6">
      {hasFilters && (
        <aside
          className="hidden lg:block lg:w-[264px] max-h-[calc(100vh-120px)] sticky top-[112px] overflow-y-auto scrollbar-hide shrink-0 rounded-xl bg-white p-4 shadow-e1"
          dir={locale === "ar" ? "rtl" : "ltr"}
        >
          <FilterSidebar
            facets={facets as ShopResponse["data"]["facets"]}
            locale={locale}
          />
        </aside>
      )}

      {/* The toolbar already renders this same sheet trigger when the page has
          filters; showing both put two identical "Filters" buttons on mobile. */}
      {!hasFilters && (
        <MobileFiltersSheet
          facets={facets as ShopResponse["data"]["facets"]}
          locale={locale}
        />
      )}

      <div className={hasFilters ? "min-w-0 flex-1" : "w-full"}>
        <Shop
          pageBuilderData={pageBuilderData}
          categoryName={categoryName}
          products={products}
          totalPages={totalPages}
          totalCount={totalCount}
          topBanner={topBanner}
          isSearch={isSearch}
          facets={facets as ShopResponse["data"]["facets"]}
          hasFilters={hasFilters}
          locale={locale}
        />
      </div>
    </main>
  );
}

/** True when `slug` is any category in the storefront tree (R13 soft-404 guard). */
async function isKnownCategorySlug(slug: string): Promise<boolean> {
  try {
    const tree = await getCategoriesTreeService();
    const walk = (nodes: ICategoryNavTree[] | undefined): boolean =>
      !!nodes?.some(
        (node) =>
          node.slug === slug ||
          walk(node.children),
      );
    return walk(tree);
  } catch {
    // If the tree cannot be loaded, keep the old behaviour (render the page).
    return true;
  }
}
