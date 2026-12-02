"use client";
import { useState } from "react";
import { useTranslations } from "next-intl";
import { useAuthContext } from "@/src/providers/auth-provider";
import SizeGuideView from "@/src/components/shared/size-guide/size-guide-view";
import type { SizeGuide } from "@/src/components/shared/size-guide/types";
import { cn } from "@/src/lib/utils";
import { customAttributeLabel } from "@/src/components/shared/custom-attribute-label";
import useLocale from "@/src/hooks/use-locale";
import { useCustomMeasurements } from "./helpers/custom-measurements-context";
import { getLastMeasurementsService } from "./api/last-measurements";
import { MEASUREMENT_RANGES } from "./helpers/measurement-rules";
import { RulerIcon } from "lucide-react";

type Props = {
  productId: string;
  sizeGuide?: SizeGuide | null;
  sizeGuideImage?: string | null;
};

const REQUIRED_MARK = "*";

const inputClass =
  "h-10 border border-border-color rounded-lg px-3 text-sm w-full bg-white outline-none transition focus:border-brand-600 focus:ring-2 focus:ring-brand-100";

/**
 * M2-34: "Your measurements" card on the product page (tailored abayas and other
 * made-to-measure items). Required fields are checked here before add-to-cart; the cart
 * then only shows them read-only.
 */
export default function CustomMeasurements({ productId, sizeGuide, sizeGuideImage }: Props) {
  const ctx = useCustomMeasurements();
  const locale = useLocale();
  const t = useTranslations("sizeGuide");
  const { isLogged } = useAuthContext();
  const [showGuide, setShowGuide] = useState(false);
  const [loadingLast, setLoadingLast] = useState(false);

  if (!ctx || ctx.attributes.length === 0) return null;
  const { attributes, values, setValue, setAll, error, cardRef } = ctx;
  const legacyImage = sizeGuideImage ?? attributes.find((a) => a.size_guide_image)?.size_guide_image;

  const useLast = async () => {
    setLoadingLast(true);
    try {
      setAll(await getLastMeasurementsService(productId));
    } catch {
      // nothing saved yet: leave the fields as they are
    } finally {
      setLoadingLast(false);
    }
  };

  const errorText = error
    ? error.kind === "required"
      ? t("fieldRequired", { field: error.field })
      : t("outOfRange", { field: error.field, min: error.min, max: error.max, unit: error.unit })
    : null;

  return (
    <div
      ref={cardRef}
      className={cn(
        "rounded-xl border border-border-color bg-white p-4 flex flex-col gap-4 scroll-mt-28",
        error && "border-red ring-2 ring-red/10",
      )}
    >
      <div className="flex items-start justify-between gap-2 flex-wrap">
        <div className="flex items-start gap-3">
          <span aria-hidden className="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-600">
            <RulerIcon className="size-4" />
          </span>
          <div>
            <h5 className="font-bold text-sm md:text-base">{t("yourMeasurements")}</h5>
            <p className="text-xs text-gray mt-0.5">{t("measurementsHint")}</p>
          </div>
        </div>
        {isLogged && (
          <button
            type="button"
            onClick={useLast}
            disabled={loadingLast}
            className="rounded-full border border-brand-200 px-3 py-1 text-xs font-semibold text-brand-700 transition-colors hover:bg-brand-50 disabled:opacity-50"
          >
            {t("useLastMeasurements")}
          </button>
        )}
      </div>

      {sizeGuide ? (
        <div className="flex flex-col gap-2">
          <button
            type="button"
            onClick={() => setShowGuide((v) => !v)}
            aria-expanded={showGuide}
            className="inline-flex items-center gap-1.5 self-start rounded-full bg-brand-50 px-3 py-1 text-xs md:text-sm font-semibold text-brand-700 transition-colors hover:bg-brand-100"
          >
            {showGuide ? t("hide") : t("open")}
          </button>
          {showGuide && <SizeGuideView guide={sizeGuide} compact />}
        </div>
      ) : (
        legacyImage && (
          // eslint-disable-next-line @next/next/no-img-element
          <img src={legacyImage} alt={t("open")} className="max-h-48 object-contain rounded-md border self-start" />
        )
      )}

      <div className="grid grid-cols-2 gap-3">
        {attributes.map((attr) => {
          const id = `measure-${attr.id}`;
          const wide = attr.type === "notes" || attr.type === "checkbox";
          return (
            <div key={attr.id} className={cn("flex flex-col gap-1", wide && "col-span-2")}>
              <label htmlFor={id} className="text-xs md:text-sm font-semibold">
                {customAttributeLabel(attr, locale)}
                {attr.is_required && <span className="text-red ms-0.5">{REQUIRED_MARK}</span>}
                {attr.unit && (
                  <span className="ms-1.5 rounded bg-gray-2 px-1.5 py-px text-[11px] font-medium text-light">
                    {attr.unit}
                  </span>
                )}
              </label>
              {attr.type === "select" ? (
                <select id={id} className={inputClass} value={values[attr.id] ?? ""} onChange={(e) => setValue(attr.id, e.target.value)}>
                  <option value="" />
                  {(attr.options ?? []).map((option) => (
                    <option key={option} value={option}>
                      {option}
                    </option>
                  ))}
                </select>
              ) : attr.type === "checkbox" ? (
                <input id={id} type="checkbox" className="h-4 w-4" checked={values[attr.id] === "1"} onChange={(e) => setValue(attr.id, e.target.checked ? "1" : "0")} />
              ) : attr.type === "notes" ? (
                <textarea id={id} rows={3} maxLength={1000} className={inputClass} value={values[attr.id] ?? ""} onChange={(e) => setValue(attr.id, e.target.value)} />
              ) : (
                <input
                  id={id}
                  type={attr.type === "number" ? "number" : "text"}
                  inputMode={attr.type === "number" ? "decimal" : undefined}
                  className={inputClass}
                  value={values[attr.id] ?? ""}
                  onChange={(e) => setValue(attr.id, e.target.value)}
                />
              )}
              {attr.type === "number" && attr.unit && MEASUREMENT_RANGES[attr.unit.toLowerCase()] && (
                <span className="text-[11px] text-gray" dir="ltr">
                  {`${MEASUREMENT_RANGES[attr.unit.toLowerCase()].min}–${MEASUREMENT_RANGES[attr.unit.toLowerCase()].max} ${attr.unit}`}
                </span>
              )}
            </div>
          );
        })}
      </div>

      {errorText && (
        <p role="alert" className="rounded-lg bg-light-red px-3 py-2 text-xs font-medium text-red">
          {errorText}
        </p>
      )}
    </div>
  );
}
