import { cn } from "@/src/lib/utils";
import type { Product } from "@/types/globals";
import { ProductTile } from "./product-tile";
import { Rail } from "./rail";

type Props = {
  products: Product[];
  /** Cards per row on desktop (≥1280): 4, 5 or 6. Tablet shows one or two fewer, phones 2.1. */
  perRow?: number;
  /** Padding (px, desktop) of the panel around the rail: the arrows hang 12 outside the panel's edge. */
  panelPadding?: number;
  "aria-label"?: string;
};

/** Card widths: 164px on phones (two visible, the second clipped by 2px), then exact fractions of the rail (gap 12). */
const WIDTH: Record<number, string> = {
  3: "w-[164px] md:w-[calc((100%-12px)/2)] xl:w-[calc((100%-24px)/3)]",
  4: "w-[164px] md:w-[calc((100%-24px)/3)] xl:w-[calc((100%-36px)/4)]",
  5: "w-[164px] md:w-[calc((100%-36px)/4)] xl:w-[calc((100%-48px)/5)]",
  6: "w-[164px] md:w-[calc((100%-36px)/4)] xl:w-[calc((100%-60px)/6)]",
};

/** Product rail of v2 product tiles (scroll-snap, arrows on desktop, centred on the images). */
export function ProductRail({ products, perRow = 6, panelPadding = 16, ...rest }: Props) {
  const width = WIDTH[Math.min(6, Math.max(3, Math.round(perRow) || 6))];
  return (
    <Rail
      aria-label={rest["aria-label"]}
      className="md:gap-3"
      // Design: arrow top 170 inside a 16-padded panel = centred 174 below the rail's top.
      arrowClassName="top-[174px]"
      arrowOverhang={panelPadding + 12}
    >
      {products.map((product, index) => (
        <li
          key={`${product.listing_id ?? product.url_param}-${index}`}
          className={cn("shrink-0 snap-start", width)}
        >
          <ProductTile
            product={product}
            sizes="(min-width: 1280px) 16vw, (min-width: 768px) 25vw, 164px"
          />
        </li>
      ))}
    </Rail>
  );
}
