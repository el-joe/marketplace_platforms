import { getTranslations } from "next-intl/server";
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
    <main className="container py-4 flex flex-col gap-4">
      <h1 className="text-lg lg:text-2xl font-bold">{heading}</h1>
      {products.length > 0 ? (
        <ProductsGrid products={products} />
      ) : (
        <p className="py-24 text-center text-lg font-semibold text-primary">
          {tShop("noProductsFound")}
        </p>
      )}
    </main>
  );
}
