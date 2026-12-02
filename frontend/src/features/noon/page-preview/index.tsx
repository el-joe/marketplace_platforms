import { getTranslations } from "next-intl/server";
import { SectionRenderer } from "@/src/components/shared/page-builder/section-renderer";
import { isTemplateSection } from "@/src/components/shared/page-builder/templates/registry";
import { cn } from "@/src/lib/utils";
import { getPagePreview } from "./api/get-page-preview";
import PreviewBar from "./components/preview-bar";
import PreviewMessage from "./components/preview-message";
import type { PreviewQuery } from "./helpers/types";

type Props = {
  pageId: string;
  query: PreviewQuery;
};

/**
 * Signed storefront preview of a page-builder page (opened from the admin
 * builder, usually inside an iframe). Shows every section of the page —
 * including, with `hidden=1`, the ones that are switched off, outlined and
 * labelled "Hidden".
 */
export default async function PagePreview({ pageId, query }: Props) {
  const [result, t] = await Promise.all([
    getPagePreview(pageId, query),
    getTranslations("pageBuilder.preview"),
  ]);

  if (result.status !== "ok") {
    return result.status === "invalid" ? (
      <PreviewMessage title={t("invalidTitle")} body={t("invalidBody")} />
    ) : (
      <PreviewMessage title={t("errorTitle")} body={t("errorBody")} />
    );
  }

  const sections = result.data.page_builder?.sections ?? [];
  const hasTemplates = sections.some((section) => isTemplateSection(section.template));

  return (
    <div className={cn(hasTemplates ? "bg-gray-2 pb-6 lg:pb-8" : "bg-white")}>
      <PreviewBar
        label={t("bar")}
        hint={t("barHint")}
        pageName={result.data.preview.page_name}
      />
      {sections.length === 0 && (
        <p className="container py-16 text-center text-sm text-light">{t("empty")}</p>
      )}
      {sections.map((section, index) =>
        section.is_hidden ? (
          // The label is a pseudo-element, so a hidden section that renders
          // nothing leaves the wrapper `:empty` and it disappears too.
          <div
            key={section.id}
            data-label={t("hidden")}
            title={t("hiddenHint")}
            className="relative mt-5 pb-2 outline-2 -outline-offset-2 outline-dashed outline-orange/70 before:absolute before:start-4 before:top-0 before:z-20 before:-translate-y-1/2 before:rounded-full before:bg-orange before:px-2.5 before:py-0.5 before:text-[11px] before:font-semibold before:text-white before:content-[attr(data-label)] empty:hidden lg:mt-8 [&>*:first-child]:mt-0 [&>*:first-child]:pt-4"
          >
            <SectionRenderer section={section} isFirst={index === 0} />
          </div>
        ) : (
          <SectionRenderer key={section.id} section={section} isFirst={index === 0} />
        ),
      )}
    </div>
  );
}
