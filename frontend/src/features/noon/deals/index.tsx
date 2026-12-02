import { getTranslations } from "next-intl/server";
import PageHeaderBand from "@/src/components/shared/page-header-band";
import EmptyStateCard from "@/src/components/shared/empty-state-card";
import getLocale from "@/src/helpers/getLocale";
import { getHomeService } from "@/src/features/noon/home/api/get";
import { toRenderableSections } from "@/src/components/shared/page-builder/helpers/to-renderable-sections";
import ProductsGrid from "@/src/features/noon/shop/search-result/products-grid";
import { collectMegaDeals } from "./helpers/collect-mega-deals";

/**
 * /deals — the "All deals" target of the home page's Mega Deals section. There
 * is no category with that slug, so the catch-all route showed "no products";
 * list the products the admin placed in the home page's mega_deals blocks.
 */
export default async function Deals() {
  const [homeData, tHome, tShop, locale] = await Promise.all([
    getHomeService(),
    getTranslations("home"),
    getTranslations("shop"),
    getLocale(),
  ]);
  const { title, products } = collectMegaDeals(
    toRenderableSections(homeData.data.page_builder),
  );
  const heading = title?.[locale] || title?.en || tHome("dealsPageTitle");

  return (
    <main className="container py-4 lg:py-6 flex flex-col gap-4 lg:gap-6">
      <PageHeaderBand title={heading} variant="tinted" />
      {products.length > 0 ? (
        <ProductsGrid products={products} />
      ) : (
        <EmptyStateCard art="no-products" title={tShop("noProductsFound")} />
      )}
    </main>
  );
}
