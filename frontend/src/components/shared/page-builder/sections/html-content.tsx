"use client";
import { Block } from "../types";
import useLocale from "@/src/hooks/use-locale";

const ALIGN_CLASS: Record<string, string> = {
  left: "text-left",
  center: "text-center",
  right: "text-right",
  justify: "text-justify",
};

export const HtmlContent = ({ data }: { data: Block }) => {
  const locale = useLocale();
  const html =
    locale === "ar"
      ? data.config?.content_html_ar
      : data.config?.content_html_en;

  if (!html) return null;

  const textAlign = data.config?.text_align || "left";
  const maxWidth = data.config?.max_width || undefined;

  return (
    <div className="container">
      <div
        className={`prose max-w-none py-2 text-sm leading-relaxed text-light md:text-base [&_a]:font-semibold [&_a]:text-brand-700 [&_a]:underline-offset-2 hover:[&_a]:underline [&_h1]:mb-2 [&_h1]:text-xl [&_h1]:font-bold [&_h1]:text-primary md:[&_h1]:text-2xl [&_h2]:mb-2 [&_h2]:text-lg [&_h2]:font-bold [&_h2]:text-primary md:[&_h2]:text-xl [&_h3]:mb-1.5 [&_h3]:font-semibold [&_h3]:text-primary [&_p+p]:mt-2 [&_ul]:list-disc [&_ul]:ps-5 [&_ol]:list-decimal [&_ol]:ps-5 ${ALIGN_CLASS[textAlign] || ALIGN_CLASS.left}`}
        style={maxWidth ? { maxWidth, marginInline: "auto" } : undefined}
        dangerouslySetInnerHTML={{ __html: html }}
      />
    </div>
  );
};
