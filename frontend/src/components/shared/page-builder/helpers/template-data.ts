import type { Product } from "@/types/globals";
import type {
  Banner,
  Block,
  PageBuilderSection,
  PaidAdMeta,
  Slide,
} from "../types";
import type { PbLocale, PbTranslate } from "../templates/types";
import { pickLocalized } from "./pick-localized";

/** One image tile, already resolved for the visitor's language. */
export interface TileData {
  key: string;
  image: string;
  /** Mobile artwork; empty when the desktop image is used on every device. */
  mobileImage: string;
  alt: string;
  title: string;
  subtitle: string;
  badge: string;
  cta: string;
  href: string | null;
  newTab: boolean;
  /** False when the admin switched the text overlay off for this tile. */
  showCaption: boolean;
  textColor: string | null;
  textPosition: string | null;
  isPaid: boolean;
  isExternal: boolean;
  ad: PaidAdMeta | null;
}

export interface HeadingData {
  title: string;
  subtitle: string;
  ctaLabel: string;
  ctaHref: string | null;
}

/** The hydrated block of a slot, or null when the slot is hidden / missing. */
export function slotOf(section: PageBuilderSection, key: string): Block | null {
  return section.slots?.[key] ?? null;
}

/** A link pasted into a title field ("/gaming") is not a caption. */
const cleanLabel = (value: string) => {
  const text = value.trim();
  return /^(\/|https?:)/.test(text) ? "" : text;
};

/** Tiles of an `ad_images_*` / `image_slider` block that have an image, in order. */
export function mediaTiles(block: Block | null, locale: PbLocale): TileData[] {
  const items = block?.items?.length ? block.items : (block?.images ?? []);
  return items.flatMap((item, index) => {
    const image =
      pickLocalized(item?.url, locale) || pickLocalized(item?.image_url, locale);
    if (!image) return [];
    const title = cleanLabel(pickLocalized(item.title, locale));
    const mobile = pickLocalized(item.mobile_url, locale);
    return [
      {
        key: item.id ?? `${block?.id}-${index}`,
        image,
        mobileImage: mobile && mobile !== image ? mobile : "",
        alt: pickLocalized(item.alt_text, locale) || title,
        title,
        subtitle: pickLocalized(item.subtitle, locale),
        badge: pickLocalized(item.badge, locale),
        cta: pickLocalized(item.cta_label, locale),
        href: item.link_url || null,
        newTab: !!item.link_open_new_tab,
        showCaption: item.show_title_overlay !== false,
        textColor: item.text_color ?? null,
        textPosition: item.text_position ?? null,
        isPaid: !!item.is_paid,
        isExternal: !!item.is_external,
        ad: item.ad ?? null,
      },
    ];
  });
}

/** Tiles of a `promo_tiles` block (title + optional badge line + image) that have an image. */
export function promoTiles(block: Block | null, locale: PbLocale): TileData[] {
  return (block?.tiles ?? []).flatMap((tile, index) => {
    const image = pickLocalized(tile?.image_url, locale);
    if (!image) return [];
    const title = pickLocalized(tile.label, locale);
    return [
      {
        key: `${block?.id}-${index}`,
        image,
        mobileImage: "",
        alt: title,
        title,
        subtitle: pickLocalized(tile.badge, locale),
        badge: "",
        cta: pickLocalized(tile.cta_label, locale),
        href: tile.link_url || null,
        newTab: false,
        showCaption: true,
        textColor: null,
        textPosition: null,
        isPaid: !!tile.is_paid,
        isExternal: !!tile.is_external,
        ad: tile.ad ?? null,
      },
    ];
  });
}

/** The Banners-module banner of a `full_banner` block as a tile (null when it has no image). */
export function bannerTile(block: Block | null, locale: PbLocale): TileData | null {
  const banner: Banner | undefined = block?.banner;
  if (!banner) return null;
  const desktop = pickLocalized(banner.image_url, locale);
  const mobile = pickLocalized(banner.mobile_image_url, locale);
  const image = desktop || mobile;
  if (!image) return null;
  const title = pickLocalized(banner.title, locale);
  return {
    key: block!.id,
    image,
    mobileImage: mobile && mobile !== image ? mobile : "",
    alt: pickLocalized(banner.alt_text, locale) || title,
    title,
    subtitle: pickLocalized(banner.subtitle, locale),
    badge: pickLocalized(banner.badge, locale),
    cta: pickLocalized(banner.cta_label, locale),
    href: banner.link_url || null,
    newTab: false,
    showCaption: true,
    textColor: banner.text_color ?? null,
    textPosition: banner.text_position ?? null,
    isPaid: !!banner.is_paid,
    isExternal: !!banner.is_external,
    ad: banner.ad ?? null,
  };
}

/** One hero slide, resolved for the visitor's language (plain data: crosses the client boundary). */
export interface HeroSlideData {
  id: string;
  desktop: string;
  mobile: string;
  title: string;
  subtitle: string;
  /** Eyebrow chip above the title. */
  badge: string;
  cta: string;
  href: string | null;
  newTab: boolean;
  textColor: string | null;
  textPosition: string | null;
  overlay: number;
  isPaid: boolean;
  isExternal: boolean;
  ad: PaidAdMeta | null;
}

/** Slides of a `hero_slider` block that have an image for at least one device. */
export function heroSlides(block: Block | null, locale: PbLocale): HeroSlideData[] {
  return (block?.slides ?? []).flatMap((slide: Slide) => {
    const desktop = pickLocalized(slide?.desktop_url, locale);
    const mobile = pickLocalized(slide?.mobile_url, locale);
    if (!desktop && !mobile) return [];
    return [
      {
        id: slide.id,
        desktop: desktop || mobile,
        mobile: mobile && desktop && mobile !== desktop ? mobile : "",
        title: pickLocalized(slide.title, locale),
        subtitle: pickLocalized(slide.subtitle, locale),
        badge: pickLocalized(slide.badge, locale),
        cta: pickLocalized(slide.cta_label, locale),
        href: slide.cta_url || null,
        newTab: !!slide.cta_open_new_tab,
        textColor: slide.text_color || null,
        textPosition: slide.text_position || null,
        overlay: Math.min(0.8, Math.max(0, Number(slide.overlay_opacity) || 0)),
        isPaid: !!slide.is_paid,
        isExternal: !!slide.is_external,
        ad: slide.ad ?? null,
      },
    ];
  });
}

/**
 * Heading of a section: the section settings first, then the block's own title
 * (rows converted from v1 keep it there) and its "view all" target.
 */
export function sectionHeading(
  section: PageBuilderSection,
  locale: PbLocale,
  t: PbTranslate,
  block?: Block | null,
): HeadingData {
  const settings = section.settings ?? {};
  const title =
    pickLocalized(settings.title, locale) ||
    pickLocalized(block?.title, locale) ||
    pickLocalized(
      { en: block?.config?.title_en, ar: block?.config?.title_ar },
      locale,
    );
  const ctaHref =
    settings.cta?.url || block?.view_all_url || block?.config?.view_all_url || null;
  return {
    title,
    subtitle: pickLocalized(settings.subtitle, locale),
    ctaLabel: pickLocalized(settings.cta?.label, locale) || t("viewAll"),
    ctaHref,
  };
}

export const productName = (product: Product, locale: PbLocale) =>
  (locale === "ar"
    ? product.name_ar || product.name_en
    : product.name_en || product.name_ar) ?? "";

/** Whole-percent discount of a product card (0 when there is no higher was-price). */
export function discountPercent(product: Product): number {
  const price = Number(product.price);
  const was = Number(product.compare_at_price);
  if (!price || !was || was <= price) return 0;
  return Math.round(((was - price) / was) * 100);
}

/** End of a countdown / deal block: the API's ISO date first, then the older keys. */
export const blockEndsAt = (block: Block | null | undefined): Date | null =>
  parseEndsAt(block?.ends_at_iso ?? block?.ends_at ?? block?.config?.ends_at);

/** Naive "2026-12-09 18:08:02" timestamps from block configs are UTC. */
export function parseEndsAt(value: string | Date | null | undefined): Date | null {
  if (!value) return null;
  if (value instanceof Date) return Number.isNaN(value.getTime()) ? null : value;
  const text = String(value).trim();
  const iso = /[zZ]|[+-]\d{2}:?\d{2}$/.test(text) ? text : `${text.replace(" ", "T")}Z`;
  const date = new Date(iso);
  return Number.isNaN(date.getTime()) ? null : date;
}

/** Admin switch stored as 1/0/true/false/"1"; `fallback` when the key is absent. */
export const flag = (value: unknown, fallback: boolean) =>
  value === undefined || value === null || value === ""
    ? fallback
    : value === true || value === 1 || value === "1" || value === "true";

/** Behaviour switches of a `hero_slider` block. */
export function heroOptions(block: Block | null) {
  const config = block?.config ?? {};
  return {
    loop: flag(config.loop, true),
    autoplaySeconds: Math.max(0, Number(config.autoplay_seconds) || 0),
    showArrows: flag(config.show_arrows, true),
    showDots: flag(config.show_dots, true),
  };
}

/** True while `date` is still ahead (kept here so templates stay free of clock reads). */
export const isUpcoming = (date: Date | null): date is Date =>
  !!date && date.getTime() > Date.now();
