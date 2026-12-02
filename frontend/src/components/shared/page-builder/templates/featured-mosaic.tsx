import { cn } from "@/src/lib/utils";
import { mediaTiles, sectionHeading, slotOf } from "../helpers/template-data";
import { MediaTile } from "../primitives/media-tile";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

/**
 * `featured_mosaic`: item 1 takes 2fr of the width at full height (928×480 at
 * 1440), items 2–3 are stacked in the last 1fr (464×232). Phones: the big tile
 * (358×268), then the two small ones side by side (173×120, title only).
 */
export default function FeaturedMosaic({ section, locale, t }: TemplateProps) {
  const block = slotOf(section, "tiles");
  const [big, ...small] = mediaTiles(block, locale).slice(0, 3);
  if (!big) return null;
  const hasSmall = small.length > 0;

  return (
    <SectionShell
      section={section}
      locale={locale}
      heading={sectionHeading(section, locale, t)}
    >
      <div
        className={cn(
          "grid grid-cols-2 gap-3 md:gap-4",
          hasSmall
            ? "md:h-[360px] md:grid-cols-[2fr_1fr] md:grid-rows-2 xl:h-[480px]"
            : "md:grid-cols-1",
        )}
      >
        <MediaTile
          tile={big}
          blockId={block?.id}
          scrim={false}
          className={cn(
            "@container col-span-2 aspect-[358/268] min-w-0 md:col-span-1 md:aspect-auto",
            hasSmall ? "md:row-span-2 md:h-full" : "md:h-[360px] xl:h-[480px]",
          )}
          defaultPosition="left"
          captionClassName="gap-2.5 p-4 max-md:justify-start md:gap-3.5 md:ps-12 md:pe-6 lg:gap-3.5"
          widthClassName="max-w-[200px] md:max-w-[41cqw]"
          titleClassName="text-[22px] leading-[30px] md:text-4xl md:font-extrabold md:ltr:leading-[1.1] md:rtl:leading-[1.25] xl:text-[44px]"
          subtitleClassName="text-base leading-6 font-semibold"
          subtitle="desktop"
          ctaTone="yellow"
          ctaSize="lg"
          imageClassName="object-[right_bottom] rtl:object-[left_bottom]"
          sizes="(min-width: 1800px) 1174px, (min-width: 768px) 66vw, calc(100vw - 32px)"
        />
        {small.map((tile) => (
          <MediaTile
            key={tile.key}
            tile={tile}
            blockId={block?.id}
            scrim={false}
            className={cn(
              "@container h-[120px] min-w-0 md:h-full",
              small.length === 1 && "col-span-2 md:col-span-1 md:row-span-2",
            )}
            captionClassName="gap-2.5 p-3 max-md:justify-start md:p-6"
            widthClassName="max-w-[50cqw]"
            titleClassName="text-sm leading-[22px] font-semibold md:text-[22px] md:leading-[30px] md:font-bold"
            subtitleClassName="text-[13px] leading-5"
            subtitle="desktop"
            cta="desktop"
            badge="desktop"
            sizes="(min-width: 1800px) 587px, (min-width: 768px) 33vw, 50vw"
          />
        ))}
      </div>
    </SectionShell>
  );
}
