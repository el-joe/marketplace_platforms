"use client";
import React from "react";
import { Block } from "../types";
import Image from "next/image";
import useLocale from "@/src/hooks/use-locale";
import { SponsoredLink } from "@/src/components/shared/sponsored-link";
import { pickLocalized } from "../helpers/pick-localized";
import { cn } from "@/src/lib/utils";
import { sectionHeadingClass } from "./section-styles";

export default function ImagesGrid({ data }: { data: Block }) {
  const locale = useLocale();
  const isPromoTiles = data?.block_type === "promo_tiles";
  const gridCols = Number(data?.config?.grid_cols) || 2;
  const items = data.items ?? data.images;

  // No tiles / images configured: hide the block instead of a bare heading.
  if (!(isPromoTiles ? data.tiles?.length : items?.length)) return null;
  return (
    <div
      className={cn(
        "flex-1",
        data?.background_color ? "rounded-2xl p-3 lg:p-5" : "py-1",
      )}
      style={{ backgroundColor: data?.background_color as string }}
    >
      {!!(data?.config?.title_en || data?.config?.title_ar) && (
        <h3 className={cn("mb-3 lg:mb-4", sectionHeadingClass)}>
          {locale === "ar"
            ? data?.config?.title_ar || data?.config?.title_en
            : data?.config?.title_en || data?.config?.title_ar}
        </h3>
      )}
      <div className="flex gap-4 flex-wrap">
        {isPromoTiles
          ? data.tiles?.map((item, i) => {
              const imgSrc =
                pickLocalized(item?.image_url, locale) ||
                "/images/no-image-available-icon.jpg";

              return (
                <SponsoredLink
                  href={item?.link_url || ""}
                  isExternal={item?.is_external}
                  ad={item?.ad}
                  isPaid={item?.is_paid}
                  className="h-30 overflow-hidden rounded-xl bg-gray-2 transition-shadow duration-200 hover:shadow-e2 lg:h-40 lg:rounded-2xl xl:h-50 2xl:h-65"
                  style={{
                    width:
                      gridCols > 1
                        ? `calc(100%/${gridCols} - (1rem / ${gridCols}))`
                        : "100%",
                  }}
                  key={i}
                >
                  <Image
                    src={imgSrc}
                    alt={locale === "ar" ? item?.label?.ar || "" : item?.label?.en || ""}
                    width={1200}
                    height={800}
                    sizes="(min-width: 1024px) 50vw, 100vw"
                    className="w-full h-full object-fill"
                  />
                </SponsoredLink>
              );
            })
          : items?.map((item, i) => (
              <SponsoredLink
                href={item?.link_url || ""}
                isExternal={item?.is_external}
                ad={item?.ad}
                isPaid={item?.is_paid}
                className="h-30 overflow-hidden rounded-xl bg-gray-2 transition-shadow duration-200 hover:shadow-e2 lg:h-40 lg:rounded-2xl xl:h-50 2xl:h-65"
                style={{
                  width:
                    gridCols > 1
                      ? `calc(100%/${gridCols} - (1rem / ${gridCols}))`
                      : "100%",
                }}
                key={i}
              >
                <Image
                  src={pickLocalized(item?.url, locale) || "/images/no-image-available-icon.jpg"}
                  alt={locale === "ar" ? item?.alt_text?.ar || "" : item?.alt_text?.en || ""}
                  width={1200}
                  height={800}
                  sizes="(min-width: 1024px) 50vw, 100vw"
                  className="w-full h-full object-fill"
                />
              </SponsoredLink>
            ))}
      </div>
    </div>
  );
}
