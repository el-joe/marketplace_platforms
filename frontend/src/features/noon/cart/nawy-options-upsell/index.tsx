"use client";
import { Swiper, SwiperSlide } from "swiper/react";
import { Navigation } from "swiper/modules";
import { useTranslations } from "next-intl";
import ProductCard from "@/src/components/shared/product-card";
import useLocale from "@/src/hooks/use-locale";
import { cn } from "@/src/lib/utils";
import { useNawyOptionsUpsell } from "./helpers/use-nawy-options-upsell";
import { BOLT } from "./helpers/constants";

type Props = {
  /** "sheet" = compact variant inside the added-to-cart sheet. */
  variant?: "cart" | "sheet";
  className?: string;
};

/**
 * M1-01: "Complete your order with Nawy Options" — the admin-picked Nawy listings, shown
 * whenever the cart has items (mobile and desktop). Each card's + button adds it to the cart
 * through the normal cart API; the strip refreshes and the added product leaves it.
 */
export default function NawyOptionsUpsell({ variant = "cart", className }: Props) {
  const { section } = useNawyOptionsUpsell();
  const locale = useLocale();
  const t = useTranslations("nawyOptions");

  if (!section || section.listings.length === 0) return null;

  const title = section.title?.[locale] || section.title?.en || "";
  const subtitle = section.subtitle?.[locale] || section.subtitle?.en || "";

  return (
    <section
      aria-label={title}
      className={cn(
        "rounded-[16px] bg-white border-2 border-main/30 px-3 pb-3 lg:px-4 lg:pb-4",
        variant === "sheet" && "rounded-xl px-0 border-0",
        className,
      )}
    >
      <div className="flex items-start gap-2 my-3 lg:my-4">
        <span className="shrink-0 rounded-full bg-main px-2 py-0.5 text-[11px] font-bold text-white">
          {BOLT} {t("label")}
        </span>
        <div className="min-w-0">
          <h2
            className={cn(
              "font-bold leading-tight",
              variant === "sheet" ? "text-sm" : "text-base md:text-lg xl:text-xl",
            )}
          >
            {title}
          </h2>
          {subtitle && <p className="text-xs text-gray mt-0.5">{subtitle}</p>}
        </div>
      </div>
      <Swiper
        modules={[Navigation]}
        navigation={variant === "cart"}
        slidesPerView="auto"
        spaceBetween={8}
        dir={locale === "ar" ? "rtl" : "ltr"}
        key={locale}
        breakpoints={{ 768: { spaceBetween: 12 }, 1024: { spaceBetween: 18 } }}
      >
        {section.listings.map((product) => (
          <SwiperSlide
            key={product.listing_id}
            // Same slide sizing as CarouselProducts: the ProductCard sets its own width.
            className="w-fit! h-auto!"
          >
            <div className="relative h-full w-fit">
              {product.upsell_badge && (
                <span className="absolute top-1 inset-s-1 z-20 rounded bg-main px-1.5 py-0.5 text-[10px] font-bold text-white">
                  {product.upsell_badge[locale] || product.upsell_badge.en}
                </span>
              )}
              <ProductCard productData={product} />
            </div>
          </SwiperSlide>
        ))}
      </Swiper>
    </section>
  );
}
