import { cn } from "@/src/lib/utils";
import { mediaTiles, sectionHeading, slotOf } from "../helpers/template-data";
import { MediaTile } from "../primitives/media-tile";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

/** `banner_duo`: two equal tiles, height 240; phones stack them (358×160). */
export default function BannerDuo({ section, locale, t }: TemplateProps) {
  const block = slotOf(section, "tiles");
  const tiles = mediaTiles(block, locale).slice(0, 2);
  if (tiles.length === 0) return null;

  return (
    <SectionShell
      section={section}
      locale={locale}
      heading={sectionHeading(section, locale, t)}
    >
      <div
        className={cn(
          "grid gap-3 md:gap-4",
          tiles.length > 1 && "md:grid-cols-2",
        )}
      >
        {tiles.map((tile) => (
          <MediaTile
            key={tile.key}
            tile={tile}
            blockId={block?.id}
            scrim={false}
            className="@container aspect-[358/160] min-w-0 md:aspect-auto md:h-[200px] xl:h-[240px]"
            captionClassName="gap-2.5 p-4 md:p-6"
            widthClassName="max-w-[46cqw]"
            titleClassName="text-[22px] leading-[30px]"
            subtitleClassName="text-[13px] leading-5"
            imageClassName="object-[right_70%] rtl:object-[left_70%]"
            sizes="(min-width: 768px) 50vw, calc(100vw - 32px)"
          />
        ))}
      </div>
    </SectionShell>
  );
}
