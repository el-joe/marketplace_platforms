"use client";
import { useMemo, useState } from "react";
import { IMarketerItem } from "./types";

/** First visible letter of a name, upper-cased (Latin) or as-is (Arabic). */
const initialOf = (name: string) =>
  (name.trim().charAt(0) || "#").toLocaleUpperCase();

/**
 * Client-side search + A–Z over the marketers already loaded by the page.
 * No new request and no query-string change: it only narrows what is shown.
 */
export function useMarketerDirectory(items: IMarketerItem[], locale: string) {
  const [query, setQuery] = useState("");
  const [letter, setLetter] = useState<string | null>(null);

  const letters = useMemo(
    () =>
      Array.from(new Set(items.map((m) => initialOf(m.name)))).sort((a, b) =>
        a.localeCompare(b, locale),
      ),
    [items, locale],
  );

  const q = query.trim().toLocaleLowerCase();
  const filtered = useMemo(
    () =>
      items
        .filter((m) => !letter || initialOf(m.name) === letter)
        .filter(
          (m) =>
            !q ||
            [m.name, m.specialty_en, m.specialty_ar, m.type_label]
              .filter(Boolean)
              .some((v) => String(v).toLocaleLowerCase().includes(q)),
        )
        .sort((a, b) => a.name.localeCompare(b.name, locale)),
    [items, letter, q, locale],
  );

  const isFiltering = !!q || !!letter;
  const reset = () => {
    setQuery("");
    setLetter(null);
  };

  return { query, setQuery, letter, setLetter, letters, filtered, isFiltering, reset };
}
