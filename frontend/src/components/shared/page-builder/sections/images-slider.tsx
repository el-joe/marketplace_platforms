"use client";
import Image from "next/image";
import React from "react";
import { Navigation } from "swiper/modules";
import { Swiper, SwiperSlide } from "swiper/react";
import { cn } from "@/src/lib/utils";
import { SponsoredLink } from "@/src/components/shared/sponsored-link";
import { chunks } from "../helpers/chunks-arr";
import { Block } from "../types";
import SectionTitle from "./section-title";
import useLocale from "@/src/hooks/use-locale";
import { pickLocalized } from "../helpers/pick-localized";
import { sliderNavClass } from "./section-styles";

// Fixed tile height per size preset (used when the block has no aspect ratio).
// Fixed — not min/max — so every tile in the row is the same size.
const heights = {
  small: "h-[96px] md:h-[120px]",
  medium: "h-[120px] md:h-[140px]",
  large: "h-[160px] md:h-[200px]",
} as const;

const rounded = {
  rounded: "rounded-xl",
  square: "rounded-none",
  circle: "rounded-full",
} as const;

/** "4:3" / "4/3" → "4 / 3"; anything else → null. */
const toCssRatio = (value: unknown): string | null => {
  const match = String(value ?? "").match(/^\s*(\d+(?:\.\d+)?)\s*[:/]\s*(\d+(?:\.\d+)?)\s*$/);
  return match ? `${match[1]} / ${match[2]}` : null;
};

export const ImagesSlider = ({ data }: { data: Block }) => {
  const locale = useLocale();
  const chunksRows = chunks(data?.items || [], Number(data?.config?.rows) || 1);
  if (!data?.items?.length) return null;
  const ratio = toCssRatio(data?.config?.aspect_ratio);
  const sizePreset = ((data?.config?.size_preset as string) in heights
    ? data?.config?.size_preset
    : "medium") as keyof typeof heights;
  const shape = ((data?.config?.image_shape as string) in rounded
    ? data?.config?.image_shape
    : "rounded") as keyof typeof rounded;
  const showLabel = !!Number(data?.config?.show_label);
  const label = (item: NonNullable<Block["items"]>[number]) => {
    const title = (pickLocalized(item?.title, locale) || "").trim();
    // A link pasted into the title field ("/gaming") is not a caption.
    return /^(\/|https?:)/.test(title) ? "" : title;
  };
  return (
    <div>
      {(data?.config?.title_en || data?.config?.title_ar) && (
        <SectionTitle
          title={{
            en: data?.config?.title_en ?? "",
            ar: data?.config?.title_ar ?? "",
          }}
        />
      )}
      <Swiper
        modules={[Navigation]}
        navigation
        className={sliderNavClass}
        slidesPerView={Number(data?.config?.columns) / 3.3 || "auto"}
        spaceBetween={16}
        breakpoints={{
          520: {
            slidesPerView: Number(data?.config?.columns) / 2 || "auto",
          },
          768: {
            slidesPerView: Number(data?.config?.columns) / 1.3 || "auto",
          },
          1024: {
            slidesPerView: Number(data?.config?.columns) || "auto",
          },
        }}
      >
        {chunksRows.map((row, rowIndex) => (
          <SwiperSlide key={rowIndex} className="h-auto! flex! flex-col! gap-4">
            {row.map((i, itemIndex) => (
              <SponsoredLink
                href={i?.link_url || "#"}
                isExternal={i?.is_external}
                ad={i?.ad}
                isPaid={i?.is_paid}
                key={i?.id ?? `${rowIndex}-${itemIndex}`}
                className="group mb-2 block"
              >
                <span
                  className={cn(
                    "relative block w-full overflow-hidden bg-gray-2 ring-1 ring-border-color transition-shadow duration-200 group-hover:shadow-e2",
                    !ratio && heights[sizePreset],
                    rounded[shape],
                  )}
                  style={ratio ? { aspectRatio: ratio } : undefined}
                >
                  {/* contain (never fill/cover): tiles of different shapes are
                      letter-boxed on a neutral background instead of being
                      stretched or cropped. */}
                  <Image
                    src={
                      pickLocalized(i.image_url, locale) ||
                      "/images/no-image-available-icon.jpg"
                    }
                    alt={label(i)}
                    fill
                    // Slides are only ~1/columns of the viewport wide.
                    sizes="(min-width: 1024px) 25vw, (min-width: 768px) 33vw, 50vw"
                    className={cn(
                      "object-contain",
                      shape === "circle" && "p-[12%]",
                    )}
                  />
                </span>
                {showLabel && !!label(i) && (
                  <span className="mt-2 line-clamp-2 block text-center text-xs font-semibold text-light md:text-sm">
                    {label(i)}
                  </span>
                )}
              </SponsoredLink>
            ))}
          </SwiperSlide>
        ))}
      </Swiper>
    </div>
  );
};
