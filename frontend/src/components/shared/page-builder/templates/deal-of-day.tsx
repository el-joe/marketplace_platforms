import Image from "next/image";
import { Star } from "lucide-react";
import { Link } from "@/i18n/navigation";
import CurrencySymbol from "@/src/components/shared/CurrencySymbol";
import { getImageURL } from "@/src/helpers/get-image-url";
import { cn } from "@/src/lib/utils";
import { getListingImage } from "@/src/types/media";
import { pickLocalized } from "../helpers/pick-localized";
import {
  discountPercent,
  isUpcoming,
  mediaTiles,
  blockEndsAt,
  productName,
  sectionHeading,
  slotOf,
} from "../helpers/template-data";
import { CountdownChip } from "../primitives/countdown-chip";
import { DealCartButton } from "../primitives/deal-cart-button";
import { MediaTile } from "../primitives/media-tile";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

const compact = (count: number) =>
  new Intl.NumberFormat("en", { notation: "compact", maximumFractionDigits: 1 }).format(count);

/**
 * `deal_of_day`: large deal card (696 × 348: 300 square image + details) and
 * two stacked 166-high tiles beside it. Phones stack the card (image 200 high
 * on top) over the two 150-high tiles.
 */
export default function DealOfDay({ section, locale, t }: TemplateProps) {
  const dealBlock = slotOf(section, "deal");
  const tilesBlock = slotOf(section, "tiles");
  const product = dealBlock?.products?.[0];
  if (!dealBlock || !product) return null;

  const tiles = mediaTiles(tilesBlock, locale).slice(0, 2);
  const name = productName(product, locale);
  const discount = discountPercent(product);
  const price = Number(product.price) || 0;
  const was = Number(product.compare_at_price) || 0;
  const saving = discount > 0 ? was - price : 0;
  const ratingCount = Number(product.rating_count) || 0;
  const endsAt = blockEndsAt(dealBlock);
  const live = isUpcoming(endsAt);
  const chip =
    pickLocalized(
      { en: dealBlock.config?.title_en, ar: dealBlock.config?.title_ar },
      locale,
    ) || t("dealOfTheDay");
  const href = `/products/${product.url_param}`;
  const CHIP =
    "rounded-[6px] bg-orange px-2.5 py-1 text-xs leading-[18px] font-semibold text-white";

  return (
    <SectionShell section={section} locale={locale} heading={sectionHeading(section, locale, t)}>
      <div className={cn("grid gap-3 xl:gap-4", tiles.length > 0 && "xl:grid-cols-2")}>
        <div className="flex flex-col gap-3 rounded-[16px] bg-white p-3 shadow-e1 md:flex-row md:items-center md:gap-6 md:p-6">
          <Link
            href={href}
            className="relative block h-[200px] shrink-0 overflow-hidden rounded-[12px] bg-gray-2 md:size-[300px]"
          >
            <Image
              src={getImageURL(getListingImage(product))}
              alt={name}
              fill
              sizes="(min-width: 768px) 300px, calc(100vw - 56px)"
              className="object-contain"
            />
          </Link>
          <div className="flex min-w-0 flex-1 flex-col items-start gap-2 md:gap-2.5">
            <span className={cn(CHIP, "uppercase")}>{chip}</span>
            <h3 className="line-clamp-2 text-lg leading-[26px] font-bold text-[#16181e] md:text-[22px] md:leading-[30px]">
              <Link href={href}>{name}</Link>
            </h3>
            {ratingCount > 0 && (
              <p className="flex items-center gap-1 text-xs leading-[18px] text-[#7e859b]">
                <Star className="size-3.5 fill-yellow text-yellow" aria-hidden />
                <span dir="ltr" className="font-semibold text-[#16181e]">
                  {Number(product.rating_avg ?? 0).toFixed(1)}
                </span>
                <span>{t("ratingsCount", { count: compact(ratingCount) })}</span>
              </p>
            )}
            <div className="flex max-w-full items-center gap-2 overflow-hidden whitespace-nowrap text-[#16181e]">
              <span className="shrink-0 text-sm leading-[22px] font-semibold">
                <CurrencySymbol code={product.currency} imageClassName="h-3.5" />
              </span>
              <span
                dir="ltr"
                className="shrink-0 text-[32px] leading-[1.15] font-extrabold rtl:leading-[1.3]"
              >
                {price.toLocaleString("en")}
              </span>
              {discount > 0 && (
                <>
                  <span
                    dir="ltr"
                    className="shrink-0 text-xs leading-[1.35] font-normal text-[#7e859b] line-through rtl:leading-[1.5]"
                  >
                    {was.toLocaleString("en")}
                  </span>
                  <span dir="ltr" className={cn(CHIP, "shrink-0")}>
                    -{discount}%
                  </span>
                </>
              )}
            </div>
            {saving > 0 && (
              <p className="flex items-center gap-1 text-xs leading-[18px] font-semibold text-[#15803d]">
                {t("youSave")}
                <CurrencySymbol code={product.currency} imageClassName="h-3" />
                <span dir="ltr">{saving.toLocaleString("en")}</span>
              </p>
            )}
            {live && endsAt && (
              <CountdownChip
                endsAt={endsAt.toISOString()}
                label={t("endsIn")}
                tone="dark"
                labelClassName="text-[#5b6275]"
              />
            )}
            <DealCartButton product={product} label={t("addToCart")} />
          </div>
        </div>
        {tiles.length > 0 && (
          <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-1 xl:gap-4">
            {tiles.map((tile) => (
              <MediaTile
                key={tile.key}
                tile={tile}
                blockId={tilesBlock?.id}
                className="h-[150px] xl:h-auto xl:min-h-[166px]"
                scrim={false}
                captionClassName="gap-2.5 p-4 lg:gap-2.5 xl:p-6"
                widthClassName="max-w-[260px]"
                titleClassName="text-[22px] leading-[30px]"
                subtitleClassName="text-[13px] leading-5"
                cta="desktop"
                imageClassName="object-[right_90%] rtl:object-[left_90%]"
                sizes="(min-width: 1280px) 50vw, (min-width: 768px) 50vw, calc(100vw - 32px)"
              />
            ))}
          </div>
        )}
      </div>
    </SectionShell>
  );
}
