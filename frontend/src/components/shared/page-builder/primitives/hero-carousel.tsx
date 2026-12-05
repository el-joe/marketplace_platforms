"use client";
import { ChevronLeft, ChevronRight } from "lucide-react";
import { useTranslations } from "next-intl";
import { Autoplay } from "swiper/modules";
import { Swiper, SwiperSlide } from "swiper/react";
import { cn } from "@/src/lib/utils";
import { isLightColor, safeHex } from "../helpers/color";
import type { HeroSlideData } from "../helpers/template-data";
import { useHeroSlider } from "../helpers/use-hero-slider";
import { ArtImage } from "./art-image";
import { captionAlignment } from "./media-tile";
import { TileLink } from "./tile-link";

type Props = {
  blockId: string;
  slides: HeroSlideData[];
  loop?: boolean;
  autoplaySeconds?: number;
  showArrows?: boolean;
  showDots?: boolean;
  /** First section of the page: the first slide is fetched with high priority. */
  priority?: boolean;
  /**
   * `full`: container-wide hero (44px title). `side`: the 2/3 hero next to a
   * banner or tiles (32px title, always scrimmed). `tall`: the hero behind the
   * overlapping cards (caption pinned to the top).
   */
  variant: "full" | "side" | "tall";
  /** Height / aspect of a slide per breakpoint. */
  slideClassName: string;
  /** Phones: show a sliver of the next slide. */
  peek?: boolean;
  sizes: string;
  dotsClassName?: string;
  /** Vertical position of the arrows (default: centred on the slide). */
  arrowClassName?: string;
};

const ARROW =
  "absolute z-10 hidden size-10 -translate-y-1/2 items-center justify-center rounded-full bg-white text-primary shadow-e2 transition hover:bg-brand-50 md:flex";

/** Caption box per variant (phones: always top-start, 20 inset, 8 gap). */
const CAPTION = {
  full: "md:justify-center md:px-16 md:py-8",
  side: "md:justify-center md:py-8 md:ps-14 md:pe-16",
  tall: "md:justify-start md:px-16 md:pt-9",
} as const;

/** Phones: Display 28/36 bold. Desktop: Hero 44 / 1.1 or Title XL 32 / 1.15 (Cairo needs more leading). */
const TITLE = {
  full: "md:max-w-[520px] md:text-4xl xl:text-[44px] md:ltr:leading-[1.1] md:rtl:leading-[1.25]",
  side: "md:max-w-[330px] md:text-[28px] xl:text-[32px] md:ltr:leading-[1.15] md:rtl:leading-[1.3]",
  tall: "md:max-w-[520px] md:text-4xl xl:text-[44px] md:ltr:leading-[1.1] md:rtl:leading-[1.25]",
} as const;

const SUBTITLE = {
  full: "max-w-[520px] text-base leading-6 font-semibold",
  side: "max-w-[330px] text-sm leading-[22px]",
  tall: "max-w-[520px] text-base leading-6 font-semibold",
} as const;

const ALIGN = {
  start: "items-start text-start",
  center: "items-center text-center",
  end: "items-end text-end",
} as const;

/** Hero slider of the v2 hero templates (Swiper; one slide per view, peek carousel on phones). */
export function HeroCarousel({
  blockId,
  slides,
  loop = true,
  autoplaySeconds = 0,
  showArrows = true,
  showDots = true,
  priority,
  variant,
  slideClassName,
  peek,
  sizes,
  dotsClassName,
  arrowClassName = "top-1/2",
}: Props) {
  const t = useTranslations("pageBuilder");
  const count = slides.length;
  const looping = loop && count > 1;
  const { renderedSlides, activeIndex, onSwiper, onSlideChange, goTo } =
    useHeroSlider(slides, looping);

  if (count === 0) return null;

  return (
    <div className="relative h-full">
      <Swiper
        modules={[Autoplay]}
        loop={looping}
        speed={600}
        autoplay={
          autoplaySeconds > 0 && count > 1
            ? { delay: autoplaySeconds * 1000, disableOnInteraction: false }
            : false
        }
        onSwiper={onSwiper}
        onSlideChange={onSlideChange}
        slidesPerView="auto"
        spaceBetween={peek ? 8 : 16}
        className="h-full"
      >
        {renderedSlides.map(({ slide, index, copy }) => {
          const color = safeHex(slide.textColor);
          const lightText = color ? isLightColor(color) : true;
          const { horizontal } = captionAlignment(slide.textPosition);
          // The 2/3 hero crops its 3:1 artwork, so its text side is always scrimmed
          // (desktop only: phones use the square artwork with an empty top half).
          const scrim =
            variant === "side" ? Math.max(slide.overlay, 0.4) : slide.overlay;
          const hasCaption = !!(
            slide.title ||
            slide.subtitle ||
            slide.cta ||
            slide.badge
          );
          const tone = lightText ? "0,0,0" : "255,255,255";
          return (
            <SwiperSlide
              key={`${slide.id}-${copy}`}
              className={cn(
                "h-auto! w-full!",
                peek && count > 1 && "max-md:w-[calc(100%-32px)]!",
              )}
            >
              <TileLink
                blockId={blockId}
                href={slide.href}
                isExternal={slide.isExternal}
                isPaid={slide.isPaid}
                ad={slide.ad}
                newTab={slide.newTab}
                className={cn(
                  "block overflow-hidden rounded-[16px] bg-gray-2",
                  slideClassName,
                )}
              >
                <ArtImage
                  desktop={slide.desktop}
                  mobile={slide.mobile}
                  alt={hasCaption ? "" : slide.title}
                  sizes={sizes}
                  priority={priority && index === 0 && copy === 0}
                  className={cn(
                    "object-contain max-md:object-bottom md:object-[right_center] md:rtl:object-[left_center]",
                    variant === "tall" &&
                      "md:object-[right_20%] md:rtl:object-[left_20%]",
                  )}
                />
                {hasCaption && slide.overlay > 0 && (
                  // phones: text sits on top, so the scrim runs top-down
                  <span
                    aria-hidden
                    className="pointer-events-none absolute inset-0 md:hidden"
                    style={{
                      background: `linear-gradient(to bottom, rgba(${tone},${slide.overlay}), rgba(${tone},0) 60%)`,
                    }}
                  />
                )}
                {hasCaption && scrim > 0 && (
                  <span
                    aria-hidden
                    className={cn(
                      "pointer-events-none absolute inset-0 hidden md:block",
                      horizontal === "center"
                        ? "bg-(--pb-scrim)"
                        : "from-(--pb-scrim) to-transparent to-60%",
                      horizontal === "start" &&
                        "bg-linear-to-r rtl:bg-linear-to-l",
                      horizontal === "end" &&
                        "bg-linear-to-l rtl:bg-linear-to-r",
                    )}
                    style={
                      {
                        "--pb-scrim": `rgba(${tone},${horizontal === "center" ? scrim * 0.6 : scrim})`,
                      } as React.CSSProperties
                    }
                  />
                )}
                {hasCaption && (
                  <span
                    className={cn(
                      "absolute inset-0 flex flex-col justify-start gap-2 p-5 md:gap-3.5",
                      CAPTION[variant],
                      ALIGN[horizontal],
                    )}
                    style={{ color: color ?? "#ffffff" }}
                  >
                    {slide.badge && (
                      <span
                        className={cn(
                          "max-w-full shrink-0 truncate rounded-[6px] px-2.5 py-1 text-xs leading-[18px] font-semibold",
                          lightText
                            ? "bg-yellow text-brand-900"
                            : "bg-brand-800 text-white",
                        )}
                      >
                        {slide.badge}
                      </span>
                    )}
                    {slide.title && (
                      <span
                        className={cn(
                          "line-clamp-2 max-w-full text-[28px] leading-9 font-bold md:line-clamp-3 md:font-extrabold",
                          TITLE[variant],
                        )}
                      >
                        {slide.title}
                      </span>
                    )}
                    {slide.subtitle && (
                      <span
                        className={cn(
                          "line-clamp-2 max-md:hidden",
                          SUBTITLE[variant],
                        )}
                      >
                        {slide.subtitle}
                      </span>
                    )}
                    {slide.cta && (
                      <span
                        className={cn(
                          "w-fit shrink-0 rounded-full px-4 py-2 text-sm leading-[22px] font-semibold md:px-6 md:py-3 md:text-base md:leading-6",
                          lightText
                            ? "bg-yellow text-brand-900"
                            : "bg-brand-900 text-white",
                        )}
                      >
                        {slide.cta}
                      </span>
                    )}
                  </span>
                )}
              </TileLink>
            </SwiperSlide>
          );
        })}
      </Swiper>

      {showArrows && count > 1 && (
        <>
          <button
            type="button"
            aria-label={t("previous")}
            onClick={() => goTo((activeIndex - 1 + count) % count)}
            className={cn(ARROW, "start-3", arrowClassName)}
          >
            <ChevronLeft className="size-5 rtl:rotate-180" aria-hidden />
          </button>
          <button
            type="button"
            aria-label={t("next")}
            onClick={() => goTo((activeIndex + 1) % count)}
            className={cn(ARROW, "end-3", arrowClassName)}
          >
            <ChevronRight className="size-5 rtl:rotate-180" aria-hidden />
          </button>
        </>
      )}

      {showDots && count > 1 && (
        <div
          className={cn(
            "pointer-events-none absolute inset-x-0 bottom-2 z-10 flex justify-center",
            // peek carousel: the dots stay centred on the active slide
            peek && "max-md:pe-8",
            dotsClassName,
          )}
        >
          <div className="pointer-events-auto flex items-center gap-1.5 rounded-full bg-white px-2.5 py-1.5">
            {slides.map((slide, index) => (
              <button
                key={slide.id}
                type="button"
                aria-label={t("goToSlide", { number: index + 1 })}
                aria-current={index === activeIndex}
                onClick={() => goTo(index)}
                className={cn(
                  "h-1.5 cursor-pointer rounded-full transition-all duration-300",
                  index === activeIndex
                    ? "w-[18px] bg-brand-600"
                    : "w-1.5 bg-[#d3d6df]",
                )}
              >
                <span className="sr-only">{index + 1}</span>
              </button>
            ))}
          </div>
        </div>
      )}
    </div>
  );
}
