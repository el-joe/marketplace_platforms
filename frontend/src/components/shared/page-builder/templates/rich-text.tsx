import { cn } from "@/src/lib/utils";
import { pickLocalized } from "../helpers/pick-localized";
import { sectionHeading, slotOf } from "../helpers/template-data";
import { SectionShell } from "../primitives/section-shell";
import type { TemplateProps } from "./types";

const ALIGN = {
  left: "text-start",
  center: "text-center",
  right: "text-end",
  justify: "text-justify",
} as const;

/** A CSS length the admin may set as the column width ("800px", "60rem", "80%"). */
const safeLength = (value: unknown) =>
  typeof value === "string" && /^\d+(\.\d+)?(px|rem|em|%|ch|vw)$/.test(value.trim())
    ? value.trim()
    : undefined;

/**
 * `rich_text`: centred prose column (max 760, text aligned to the start unless the admin picks another alignment). The HTML is the admin's rich
 * text, sanitised by the API before it is cached.
 */
export default function RichText({ section, locale, t }: TemplateProps) {
  const block = slotOf(section, "content");
  const config = block?.config ?? {};
  const html = pickLocalized(
    { en: config.content_html_en, ar: config.content_html_ar },
    locale,
  ).trim();
  if (!html) return null;
  const heading = sectionHeading(section, locale, t);
  const align = ALIGN[config.text_align ?? "left"] ?? ALIGN.left;

  return (
    <SectionShell section={section} locale={locale}>
      <div
        className={cn("mx-auto max-w-[760px] py-2 md:py-6", align)}
        style={{ maxWidth: safeLength(config.max_width) }}
      >
        {heading.title && (
          <h2 className="mb-3 text-[22px]/[30px] font-bold text-primary md:text-[28px]/9">
            {heading.title}
          </h2>
        )}
        <div
          className="space-y-3 text-sm/[22px] text-light [&_a]:font-semibold [&_a]:text-brand-700 [&_a:hover]:underline [&_h1]:text-[22px]/[30px] [&_h1]:font-bold [&_h1]:text-primary md:[&_h1]:text-[28px]/9 [&_h2]:text-lg/[26px] [&_h2]:font-bold [&_h2]:text-primary md:[&_h2]:text-[22px]/[30px] [&_h3]:text-base [&_h3]:font-semibold [&_h3]:text-primary [&_img]:mx-auto [&_img]:h-auto [&_img]:max-w-full [&_img]:rounded-[12px] [&_li]:ms-5 [&_ol]:list-decimal [&_strong]:text-primary [&_ul]:list-disc"
          dangerouslySetInnerHTML={{ __html: html }}
        />
      </div>
    </SectionShell>
  );
}
