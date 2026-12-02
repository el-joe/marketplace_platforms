import ProductsGrid from "@/src/features/noon/shop/search-result/products-grid";
import Pagination from "@/src/components/shared/pagination";
import ShopToolbar from "@/src/features/noon/shop/search-header/search-toolbar";
import { Product } from "@/types/globals";
import { SectionList } from "@/src/components/shared/page-builder/section-renderer";
import { PageBuilder } from "@/src/components/shared/page-builder/types";
import { PlacementBanner } from "@/src/components/shared/placement-banner";
import { PlacementBanner as PlacementBannerType } from "@/src/types/placement-banner";
import { Facets } from "@/src/features/noon/shop/types";
import { getTranslations } from "next-intl/server";
import { Link } from "@/i18n/navigation";
import EmptyStateCard from "@/src/components/shared/empty-state-card";

interface Props {
  pageBuilderData: PageBuilder | null;
  categoryName: string;
  products: Product[];
  totalPages: number;
  totalCount: number;
  topBanner?: PlacementBannerType | null;
  isSearch?: boolean;
  facets?: Facets | null;
  hasFilters?: boolean;
  locale: string;
}

export default async function Shop({
  totalPages,
  products,
  pageBuilderData,
  categoryName,
  totalCount,
  topBanner,
  isSearch,
  facets,
  hasFilters,
  locale,
}: Props) {
  const t = await getTranslations("shop");
  return (
    <>
      {/* This page is already inside the container: cancel the sections' own gutter so
          they line up with the toolbar and the product grid. */}
      <div className="-mx-4 empty:hidden">
        <SectionList sections={pageBuilderData?.sections ?? []} />
      </div>

      {topBanner && (
        <div className="my-4">
          <PlacementBanner
            banner={topBanner}
            variant={isSearch ? "search" : "category"}
          />
        </div>
      )}

      <ShopToolbar
        categoryName={categoryName}
        resultsCount={totalCount}
        facets={facets}
        hasFilters={hasFilters}
        locale={locale}
      />

      <div>
        {products.length > 0 ? (
          <ProductsGrid products={products} />
        ) : (
          <EmptyStateCard
            art="no-results"
            title={t("noProductsFound")}
            description={t("tryAdjustingFilters")}
          />
        )}
      </div>
      {totalPages > 1 && <Pagination totalPages={totalPages} />}

      <div className="my-8 flex flex-col items-center gap-3 rounded-xl border border-border bg-white p-5 text-center sm:flex-row sm:justify-between sm:text-start">
        <p className="text-sm font-semibold text-light">{t("cantFindIt")}</p>
        <Link
          href="/special-requests/create"
          className="rounded-lg border border-brand-600 bg-white px-5 py-2 text-sm font-semibold text-brand-700 transition hover:bg-brand-50"
        >
          {t("sendSpecialRequest")}
        </Link>
      </div>
    </>
  );
}
