import { cn } from "@/src/lib/utils";
import { mediaTiles, sectionHeading, slotOf } from "../helpers/template-data";
import { MediaTile } from "../primitives/media-tile";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

/** `banner_split`: two tiles 3fr + 2fr (835 + 557 at 1440), height 280; phones stack them (358×170). */
export default function BannerSplit({ section, locale, t }: TemplateProps) {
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
          tiles.length > 1 && "md:grid-cols-[3fr_2fr]",
        )}
      >
        {tiles.map((tile, index) => (
          <MediaTile
            key={tile.key}
            tile={tile}
            blockId={block?.id}
            scrim={false}
            className="@container aspect-[358/170] min-w-0 md:aspect-auto md:h-[220px] xl:h-[280px]"
            captionClassName="gap-2.5 p-4 md:p-6"
            widthClassName="max-w-[46cqw]"
            titleClassName={
              index === 0
                ? "text-[22px] leading-[30px] md:text-[28px] md:font-extrabold md:ltr:leading-[1.15] md:rtl:leading-[1.3] xl:text-[32px]"
                : "text-[22px] leading-[30px]"
            }
            subtitleClassName="text-[13px] leading-5"
            imageClassName="object-[right_70%] rtl:object-[left_70%]"
            sizes={
              index === 0
                ? "(min-width: 768px) 60vw, calc(100vw - 32px)"
                : "(min-width: 768px) 40vw, calc(100vw - 32px)"
            }
          />
        ))}
      </div>
    </SectionShell>
  );
}
