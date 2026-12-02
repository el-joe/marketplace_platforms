import { PlacementBanner } from "@/src/components/shared/placement-banner";
import { PlacementBanner as PlacementBannerType } from "@/src/types/placement-banner";
import { deviceVisibilityClass } from "@/src/helpers/placement-banner-images";
import { cn } from "@/src/lib/utils";

/**
 * Devices a slot's banner shows on (as a CSS class). Device targeting is already
 * applied to the image URLs and is the same for both locales, so the English
 * URLs are enough. A different mobile winner (`mobile_variant`) makes it show on
 * mobile too.
 */
const slotVisibility = (banner: PlacementBannerType): string | null => {
  const desktop = banner.desktop_image_url || banner.desktop_image_url_ar || null;
  const mobile =
    banner.mobile_image_url ||
    banner.mobile_image_url_ar ||
    (banner.mobile_variant ? "variant" : null);
  return deviceVisibilityClass({ desktop, mobile });
};

type Props = {
  banners: (PlacementBannerType | null | undefined)[];
};

/**
 * One home-page banner slot (admin Banners → "Homepage …" placements). Device
 * targeting is applied by the API (null image = hidden on that device) and by
 * PlacementBanner's CSS breakpoints, so the same HTML is right on every device.
 * Several banners (secondary left + right) sit side by side from md up and stack
 * on phones.
 */
export default function HomePlacementBanners({ banners }: Props) {
  const live = banners.filter(
    (banner): banner is PlacementBannerType =>
      !!banner && slotVisibility(banner) !== null,
  );
  if (live.length === 0) return null;

  return (
    <div className="container my-3">
      <div className="flex flex-col gap-3 md:flex-row">
        {live.map((banner, i) => (
          // The wrapper is hidden on devices its banner does not target, so a
          // lone secondary banner takes the full row instead of half of it.
          <div
            key={banner.id ?? i}
            className={cn("min-w-0 flex-1", slotVisibility(banner))}
          >
            <PlacementBanner banner={banner} variant="home" />
          </div>
        ))}
      </div>
    </div>
  );
}
