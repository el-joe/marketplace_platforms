"use client";
import React from "react";
import { Block } from "../types";
import { Swiper, SwiperSlide } from "swiper/react";
import { Autoplay, Navigation } from "swiper/modules";
import useLocale from "@/src/hooks/use-locale";
import { useTranslations } from "next-intl";
import { Link } from "@/i18n/navigation";
import Image from "next/image";
import { SponsoredLink } from "@/src/components/shared/sponsored-link";
import { useSlideRatio } from "../helpers/use-slide-ratio";
import { useHeroSlider } from "../helpers/use-hero-slider";
import { cn } from "@/src/lib/utils";
import SlideCaption from "./slide-caption";
import { pickLocalized } from "../helpers/pick-localized";
import { sliderNavClass } from "./section-styles";

type Props = {
  data: Block;
};

export default function HeroSlider({ data }: Props) {
  const locale = useLocale();
  const t = useTranslations("pageBuilder");
  const { ratio, onFirstSlideLoad } = useSlideRatio();
  const { renderedSlides, activeIndex, onSwiper, onSlideChange, goTo } =
    useHeroSlider(data?.slides ?? [], !!data?.config?.loop);
  const realSlidesCount = data?.slides?.length ?? 0;

  if (data?.config?.is_announcement) {
    const slide = data?.slides?.[0];
    if (!slide) return null;

    const imageUrl =
      pickLocalized(slide.desktop_url, locale) ||
      pickLocalized(slide.mobile_url, locale);
    if (!imageUrl) return null;

    const inner = (
      <div className="relative w-full h-12 md:h-14">
        <Image
          src={imageUrl || "/images/no-image-available-icon.jpg"}
          alt={t("announcement")}
          fill
          className="object-cover object-center"
          sizes="100vw"
          priority
        />
      </div>
    );

    return (
      <div className="w-full">
        {slide.cta_url ? (
          <Link href={slide.cta_url} className="block w-full">
            {inner}
          </Link>
        ) : (
          inner
        )}
      </div>
    );
  }

  // No active slides: render nothing instead of an empty slider box.
  if (realSlidesCount === 0) return null;

  return (
    <div className="relative flex-1 h-full">
      <Swiper
        modules={[Navigation, Autoplay]}
        style={{ "--slide-ratio": ratio } as React.CSSProperties}
        navigation={!!data?.config?.show_arrows}
        autoplay={{ delay: Number(data?.config?.autoplay_seconds) * 1000 }}
        loop={!!data?.config?.loop && realSlidesCount > 1}
        speed={800}
        onSwiper={onSwiper}
        onSlideChange={onSlideChange}
        // Mobile: noon-style card carousel — the active banner is centered with
        // the neighbours peeking on both sides. Desktop keeps the full-width banner.
        className={cn("pt-3! pb-2! md:py-0! h-full md:max-h-100 swiper-hidden-navigation", sliderNavClass)}
        centeredSlides
        spaceBetween={12}
        slidesPerView={1.22}
        breakpoints={{
          768: { spaceBetween: 0, slidesPerView: 1, centeredSlides: false },
        }}
      >
      {renderedSlides.map(({ slide: banner, index, copy }) => {
        const desktopUrl =
          pickLocalized(banner?.desktop_url, locale);
        const mobileUrl =
          pickLocalized(banner?.mobile_url, locale);
        const alt = pickLocalized(banner?.title, locale) || "";
        const subtitle =
          pickLocalized(banner?.subtitle, locale) || "";
        const ctaLabel =
          pickLocalized(banner?.cta_label, locale) || "";
        return (
          <SwiperSlide key={`${banner.id}-${copy}`} className="h-auto! md:max-h-100">
            <SponsoredLink
              href={banner?.cta_url || "#"}
              isExternal={banner.is_external}
              ad={banner.ad}
              isPaid={banner.is_paid}
              className="h-full overflow-hidden rounded-2xl bg-gray-2 shadow-e2 aspect-(--slide-ratio) md:aspect-auto md:rounded-2xl md:bg-transparent md:shadow-none"
            >
              {/* Mobile only: a blurred copy fills the card behind the banner, so a
                  banner whose shape differs from the card is never stretched or cropped. */}
              <Image
                src={mobileUrl || desktopUrl || "/images/no-image-available-icon.jpg"}
                alt=""
                aria-hidden
                fill
                sizes="40px"
                className="object-cover scale-110 blur-xl opacity-70 md:hidden"
              />
              <picture>
                <source
                  media="(min-width: 768px)"
                  srcSet={
                    desktopUrl ||
                    mobileUrl ||
                    "/images/no-image-available-icon.jpg"
                  }
                />
                <source
                  media="(max-width: 767px)"
                  srcSet={
                    mobileUrl ||
                    desktopUrl ||
                    "/images/no-image-available-icon.jpg"
                  }
                />
                <Image
                  src={
                    desktopUrl ||
                    mobileUrl ||
                    "/images/no-image-available-icon.jpg"
                  }
                  alt={alt}
                  onLoad={index === 0 && copy === 0 ? onFirstSlideLoad : undefined}
                  priority={index === 0 && copy === 0}
                  // Mobile: contain inside the rounded card. Desktop: natural
                  // ratio (h-auto), capped at 400px and contained, so the whole
                  // banner stays visible without being stretched or cropped.
                  className="absolute inset-0 w-full h-full object-contain md:static md:h-auto md:max-h-100"
                  width={2400}
                  height={400}
                />
              </picture>
              {(alt || subtitle) && (
                <SlideCaption
                  title={alt}
                  subtitle={subtitle}
                  ctaLabel={ctaLabel}
                  color={banner.text_color}
                  position={banner.text_position}
                  overlayOpacity={banner.overlay_opacity}
                />
              )}
            </SponsoredLink>
          </SwiperSlide>
        );
      })}
      </Swiper>
      {!!data?.config?.show_dots && realSlidesCount > 1 && (
        <div className="flex justify-center items-center gap-1.5 pb-2 md:pb-0 md:absolute md:bottom-3 md:start-1/2 md:z-10 md:w-fit md:-translate-x-1/2 md:rounded-full md:bg-white/85 md:px-2.5 md:py-1.5 md:shadow-e1 md:backdrop-blur-sm rtl:md:translate-x-1/2">
          {Array.from({ length: realSlidesCount }).map((_, index) => (
            <button
              key={index}
              type="button"
              aria-label={t("goToSlide", { number: index + 1 })}
              onClick={() => goTo(index)}
              className={cn(
                "h-1.5 rounded-full transition-all duration-300 cursor-pointer",
                index === activeIndex
                  ? "w-4.5 bg-brand-600 md:w-6"
                  : "w-1.5 bg-border-color hover:bg-brand-200",
              )}
            />
          ))}
        </div>
      )}
    </div>
  );
}
