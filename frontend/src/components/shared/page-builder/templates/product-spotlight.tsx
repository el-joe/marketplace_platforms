import { mediaTiles, sectionHeading, slotOf } from "../helpers/template-data";
import { MediaTile } from "../primitives/media-tile";
import { ProductRail } from "../primitives/product-rail";
import { SectionHeading } from "../primitives/section-heading";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

/**
 * `product_spotlight`: portrait banner (340 of 1408, full height of the panel)
 * + a panel with its own heading and four cards. Phones and tablet: the banner
 * goes on top as a 150-high strip (title + CTA only), then the rail without a
 * heading.
 */
export default function ProductSpotlight({ section, locale, t }: TemplateProps) {
  const bannerBlock = slotOf(section, "banner");
  const productsBlock = slotOf(section, "products");
  const products = productsBlock?.products ?? [];
  if (products.length === 0) return null;
  const banner = mediaTiles(bannerBlock, locale)[0];
  const heading = sectionHeading(section, locale, t, productsBlock);

  return (
    <SectionShell section={section} locale={locale}>
      <div className="flex flex-col gap-2.5 lg:flex-row lg:gap-4">
        {banner && (
          <MediaTile
            tile={banner}
            blockId={bannerBlock?.id}
            className="h-[150px] shrink-0 lg:h-auto lg:w-[24.15%]"
            defaultPosition="top-left"
            // Phones: teal scrim 260 wide under the caption (mirrored in RTL); desktop has none.
            scrim={false}
            captionClassName="gap-2.5 p-4 max-lg:justify-center max-lg:bg-[linear-gradient(to_right,rgba(8,61,69,0.85),rgba(8,61,69,0))] max-lg:bg-[length:260px_100%] max-lg:bg-no-repeat lg:gap-2.5 lg:p-6 rtl:max-lg:bg-[linear-gradient(to_left,rgba(8,61,69,0.85),rgba(8,61,69,0))] rtl:max-lg:bg-right"
            widthClassName="max-w-[170px] lg:max-w-full"
            titleClassName="text-[22px] leading-[30px] font-bold lg:text-[32px] lg:leading-[1.15] lg:font-extrabold rtl:lg:leading-[1.3]"
            subtitleClassName="text-[13px] leading-5 max-lg:hidden"
            subtitle="desktop"
            badge="desktop"
            ctaTone="yellow"
            imageClassName="object-bottom rtl:object-bottom"
            sizes="(min-width: 1024px) 25vw, calc(100vw - 32px)"
          />
        )}
        <div className="min-w-0 flex-1 rounded-[16px] bg-white p-3 lg:p-4">
          <SectionHeading
            heading={heading}
            style={section.settings?.heading_style ?? "plain"}
            gap="wide"
            className={banner ? "max-lg:hidden" : undefined}
          />
          <ProductRail
            products={products}
            perRow={banner ? 4 : 6}
            aria-label={heading.title || undefined}
          />
        </div>
      </div>
    </SectionShell>
  );
}
