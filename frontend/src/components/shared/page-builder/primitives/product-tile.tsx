"use client";
import Image from "next/image";
import { Heart, ShoppingCart, Star, Zap } from "lucide-react";
import { useTranslations } from "next-intl";
import { Link } from "@/i18n/navigation";
import { AdBadge } from "@/src/components/shared/ad-badge";
import CurrencySymbol from "@/src/components/shared/CurrencySymbol";
import CustomAttributesModal from "@/src/components/shared/custom-attributes-modal";
import { Spinner } from "@/src/components/ui/spinner";
import { getImageURL } from "@/src/helpers/get-image-url";
import useLocale from "@/src/hooks/use-locale";
import { getShippingBadgeText } from "@/src/lib/shipping-badge";
import { cn } from "@/src/lib/utils";
import { getListingImage } from "@/src/types/media";
import type { Product } from "@/types/globals";
import { discountPercent, productName } from "../helpers/template-data";
import { useProductTileActions } from "../helpers/use-product-tile-actions";

type Props = {
  product: Product;
  sizes: string;
  className?: string;
};

const compact = (count: number) =>
  new Intl.NumberFormat("en", { notation: "compact", maximumFractionDigits: 1 }).format(count);

/**
 * Product card of the v2 page-builder sections (Figma "Product Card", desktop
 * 220 / mobile 164): bordered card, square-ish cover image with the badge,
 * wishlist and add-to-cart on it, two-line name, rating, price row and the
 * express / delivery line. Used only by v2 templates; the shared ProductCard is
 * untouched.
 */
export function ProductTile({ product, sizes, className }: Props) {
  const locale = useLocale();
  const t = useTranslations("pageBuilder");
  const actions = useProductTileActions(product);

  const name = productName(product, locale);
  const href = `/products/${product.url_param}`;
  const discount = discountPercent(product);
  const badge = product.promo_badges?.[0]?.label;
  const badgeText = (badge?.[locale] || badge?.en || "").trim();
  const ratingCount = Number(product.rating_count) || 0;
  const eta = getShippingBadgeText(product.shipping_badge, locale);
  const express = !!product.is_express_fbn;

  return (
    <div
      className={cn(
        "group relative flex h-full flex-col gap-1.5 rounded-[12px] border border-[#e6e8ee] bg-white p-2 transition hover:border-brand-200 hover:shadow-e2 lg:gap-2 lg:p-2.5",
        className,
      )}
    >
      <div className="relative">
        <Link
          href={href}
          className="relative block h-[148px] overflow-hidden rounded-[8px] bg-gray-2 lg:h-[200px]"
        >
          <Image
            src={getImageURL(getListingImage(product))}
            alt={name}
            fill
            sizes={sizes}
            className="object-contain transition-transform duration-300 group-hover:scale-[1.03]"
          />
        </Link>
        {badgeText && (
          <span className="pointer-events-none absolute start-2 top-2 max-w-[calc(100%-52px)] truncate rounded-[6px] bg-yellow px-2 py-[3px] text-[11px] leading-4 font-semibold text-brand-900">
            {badgeText}
          </span>
        )}
        {!!product.is_sponsored && <AdBadge />}
        <button
          type="button"
          aria-label={t("addToWishlist")}
          aria-pressed={actions.isWishlisted}
          disabled={actions.isSavingWishlist}
          onClick={actions.toggleWishlist}
          className="absolute end-1.5 top-2 flex size-[30px] cursor-pointer items-center justify-center rounded-full bg-white text-[#16181e] shadow-e1 transition hover:text-orange"
        >
          {actions.isSavingWishlist ? (
            <Spinner />
          ) : (
            <Heart
              className={cn("size-4", actions.isWishlisted && "fill-red text-red")}
              aria-hidden
            />
          )}
        </button>
        <button
          type="button"
          aria-label={t("addToCart")}
          disabled={actions.isAddingToCart}
          onClick={actions.addToCart}
          className="absolute end-1.5 bottom-2 flex size-9 cursor-pointer items-center justify-center rounded-full bg-white text-brand-600 shadow-e2 transition hover:bg-brand-50"
        >
          {actions.isAddingToCart ? (
            <Spinner />
          ) : (
            <ShoppingCart className="size-5" aria-hidden />
          )}
          {actions.quantityInCart > 0 && (
            <span
              className="absolute -end-1 -top-1 flex min-w-4 items-center justify-center rounded-full bg-brand-600 px-1 text-[10px] font-semibold leading-4 text-white"
            >
              {actions.quantityInCart}
            </span>
          )}
        </button>
      </div>

      <Link href={href} className="flex min-w-0 flex-1 flex-col gap-1.5 lg:gap-2">
        <h3 className="line-clamp-2 h-10 text-[13px] leading-5 font-normal text-[#16181e]">
          {name}
        </h3>
        {ratingCount > 0 && (
          <p className="flex items-center gap-1 text-xs leading-[18px]">
            <Star className="size-3.5 shrink-0 fill-yellow text-yellow" aria-hidden />
            <span dir="ltr" className="font-semibold text-[#16181e]">
              {Number(product.rating_avg ?? 0).toFixed(1)}
            </span>
            <span dir="ltr" className="text-[#7e859b]">
              ({compact(ratingCount)})
            </span>
          </p>
        )}
        {/* currency · price · was-price · discount; one line, 24 high (Cairo 26) */}
        <p className="mt-auto flex items-center gap-1 overflow-hidden whitespace-nowrap text-[#16181e] lg:gap-1.5">
          <span className="shrink-0 text-xs leading-[18px]">
            <CurrencySymbol code={product.currency} imageClassName="h-3" />
          </span>
          <span
            dir="ltr"
            className="shrink-0 text-base leading-6 font-semibold lg:text-xl lg:leading-[1.2] lg:font-bold rtl:lg:leading-[1.3]"
          >
            {(Number(product.price) || 0).toLocaleString("en")}
          </span>
          {discount > 0 && (
            <>
              <span
                dir="ltr"
                className="shrink-0 text-xs leading-[1.35] text-[#7e859b] line-through rtl:leading-[1.5]"
              >
                {Number(product.compare_at_price).toLocaleString("en")}
              </span>
              <span className="shrink-0 text-xs leading-[18px] font-semibold text-orange max-lg:hidden">
                {t("percentOff", { percent: discount })}
              </span>
              <span
                dir="ltr"
                className="shrink-0 text-xs leading-[18px] font-semibold text-orange lg:hidden"
              >
                -{discount}%
              </span>
            </>
          )}
        </p>
        {(express || eta) && (
          <p className="flex h-5 min-w-0 items-center gap-1.5 text-xs leading-[18px] text-[#5b6275]">
            {express && (
              <span className="inline-flex shrink-0 items-center gap-0.5 rounded bg-yellow py-0.5 ps-1 pe-1.5 text-[11px] leading-4 font-semibold text-brand-900">
                <Zap className="size-2.5 fill-current" aria-hidden />
                {t("express")}
              </span>
            )}
            {eta && <span className="truncate">{eta}</span>}
          </p>
        )}
      </Link>

      {product.has_custom_attributes && (
        <CustomAttributesModal
          open={actions.askAttributes}
          attributes={product.custom_attributes ?? []}
          onClose={actions.closeAttributes}
          isSubmitting={actions.isAddingToCart}
          onSubmit={actions.submitAttributes}
        />
      )}
    </div>
  );
}
