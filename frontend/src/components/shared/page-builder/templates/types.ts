import type { PageBuilderSection } from "../types";

export type PbLocale = "en" | "ar";

/** `pageBuilder` namespace translator, passed down so templates stay synchronous server components. */
export type PbTranslate = (
  key: string,
  values?: Record<string, string | number>,
) => string;

export interface TemplateProps {
  section: PageBuilderSection;
  locale: PbLocale;
  t: PbTranslate;
  /** First section of the page: its hero image is fetched with high priority. */
  isFirst: boolean;
}
