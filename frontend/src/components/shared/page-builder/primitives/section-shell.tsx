import type { CSSProperties, ReactNode } from "react";
import Image from "next/image";
import { cn } from "@/src/lib/utils";
import { pickLocalized } from "../helpers/pick-localized";
import { safeHex } from "../helpers/color";
import type { HeadingData } from "../helpers/template-data";
import type { PageBuilderSection } from "../types";
import type { PbLocale } from "../templates/types";
import { SectionHeading } from "./section-heading";

type Props = {
  section: PageBuilderSection;
  locale: PbLocale;
  /** Heading drawn above the body; omit (or pass null) when the template draws its own. */
  heading?: HeadingData | null;
  hideCta?: boolean;
  /** Space under the heading: `normal` 12 / 10 (default), `wide` 16 / 12 for banner-type bodies. */
  headingGap?: "normal" | "wide" | "none";
  /** Keep the heading's subtitle on phones (hidden there by default). */
  headingSubtitleOnMobile?: boolean;
  /** Extra classes of the heading row. */
  headingClassName?: string;
  className?: string;
  children: ReactNode;
};

/** Vertical rhythm between sections (32 desktop / 20 mobile at "normal"). */
const SPACING = {
  compact: "mt-3 lg:mt-4",
  normal: "mt-5 lg:mt-8",
  relaxed: "mt-8 lg:mt-12",
} as const;

/**
 * Frame every v2 template sits in: boxed container or full-bleed, spacing
 * preset, optional section background (colour / image) and the section heading.
 */
export function SectionShell({
  section,
  locale,
  heading,
  hideCta,
  headingGap,
  headingSubtitleOnMobile,
  headingClassName,
  className,
  children,
}: Props) {
  const settings = section.settings ?? {};
  const full = settings.container === "full";
  const spacing = SPACING[settings.spacing ?? "normal"] ?? SPACING.normal;
  const bgColor = safeHex(section.background_color);
  const bgImage = pickLocalized(section.background_image_url, locale);
  const headerImage = section.background_image_type === "header" ? bgImage : "";
  const coverImage = section.background_image_type === "header" ? "" : bgImage;
  const hasBackground = !!(bgColor || coverImage);
  const accent = safeHex(settings.accent_color);

  const style: CSSProperties = {
    ...(accent ? ({ "--pb-accent": accent } as CSSProperties) : null),
    backgroundColor: bgColor,
    ...(coverImage
      ? {
          backgroundImage: `url(${JSON.stringify(coverImage)})`,
          backgroundSize: "cover",
          backgroundPosition: "center",
        }
      : null),
  };

  return (
    <section
      data-pb-template={section.template ?? undefined}
      className={cn(spacing, full ? "w-full" : "container", className)}
    >
      <div
        className={cn(hasBackground && !full && "overflow-hidden rounded-[16px]")}
        style={style}
      >
        {headerImage && (
          <div
            className={cn(
              "relative h-20 lg:h-28",
              !hasBackground && !full && "mb-3 overflow-hidden rounded-[16px]",
            )}
          >
            <Image
              src={headerImage}
              alt=""
              fill
              sizes="100vw"
              className="object-cover"
            />
          </div>
        )}
        <div
          className={cn(
            full && "container",
            hasBackground && (full ? "py-4 lg:py-6" : "p-3 lg:p-5"),
          )}
        >
          {heading && (
            <SectionHeading
              heading={heading}
              style={settings.heading_style ?? "plain"}
              hideCta={hideCta}
              gap={headingGap}
              subtitleOnMobile={headingSubtitleOnMobile}
              className={headingClassName}
            />
          )}
          {children}
        </div>
      </div>
    </section>
  );
}
