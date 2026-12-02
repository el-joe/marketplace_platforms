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
  // v2 sections carry their blocks in `slots`; `blocks` / `columns` are the
  // pre-v2 projection of the same objects, so a block is counted once by id.
  const byId = new Map<string, Block>();
  for (const section of sections) {
    const blocks = [
      ...Object.values(section.slots ?? {}),
      ...(section.blocks ?? []),
      ...(section.columns ?? []).flat(),
    ];
    for (const block of blocks) {
      if (block?.block_type === "mega_deals" && !byId.has(block.id)) {
        byId.set(block.id, block);
      }
    }
  }
  const megaDeals = [...byId.values()];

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
