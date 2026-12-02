import { ProductTile } from "../primitives/product-tile";
import { cn } from "@/src/lib/utils";
import { sectionHeading, slotOf } from "../helpers/template-data";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

/** `product_grid`: heading + panel with two rows of cards (6 columns desktop, 4 tablet, 2 phones). */
export default function ProductGrid({ section, locale, t }: TemplateProps) {
  const block = slotOf(section, "products");
  const products = (block?.products ?? []).slice(0, 12);
  if (products.length === 0) return null;

  return (
    <SectionShell
      section={section}
      locale={locale}
      heading={sectionHeading(section, locale, t, block)}
    >
      <ul className="grid grid-cols-2 gap-2 rounded-[16px] bg-white p-3 md:grid-cols-4 lg:gap-3 lg:p-4 xl:grid-cols-6">
        {products.map((product, index) => (
          <li
            key={product.listing_id ?? product.url_param}
            // Two rows on every breakpoint: 4 cards on phones, 8 on tablet, 12 on desktop.
            className={cn(
              index >= 4 && "max-md:hidden",
              index >= 8 && "md:max-xl:hidden",
            )}
          >
            <ProductTile
              product={product}
              sizes="(min-width: 1280px) 16vw, (min-width: 768px) 25vw, 50vw"
            />
          </li>
        ))}
      </ul>
    </SectionShell>
  );
}
