/** Measurement field label in the page language (Arabic falls back to the main label). */
export function customAttributeLabel(
  attr: { label: string; label_ar?: string | null },
  locale: string,
): string {
  return locale === "ar" ? attr.label_ar || attr.label : attr.label;
}
