import Image from "next/image";
import { Link } from "@/i18n/navigation";
import { cn } from "@/src/lib/utils";
import { getImageURL } from "@/src/helpers/get-image-url";
import { getListingImage } from "@/src/types/media";
import type { Product } from "@/types/globals";
import { discountPercent, productName } from "../helpers/template-data";
import type { PbLocale, PbTranslate } from "../templates/types";
import { PriceLine } from "./price-line";

type Props = {
  product: Product;
  locale: PbLocale;
  sizes: string;
  /** Translator of the "{percent}% claimed" line; without it the progress row is not drawn. */
  t?: PbTranslate;
  /** Let the image grow when the card is stretched taller than its content (equal-height panels). */
  fill?: boolean;
};

/**
 * Deal card (Figma "Deal Card" 45:258): padding 12, gap 8, image 170 high with
 * the coral discount chip, two-line name, price + was-price and, only when the
 * API sends `deal_progress`, the claimed bar with its caption.
 */
export function DealCard({ product, locale, sizes, t, fill }: Props) {
  const name = productName(product, locale);
  const discount = discountPercent(product);
  const progress = product.deal_progress;
  const claimed = progress
    ? Math.min(100, Math.max(0, Math.round(Number(progress.claimed_percent) || 0)))
    : null;

  return (
    <Link
      href={`/products/${product.url_param}`}
      className="group flex h-full flex-col gap-2 rounded-[12px] border border-[#e6e8ee] bg-white p-3 transition hover:border-brand-200 hover:shadow-e2"
    >
      <span
        className={cn(
          "relative block shrink-0 overflow-hidden rounded-[8px] bg-gray-2",
          fill ? "min-h-[170px] flex-1" : "h-[170px]",
        )}
      >
        <Image
          src={getImageURL(getListingImage(product))}
          alt={name}
          fill
          sizes={sizes}
          className="object-contain transition-transform duration-300 group-hover:scale-105"
        />
        {discount > 0 && (
          <span className="absolute start-2 top-2 rounded-[6px] bg-orange px-2 py-1 text-sm leading-[22px] font-semibold text-white">
            <bdi dir="ltr">-{discount}%</bdi>
          </span>
        )}
      </span>
      {/* Stretched card: fixed two-line box. Otherwise the name takes one or two lines and the
          price sticks to the bottom, so cards of one row stay aligned. */}
      <span
        className={cn(
          "line-clamp-2 shrink-0 text-[13px] leading-5 text-[#16181e]",
          fill && "h-10",
        )}
      >
        {name}
      </span>
      <PriceLine product={product} className={cn("shrink-0", !fill && "mt-auto")} />
      {claimed !== null && (
        <>
          <span
            role="progressbar"
            aria-valuemin={0}
            aria-valuemax={100}
            aria-valuenow={claimed}
            className="block h-1.5 shrink-0 overflow-hidden rounded-[3px] bg-[#e6e8ee]"
          >
            <span
              className="block h-full rounded-[3px] bg-orange"
              style={{ width: `${claimed}%` }}
            />
          </span>
          {/* the caption sits on the left on both boards (the AR design keeps it at the end) */}
          {t && (
            <span className="shrink-0 truncate text-left text-xs leading-[18px] text-[#7e859b]">
              {t("claimed", { percent: claimed })}
            </span>
          )}
        </>
      )}
    </Link>
  );
}
