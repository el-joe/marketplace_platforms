import type { Block, PageBuilderSection } from "@/src/components/shared/page-builder/types";
import type { Name, Product } from "@/types/globals";

/**
 * Every product of the home page's `mega_deals` blocks (the "Mega Deals"
 * section), de-duplicated by listing, plus the first block's title.
 */
export function collectMegaDeals(sections: PageBuilderSection[]): {
  title: Name | null;
  products: Product[];
} {
  const blocks: Block[] = sections.flatMap((section) => [
    ...(section.blocks ?? []),
    ...(section.columns ?? []).flat(),
  ]);
  const megaDeals = blocks.filter((block) => block?.block_type === "mega_deals");

  const seen = new Set<string>();
  const products: Product[] = [];
  for (const block of megaDeals) {
    for (const product of block.products ?? []) {
      const key = product.listing_id ?? product.url_param;
      if (!key || seen.has(key)) continue;
      seen.add(key);
      products.push(product);
    }
  }

  const titled = megaDeals.find(
    (block) =>
      block.title?.en || block.title?.ar || block.config?.title_en || block.config?.title_ar,
  );
  const title: Name | null = titled
    ? {
        en: titled.title?.en || titled.config?.title_en || null,
        ar: titled.title?.ar || titled.config?.title_ar || null,
      }
    : null;

  return { title, products };
}
