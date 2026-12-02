import {
  deviceVisibilityClass,
  placementBannerImages,
} from "@/src/helpers/placement-banner-images";
import { cn } from "@/src/lib/utils";
import type { PlacementBanner as PlacementBannerData } from "@/src/types/placement-banner";
import type { TileData } from "../helpers/template-data";
import { sectionHeading, slotOf } from "../helpers/template-data";
import { MediaTile } from "../primitives/media-tile";
import { SectionShell } from "../primitives/section-shell";
import type { PbLocale, TemplateProps } from "./types";

type Slot = { tile: TileData; visibility: string };

const sponsored = (tile: TileData) => tile.isPaid || !!tile.ad;

/**
 * One banner per device: the API nulls the image of a device the banner does
 * not target, and a different banner may win the phone slot (`mobile_variant`).
 */
function toSlots(banner: PlacementBannerData, locale: PbLocale): Slot[] {
  const own = (source: PlacementBannerData, key: string): Slot | null => {
    const images = placementBannerImages(source, locale);
    const visibility = deviceVisibilityClass(images);
    const image = images.desktop || images.mobile;
    if (visibility === null || !image) return null;
    const pick = (en: string | null, ar: string | null) =>
      (locale === "ar" ? ar || en : en || ar) || "";
    const title = pick(source.title_en, source.title_ar);
    return {
      visibility,
      tile: {
        key,
        image,
        mobileImage:
          images.desktop && images.mobile && images.mobile !== image
            ? images.mobile
            : "",
        alt: title,
        title,
        subtitle: pick(source.subtitle_en, source.subtitle_ar),
        badge: "",
        cta: pick(source.cta_label_en, source.cta_label_ar),
        href: source.cta_url || null,
        newTab: false,
        showCaption: true,
        textColor: null,
        textPosition: null,
        isPaid: !!source.is_paid,
        isExternal: !!source.is_external,
        ad: source.ad ?? null,
      },
    };
  };
  const id = banner.id ?? "banner";
  return [
    own(banner, id),
    banner.mobile_variant ? own(banner.mobile_variant, `${id}-mobile`) : null,
  ].filter((slot): slot is Slot => slot !== null);
}

/**
 * `placement_banner`: the paid / admin banner of a home placement (1408×200,
 * phones 358×120). Paid banners keep their impression + click tracking and the
 * "Ad" badge. Renders nothing while no banner is live for the placement.
 */
export default function PlacementBanner({
  section,
  locale,
  t,
  isFirst,
}: TemplateProps) {
  const block = slotOf(section, "placement");
  const slots = (block?.banners ?? []).flatMap((banner) =>
    banner ? toSlots(banner, locale) : [],
  );
  if (!block || slots.length === 0) return null;

  return (
    <SectionShell
      section={section}
      locale={locale}
      heading={sectionHeading(section, locale, t)}
    >
      <div className="flex flex-col gap-3 md:flex-row md:gap-4">
        {slots.map(({ tile, visibility }) => (
          <MediaTile
            key={tile.key}
            tile={tile}
            blockId={block.id}
            priority={isFirst}
            scrim={false}
            className={cn(
              "aspect-[358/120] min-w-0 flex-1 md:aspect-auto md:h-[160px] xl:h-[200px]",
              // The design's "Sponsored" chip replaces the generic corner "Ad" badge.
              sponsored(tile) && "[&>div]:hidden",
              visibility,
            )}
            captionClassName="gap-2.5 p-4 md:ps-12 md:pe-6"
            widthClassName="max-w-[170px] md:max-w-[420px]"
            titleClassName="text-lg leading-[26px] md:text-[28px] md:font-extrabold md:ltr:leading-[1.15] md:rtl:leading-[1.3] xl:text-[32px]"
            subtitleClassName="text-base leading-6 font-semibold"
            subtitle="desktop"
            imageClassName="object-[right_90%] rtl:object-[left_90%]"
            sizes="(min-width: 1800px) 1768px, calc(100vw - 32px)"
          >
            {sponsored(tile) && (
              <span className="pointer-events-none absolute end-2.5 top-2.5 rounded-[6px] bg-white px-2 py-[3px] text-[11px] leading-4 font-semibold text-light">
                {t("sponsored")}
              </span>
            )}
          </MediaTile>
        ))}
      </div>
    </SectionShell>
  );
}
