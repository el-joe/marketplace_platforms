"use client";
import Image from "next/image";
import React from "react";
import { Block } from "../types";
import useLocale from "@/src/hooks/use-locale";
import { SponsoredLink } from "@/src/components/shared/sponsored-link";
import { cn } from "@/src/lib/utils";
import { deviceVisibilityClass } from "@/src/helpers/placement-banner-images";
import SlideCaption from "./slide-caption";
import { pickLocalized } from "../helpers/pick-localized";

/**
 * Page-builder `full_banner` block (an admin Banner picked in the page builder).
 *
 * The API already resolves the locale × device fallbacks and the banner's device
 * targeting: a device the banner targets always has an image (desktop falls back to
 * mobile and vice versa), a device it does not target is null. Desktop/mobile are
 * switched with CSS (md = 768px), never user-agent sniffing, so the same cached HTML
 * is right on every device. Images keep their natural ratio — never stretched/cropped.
 */
export const Banner = ({ data }: { data: Block }) => {
  const locale = useLocale();
  const banner = data.banner;
  if (!banner) return null;

  const desktop = pickLocalized(banner.image_url, locale) || null;
  const mobile =
    pickLocalized(banner.mobile_image_url, locale) || null;
  const visibility = deviceVisibilityClass({ desktop, mobile });
  if (visibility === null) return null;

  const title =
    banner.title?.[locale] ||
    banner.alt_text?.[locale] ||
    banner.title?.en ||
    banner.alt_text?.en ||
    "";
  // Visible text only from the admin's title/subtitle/CTA fields (never the
  // internal banner name, which is just the alt-text fallback).
  const captionTitle = pickLocalized(banner.title, locale) || "";
  const subtitle = pickLocalized(banner.subtitle, locale) || "";
  const ctaLabel = pickLocalized(banner.cta_label, locale) || "";

  return (
    <SponsoredLink
      href={banner.link_url || "#"}
      isExternal={banner.is_external}
      ad={banner.ad}
      isPaid={banner.is_paid}
      className={cn("block overflow-hidden rounded-xl bg-gray-2 lg:rounded-2xl", visibility)}
    >
      {desktop && (
        <Image
          src={desktop}
          alt={title}
          width={2400}
          height={600}
          sizes="100vw"
          className={cn("h-auto w-full object-contain", mobile ? "hidden md:block" : "block")}
        />
      )}
      {mobile && (
        <Image
          src={mobile}
          alt={title}
          width={750}
          height={375}
          sizes="100vw"
          className={cn("h-auto w-full object-contain", desktop ? "md:hidden" : "block")}
        />
      )}
      {(captionTitle || subtitle) && (
        <SlideCaption
          title={captionTitle}
          subtitle={subtitle}
          ctaLabel={ctaLabel}
          position="left"
        />
      )}
    </SponsoredLink>
  );
};
