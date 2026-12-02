"use client";

import React, { useState } from "react";
import { useTranslations } from "next-intl";
import useLocale from "@/src/hooks/use-locale";
import { IClassifiedCategoriesList } from "./helpers/types";
import { Link } from "@/i18n/navigation";

interface CategoryTagsProps {
  categories: IClassifiedCategoriesList[];
  selectedCtg: string | null;
}

export default function CategoryTags({
  categories,
  selectedCtg,
}: CategoryTagsProps) {
  const t = useTranslations("classified");
  const locale = useLocale();
  const [showAll, setShowAll] = useState(false);

  return (
    <div className="mb-4 flex w-full flex-wrap items-center gap-2 overflow-x-auto pb-1 scrollbar-none">
      {categories.slice(0, showAll ? categories.length : 5).map((tag, idx) => {
        const label = tag.name[locale];
        const isSelected = selectedCtg === tag.id;
        return (
          <Link
            href={`/classified/${tag.slug}`}
            key={idx}
            type="button"
            aria-current={isSelected ? "page" : undefined}
            className={`inline-flex h-9 cursor-pointer items-center gap-2 whitespace-nowrap rounded-full border ps-1.5 pe-3.5 text-xs font-semibold transition-colors ${
              isSelected
                ? "border-brand-600 bg-brand-600 text-white shadow-e1"
                : "border-border-color bg-white text-gray-700 hover:border-brand-300 hover:text-brand-700"
            }`}
          >
            <span
              aria-hidden
              className={`relative flex size-6 shrink-0 items-center justify-center overflow-hidden rounded-full text-[11px] font-bold ${
                isSelected ? "bg-white/20" : "bg-brand-50 text-brand-700"
              }`}
            >
              {tag.image_url ? (
                // eslint-disable-next-line @next/next/no-img-element
                <img
                  src={tag.image_url}
                  alt=""
                  className="size-full object-cover"
                />
              ) : (
                // `icon` is an emoji in the API data; fall back to the initial.
                tag.icon || label?.charAt(0)
              )}
            </span>
            {label}
            {typeof tag.product_count === "number" && tag.product_count > 0 && (
              <span
                className={`tabular-nums ${isSelected ? "text-white/80" : "text-gray-400"}`}
              >
                {tag.product_count}
              </span>
            )}
          </Link>
        );
      })}
      {categories.length > 5 && (
        <button
          type="button"
          onClick={() => setShowAll(!showAll)}
          className="h-9 cursor-pointer whitespace-nowrap rounded-full border border-dashed border-brand-300 bg-white px-3.5 text-xs font-semibold text-brand-700 hover:bg-brand-50"
        >
          {showAll ? t("viewLess") : t("viewMore")}
        </button>
      )}
    </div>
  );
}
