import { getTranslations } from "next-intl/server";
import getLocale from "@/src/helpers/getLocale";
import { cn } from "@/src/lib/utils";
import { DynamicLayout } from "./index";
import { templates } from "./templates/registry";
import type { PbTranslate } from "./templates/types";
import type { PageBuilderSection } from "./types";

type Props = {
  section: PageBuilderSection;
  /** First rendered section of the page: its hero image gets high priority. */
  isFirst?: boolean;
};

/** Section-level device targeting, switched with CSS so one cached HTML fits every device. */
const DEVICE_CLASS: Record<string, string> = {
  desktop: "hidden lg:block",
  mobile: "lg:hidden",
};

/**
 * Renders one page-builder section: the component registered for its v2
 * `template`, or the legacy `DynamicLayout` for sections without one (unknown
 * key, `legacy_stack` / `legacy_columns`, rows not converted yet).
 */
export async function SectionRenderer({ section, isFirst = false }: Props) {
  // `app` sections are for the mobile app only (the API already filters them for the web).
  if (!section || section.device_target === "app") return null;

  const Template = section.template ? templates[section.template] : undefined;
  const deviceClass = DEVICE_CLASS[section.device_target ?? "all"];

  let content;
  if (Template) {
    const [locale, translate] = await Promise.all([
      getLocale(),
      getTranslations("pageBuilder"),
    ]);
    const t: PbTranslate = (key, values) => translate(key as never, values as never);
    content = <Template section={section} locale={locale} t={t} isFirst={isFirst} />;
  } else {
    content = <DynamicLayout section={section} />;
  }

  // No wrapper unless the section targets one device, so a template that
  // renders nothing leaves no box (and no gap) behind.
  return deviceClass ? <div className={cn(deviceClass)}>{content}</div> : content;
}

/** Sections of a page in order (`sections` of a `page_builder` payload). */
export function SectionList({ sections }: { sections: PageBuilderSection[] }) {
  return (
    <>
      {sections.map((section, index) => (
        <SectionRenderer key={section.id} section={section} isFirst={index === 0} />
      ))}
    </>
  );
}
