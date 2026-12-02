"use client";
import { Search, X } from "lucide-react";
import { useTranslations } from "next-intl";
import useLocale from "@/src/hooks/use-locale";
import { cn } from "@/src/lib/utils";
import { IMarketerItem } from "../helpers/types";
import { useMarketerDirectory } from "../helpers/use-marketer-directory";
import MarketerCard from "./marketer-card";

/**
 * Search box + A–Z strip above the store rows. While a search or letter is
 * active, the loaded stores are shown as one flat grid; otherwise the original
 * per-type rows (`children`) render untouched.
 */
export default function MarketersDirectory({
  items,
  children,
}: {
  items: IMarketerItem[];
  children: React.ReactNode;
}) {
  const t = useTranslations("marketers");
  const locale = useLocale();
  const { query, setQuery, letter, setLetter, letters, filtered, isFiltering, reset } =
    useMarketerDirectory(items, locale);

  if (!items.length) return <>{children}</>;

  return (
    <div className="flex flex-col gap-4">
      <div className="flex flex-col gap-3 rounded-xl border border-border-color bg-white p-3 sm:p-4">
        <label className="relative block">
          <span className="sr-only">{t("searchLabel")}</span>
          <Search
            aria-hidden
            className="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-gray"
          />
          <input
            type="search"
            value={query}
            onChange={(e) => setQuery(e.target.value)}
            placeholder={t("searchPlaceholder")}
            className="h-11 w-full rounded-lg border border-border-color bg-gray-5 ps-9 pe-3 text-sm outline-none transition focus:border-brand-600 focus:bg-white focus:ring-2 focus:ring-brand-100"
          />
        </label>
        {letters.length > 1 && (
          <div
            role="group"
            aria-label={t("azLabel")}
            className="-mx-1 flex gap-1 overflow-x-auto px-1 pb-1 scrollbar-hide"
          >
            <LetterChip active={!letter} onClick={() => setLetter(null)}>
              {t("tabAll")}
            </LetterChip>
            {letters.map((l) => (
              <LetterChip
                key={l}
                active={letter === l}
                onClick={() => setLetter(letter === l ? null : l)}
              >
                {l}
              </LetterChip>
            ))}
          </div>
        )}
      </div>

      {isFiltering ? (
        <section aria-live="polite" className="flex flex-col gap-3">
          <div className="flex items-center justify-between">
            <p className="text-sm text-light">
              {t("countLabel", { count: filtered.length })}
            </p>
            <button
              type="button"
              onClick={reset}
              className="flex items-center gap-1 text-sm font-semibold text-main hover:underline"
            >
              <X aria-hidden className="size-4" /> {t("clearSearch")}
            </button>
          </div>
          {filtered.length ? (
            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
              {filtered.map((m) => (
                <MarketerCard key={m.id} data={m} />
              ))}
            </div>
          ) : (
            <p className="rounded-xl border border-dashed border-border-color bg-white py-10 text-center text-sm text-gray">
              {t("noMatches")}
            </p>
          )}
        </section>
      ) : (
        children
      )}
    </div>
  );
}

function LetterChip({
  active,
  onClick,
  children,
}: {
  active: boolean;
  onClick: () => void;
  children: React.ReactNode;
}) {
  return (
    <button
      type="button"
      aria-pressed={active}
      onClick={onClick}
      className={cn(
        "h-8 min-w-8 shrink-0 rounded-full border px-3 text-xs font-bold transition-colors",
        active
          ? "border-brand-600 bg-brand-600 text-white"
          : "border-border-color bg-white text-light hover:border-brand-300 hover:text-main",
      )}
    >
      {children}
    </button>
  );
}
