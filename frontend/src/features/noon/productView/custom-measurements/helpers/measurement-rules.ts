import type { ProductCustomAttribute } from "../../types/product-details";
import { customAttributeLabel } from "@/src/components/shared/custom-attribute-label";

/** Plausible body-measurement ranges per unit (a typo like 1600 cm is caught before the cart). */
export const MEASUREMENT_RANGES: Record<string, { min: number; max: number }> = {
  cm: { min: 1, max: 300 },
  inch: { min: 1, max: 120 },
  in: { min: 1, max: 120 },
};

export type MeasurementError =
  | { kind: "required"; field: string }
  | { kind: "range"; field: string; min: number; max: number; unit: string };

/** First problem in the entered values, or null when they can be sent to the cart. */
export function findMeasurementError(
  attributes: ProductCustomAttribute[],
  values: Record<string, string>,
  locale = "en",
): MeasurementError | null {
  for (const attr of attributes) {
    const raw = values[attr.id]?.trim() ?? "";
    const missing = attr.type === "checkbox" ? values[attr.id] !== "1" : raw === "";
    if (attr.is_required && missing) {
      return { kind: "required", field: customAttributeLabel(attr, locale) };
    }
    const range = attr.unit ? MEASUREMENT_RANGES[attr.unit.toLowerCase()] : undefined;
    if (attr.type === "number" && raw !== "" && range) {
      const value = Number(raw);
      if (Number.isNaN(value) || value < range.min || value > range.max) {
        return { kind: "range", field: customAttributeLabel(attr, locale), ...range, unit: attr.unit ?? "" };
      }
    }
  }
  return null;
}
