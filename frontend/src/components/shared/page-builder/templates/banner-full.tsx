import { bannerTile, sectionHeading, slotOf } from "../helpers/template-data";
import { MediaTile } from "../primitives/media-tile";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

/** `banner_full`: one Banners-module banner across the container (1408×240, phones 358×140). */
export default function BannerFull({
  section,
  locale,
  t,
  isFirst,
}: TemplateProps) {
  const block = slotOf(section, "banner");
  const tile = bannerTile(block, locale);
  if (!tile) return null;

  return (
    <SectionShell
      section={section}
      locale={locale}
      heading={sectionHeading(section, locale, t)}
    >
      <MediaTile
        tile={tile}
        blockId={block?.id}
        priority={isFirst}
        defaultText="dark"
        scrim={false}
        className="aspect-[358/140] md:aspect-auto md:h-[200px] xl:h-[240px]"
        captionClassName="gap-2.5 p-4 md:ps-16 md:pe-6"
        widthClassName="max-w-[170px] md:max-w-[440px]"
        titleClassName="text-lg leading-[26px] md:text-[28px] md:font-extrabold md:ltr:leading-[1.15] md:rtl:leading-[1.3] xl:text-[32px]"
        subtitleClassName="text-[13px] leading-5 md:text-base md:leading-6 md:font-semibold"
        badge="desktop"
        imageClassName="object-[right_bottom] rtl:object-[left_bottom]"
        sizes="(min-width: 1800px) 1768px, calc(100vw - 32px)"
      />
    </SectionShell>
  );
}
