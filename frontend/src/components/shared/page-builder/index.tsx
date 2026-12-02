import { cn } from "@/src/lib/utils";
import Image from "next/image";
import { PageBuilderSection } from "./types";
import { blocks } from "./helpers/blocks-catalog";
import { getLocale } from "next-intl/server";
import { getLanguage } from "@/src/helpers/handleRegionAndLocal";

const widthClasses: Record<string, string> = {
  "1/3": "w-1/3 flex-1",
  "2/3": "w-2/3 flex-1",
  "1/2": "w-1/2 flex-1",
  "1/4": "w-1/4 flex-1",
  "3/4": "w-3/4 flex-1",
  full: "w-full flex-1",
};

export async function DynamicLayout({ section }: { section: PageBuilderSection }) {
  const widths = section.columns_config?.widths?.split(" ") ?? [];
  const locale = getLanguage(await getLocale()) as "en" | "ar";
  const bgImageUrl = section.background_image_url?.[locale] || section.background_image_url?.en;

  const hasHeaderBg =
    section.background_image_type === "header" && bgImageUrl;
  const hasSectionBg =
    section.background_image_type === "section" && bgImageUrl;

  return (
    <div className="container">
      <section
        className={cn(
          // Rhythm: blocks pad 12px (mobile) / 20px (desktop) top and bottom, so
          // two neighbouring sections sit 24px / 40px apart (Figma page 12).
          "w-full",
          section.position === 0 && "mb-2 lg:mb-4",
          (section.background_color || hasSectionBg || hasHeaderBg) &&
            "my-2 overflow-hidden rounded-2xl lg:my-4",
        )}
        style={{
          backgroundColor: section.background_color ?? undefined,
          backgroundImage: hasSectionBg ? `url(${bgImageUrl})` : undefined,
          backgroundSize: "cover",
          backgroundPositionX: "center",
          backgroundRepeat: "no-repeat",
          // maxWidth: section.max_width || "100%",
          // paddingTop: `${section.padding_top}px`,
          // paddingBottom: `${section.padding_bottom}px`,
        }}
      >
        {hasHeaderBg && (
          <div className="relative h-20 lg:h-28">
            <Image
              src={bgImageUrl || ""}
              alt={section?.name}
              fill
              className="object-cover"
            />
          </div>
        )}
        {section.layout === "columns" && (
          <div
            className={cn(
              "flex w-full",
              section?.columns.length > 1 && "gap-3 lg:gap-4",
              section.position >= 1 &&
                (hasHeaderBg ? "pt-2 pb-3 lg:pb-5" : "py-3 lg:py-5"),
              section.background_color && "px-3 lg:px-5",
            )}
          >
            {section.columns.map((block, i) => {
              const b = block[0];
              const BlockComponent =
                blocks[b.block_type as keyof typeof blocks];
              return (
                <div
                  key={b.id}
                  className={cn(
                    widthClasses[widths[i]] ?? "w-full",
                    b.device_target === "desktop"
                      ? "hidden lg:block"
                      : b.device_target === "mobile"
                        ? "block lg:hidden"
                        : b.device_target === "app"
                          ? "hidden"
                          : "block",
                  )}
                >
                  {BlockComponent ? <BlockComponent data={b} /> : null}
                </div>
              );
            })}
          </div>
        )}
        {section.layout === "stack" &&
          section.blocks.map((b) => {
            const BlockComponent = blocks[b.block_type as keyof typeof blocks];
            return BlockComponent ? (
              <div
                key={b.id}
                className={cn(
                  // empty: a block that renders nothing (no products, no slides)
                  // must not leave its vertical padding behind.
                  "w-full empty:hidden",
                  section.position >= 1 &&
                    (hasHeaderBg ? "pt-2 pb-3 lg:pb-5" : "py-3 lg:py-5"),
                  section.background_color && "px-3 lg:px-5",
                  b.device_target === "desktop"
                    ? "hidden lg:block"
                    : b.device_target === "mobile"
                      ? "block lg:hidden"
                      : "block",
                )}
              >
                <BlockComponent data={b} />
              </div>
            ) : null;
          })}
      </section>
    </div>
  );
}
