"use client";
import { useTranslations } from "next-intl";
import useLocale from "@/src/hooks/use-locale";
import { cn } from "@/src/lib/utils";
import { SizeGuide, SizeGuideUnit } from "./types";
import { useSizeGuideView } from "./use-size-guide-view";
import MeasureFigure, { measureLineFor } from "./measure-figure";
import { RulerIcon, SparklesIcon } from "lucide-react";

type Props = {
  guide: SizeGuide;
  /** Compact mode (inside the add-to-cart modal) hides intro, steps and diagram. */
  compact?: boolean;
  className?: string;
};

const UNITS: SizeGuideUnit[] = ["cm", "in"];

/**
 * Interactive vendor size table: cm/inch toggle, a "find my size" helper
 * when the guide has a height column, then how-to-measure steps + diagram.
 */
export default function SizeGuideView({ guide, compact = false, className }: Props) {
  const t = useTranslations("sizeGuide");
  const locale = useLocale();
  const {
    unit,
    setUnit,
    heightColumn,
    heightInput,
    setHeightInput,
    recommendedIndex,
    recommendedSize,
    cell,
  } = useSizeGuideView(guide);

  const intro = guide.intro[locale] ?? guide.intro.en;
  const steps = (guide.how_to_measure[locale] ?? guide.how_to_measure.en ?? "")
    .split("\n")
    .map((s) => s.trim())
    .filter(Boolean);

  // Measurement columns drive the numbered lines on the how-to-measure figure.
  const seenLines = new Set<string>();
  const measureItems = guide.columns
    .filter((c) => c.is_measurement)
    .map((c) => ({ key: c.key, label: c.label[locale] || c.label.en, line: measureLineFor(c.key) }))
    .filter((item) => {
      if (!item.line || seenLines.has(item.line)) return false;
      seenLines.add(item.line);
      return true;
    });
  const showHowTo = !compact && (steps.length > 0 || measureItems.length > 0 || !!guide.image_url);

  return (
    <div className={cn("flex flex-col gap-4", className)}>
      {!compact && intro && (
        <p className="text-sm text-light leading-relaxed whitespace-pre-line">{intro}</p>
      )}

      <div className="flex flex-wrap items-center justify-between gap-3">
        {heightColumn ? (
          <label className="flex items-center gap-2 text-xs md:text-sm">
            <span className="font-semibold">{t("findMySize")}</span>
            <span className="flex items-center rounded-lg border border-border-color bg-white focus-within:border-brand-600 focus-within:ring-2 focus-within:ring-brand-100">
              <input
                type="number"
                inputMode="decimal"
                min={0}
                value={heightInput}
                onChange={(e) => setHeightInput(e.target.value)}
                placeholder={t("yourHeight")}
                className="w-24 bg-transparent px-2.5 py-1.5 outline-none"
              />
              <span className="pe-2.5 text-gray">{unit}</span>
            </span>
          </label>
        ) : (
          <span />
        )}
        <div
          role="radiogroup"
          aria-label={t("unit")}
          className="inline-flex rounded-full bg-gray-2 p-1 text-xs"
        >
          {UNITS.map((u) => (
            <button
              key={u}
              type="button"
              role="radio"
              aria-checked={unit === u}
              onClick={() => setUnit(u)}
              className={cn(
                "min-w-12 rounded-full px-3 py-1 font-semibold transition-colors",
                unit === u ? "bg-white text-brand-700 shadow-e1" : "text-gray hover:text-primary",
              )}
            >
              {t(u)}
            </button>
          ))}
        </div>
      </div>

      {recommendedSize && (
        <p className="flex items-center gap-2 rounded-lg bg-brand-50 px-3 py-2 text-xs font-semibold text-brand-800 md:text-sm">
          <SparklesIcon aria-hidden className="size-4 shrink-0" />
          {t("recommended", { size: recommendedSize })}
        </p>
      )}

      <div className="overflow-x-auto rounded-xl border border-border-color">
        <table className="min-w-full text-xs md:text-sm text-center tabular-nums">
          <thead className="bg-brand-50 text-brand-900">
            <tr>
              <th scope="col" className="px-3 py-2.5 font-bold text-start sticky start-0 bg-brand-50">
                {t("size")}
              </th>
              {guide.columns.map((column) => (
                <th key={column.key} scope="col" className="px-3 py-2.5 font-bold whitespace-nowrap">
                  {column.label[locale] || column.label.en}
                  {column.is_measurement && (
                    <span className="font-normal text-brand-700/70"> ({unit})</span>
                  )}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {guide.rows.map((row, index) => {
              const isRecommended = index === recommendedIndex;
              return (
                <tr
                  key={row.size}
                  className={cn(
                    "border-t border-border-color even:bg-gray-5",
                    isRecommended && "bg-brand-50! font-semibold",
                  )}
                >
                  <th scope="row" className={cn("px-3 py-2 text-start sticky start-0", isRecommended ? "bg-brand-50" : "bg-white")}>
                    <span
                      className={cn(
                        "inline-flex min-w-10 items-center justify-center rounded-full border px-2 py-0.5 text-xs font-bold",
                        isRecommended
                          ? "border-brand-600 bg-brand-600 text-white"
                          : "border-border-color bg-white text-primary",
                      )}
                    >
                      {row.size}
                    </span>
                  </th>
                  {guide.columns.map((column) => (
                    <td key={column.key} className="px-3 py-2 whitespace-nowrap" dir="ltr">
                      {cell(row.values[column.key], column.is_measurement)}
                    </td>
                  ))}
                </tr>
              );
            })}
          </tbody>
        </table>
      </div>

      {showHowTo && (
        <section className="rounded-xl border border-border-color bg-gray-5 p-4">
          <h3 className="mb-3 flex items-center gap-2 text-sm font-bold md:text-base">
            <RulerIcon aria-hidden className="size-4 text-brand-600" />
            {t("howToMeasure")}
          </h3>
          <div className="flex items-start gap-4">
            {measureItems.length > 0 && (
              <div className="w-32 shrink-0 rounded-lg bg-white p-2 sm:w-40">
                <MeasureFigure items={measureItems} />
              </div>
            )}
            {measureItems.length > 0 && (
              <ul className="flex min-w-0 flex-1 flex-col gap-2">
                {measureItems.map((item, i) => (
                  <li
                    key={item.key}
                    className="inline-flex items-center gap-2 self-start rounded-full bg-white py-1 ps-1 pe-3 text-xs font-semibold"
                  >
                    <span className="flex size-5 items-center justify-center rounded-full bg-brand-600 text-[11px] text-white">
                      {i + 1}
                    </span>
                    {item.label}
                  </li>
                ))}
              </ul>
            )}
          </div>
          {steps.length > 0 && (
            <ol className="mt-4 list-decimal space-y-1.5 ps-5 text-sm text-light marker:font-bold marker:text-brand-700">
              {steps.map((step) => (
                <li key={step}>{step}</li>
              ))}
            </ol>
          )}
          {guide.image_url && (
            // eslint-disable-next-line @next/next/no-img-element
            <img
              src={guide.image_url}
              alt={t("howToMeasure")}
              className="mt-4 max-h-80 rounded-lg border border-border-color bg-white object-contain md:w-64"
            />
          )}
        </section>
      )}
    </div>
  );
}
