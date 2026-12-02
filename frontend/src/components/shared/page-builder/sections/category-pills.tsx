"use client";
import React from "react";
import { Link } from "@/i18n/navigation";
import useLocale from "@/src/hooks/use-locale";
import { Block } from "../types";
import SectionTitle from "./section-title";
import CategoryImage from "@/src/components/shared/category-image";

/**
 * Page-builder `category_pills` block: a horizontal row of category chips.
 * The backend fills `categories` with the block's hand-picked categories, or —
 * when none are picked — the categories flagged "Featured (homepage)" in admin.
 */
export const CategoryPills = ({ data }: { data: Block }) => {
  const locale = useLocale();
  const categories = data?.categories ?? [];

  if (categories.length === 0) return null;

  const title = data?.title;
  const hasTitle = !!(title?.en || title?.ar);

  return (
    <div>
      {hasTitle && <SectionTitle title={title!} />}
      <ul className="flex gap-3 overflow-x-auto pb-2 [scrollbar-width:none] lg:gap-4">
        {categories.map((category) => {
          const name = category.name?.[locale] || category.name?.en || "";
          return (
            <li key={category.id} className="shrink-0">
              <Link
                href={`/${category.slug}`}
                className="group flex w-24 flex-col items-center gap-2 text-center lg:w-28"
              >
                <CategoryImage
                  src={category.image_url}
                  name={name}
                  shape="circle"
                  sizes="(min-width: 1024px) 96px, 80px"
                  className="size-20 bg-gray-2 ring-1 ring-border-color transition-shadow duration-200 group-hover:shadow-e2 group-hover:ring-brand-300 lg:size-24"
                />
                <span className="line-clamp-2 text-xs font-semibold text-light transition-colors group-hover:text-brand-700 lg:text-sm">
                  {name}
                </span>
              </Link>
            </li>
          );
        })}
      </ul>
    </div>
  );
};

export default CategoryPills;
