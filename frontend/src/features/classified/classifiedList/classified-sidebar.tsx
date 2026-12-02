"use client";

import React, { useState } from "react";
import { ChevronDown, Camera } from "lucide-react";
import { Link } from "@/i18n/navigation";
import { useTranslations } from "next-intl";
import useLocale from "@/src/hooks/use-locale";
import { IClassifiedCategoriesList } from "./helpers/types";

type props = {
  categories: IClassifiedCategoriesList[];
  selectedCtg?: string | null;
};

export default function ClassifiedSidebar({ categories, selectedCtg }: props) {
  const t = useTranslations("classified");
  const locale = useLocale();
  const [showMoreCategories, setShowMoreCategories] = useState(false);
  const selectedAndHasChild = categories?.find(
    (cat) =>
      (cat.id === selectedCtg && cat.children && cat.children.length) ||
      cat.children.find((child) => child.id === selectedCtg),
  );

  return (
    <aside className="w-full lg:w-[280px] xl:w-[300px] shrink-0 space-y-4 hidden lg:block">
      {/* 1. Categories Card */}
      <div className="rounded-xl border border-border-color bg-white p-4">
        <h3 className="mb-3 border-b border-border-color pb-2 text-sm font-bold text-gray-900">
          {t("categories")}
        </h3>

        <div className="text-xs space-y-2">
          <Link
            href="/classified"
            className="block text-gray-500 hover:text-brand-600 transition-colors"
          >
            {t("allCategories")}
          </Link>
          {selectedAndHasChild?.children && (
            <Link
              href={`/classified/${selectedAndHasChild.slug}`}
              className={`block text-gray-500 hover:text-brand-600 transition-colors ${selectedAndHasChild.id === selectedCtg ? "font-bold text-gray-900" : ""}`}
            >
              {selectedAndHasChild.name[locale]}
            </Link>
          )}

          {/* <div className="font-bold text-gray-900 pt-1">{t("autos")}</div> */}

          <div className="space-y-0.5 border-s border-border-color ps-2 pt-1">
            {(selectedAndHasChild?.children || categories)
              .slice(0, showMoreCategories ? categories.length : 5)
              .map((cat) => (
                <Link
                  href={`/classified/${cat.slug}`}
                  key={cat.id}
                  aria-current={cat.id === selectedCtg ? "page" : undefined}
                  className={`flex cursor-pointer items-center justify-between rounded-md px-2 py-1.5 text-xs transition-colors hover:bg-brand-50 hover:text-brand-700 ${
                    cat.id === selectedCtg ? "bg-brand-50 text-brand-800" : "text-gray-600"
                  }`}
                >
                  <span
                    className={
                      cat.id === selectedCtg ? "font-bold text-gray-900" : ""
                    }
                  >
                    {cat.name[locale]}
                  </span>
                  {typeof cat.product_count === "number" && (
                    <span className="text-[11px] tabular-nums text-gray-400">
                      {cat.product_count}
                    </span>
                  )}
                </Link>
              ))}
          </div>

          {categories.length > 5 && (
            <button
              type="button"
              onClick={() => setShowMoreCategories(!showMoreCategories)}
              className="text-xs text-brand-600 hover:underline flex items-center gap-1 pt-1 cursor-pointer"
            >
              <span>{showMoreCategories ? t("viewLess") : t("viewMore")}</span>
              <ChevronDown
                className={`w-3.5 h-3.5 transition-transform ${
                  showMoreCategories ? "rotate-180" : ""
                }`}
              />
            </button>
          )}
        </div>
      </div>

      {/* 3. Post Your Ad CTA Card */}
      <div className="rounded-xl bg-linear-to-br from-brand-700 to-brand-900 p-5 text-center text-white">
        <h3 className="text-sm font-bold">
          {t("wantToSeeYourStuff")}
        </h3>
        <p className="mt-1 text-xs leading-relaxed text-white/80">
          {t("wantToSeeYourStuffDesc")}
        </p>
        <Link href={`/profile`}>
          <button
            type="button"
            className="mt-4 w-full bg-white hover:bg-brand-50 active:bg-brand-100 text-brand-800 font-bold text-xs sm:text-sm py-2.5 px-4 rounded-lg flex items-center justify-center gap-2 shadow-sm transition-colors cursor-pointer"
          >
            <Camera className="w-4 h-4" />
            <span>{t("addNewListing")}</span>
          </button>
        </Link>
      </div>
    </aside>
  );
}
