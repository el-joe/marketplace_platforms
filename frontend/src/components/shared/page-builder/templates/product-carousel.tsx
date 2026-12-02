import { sectionHeading, slotOf } from "../helpers/template-data";
import { ProductRail } from "../primitives/product-rail";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

/** `product_carousel`: heading (plain or ribbon, with "View all") + a white panel holding the product rail. */
export default function ProductCarousel({ section, locale, t }: TemplateProps) {
  const block = slotOf(section, "products");
  const products = block?.products ?? [];
  if (products.length === 0) return null;
  const heading = sectionHeading(section, locale, t, block);

  return (
    <SectionShell
      section={section}
      locale={locale}
      heading={heading}
      // The carousel keeps its subtitle on phones (the grid / marketers / classifieds headings drop it).
      headingSubtitleOnMobile
    >
      <div className="rounded-[16px] bg-white p-3 lg:p-4">
        <ProductRail
          products={products}
          perRow={Number(block?.config?.items_per_row) || 6}
          aria-label={heading.title || undefined}
        />
      </div>
    </SectionShell>
  );
}
