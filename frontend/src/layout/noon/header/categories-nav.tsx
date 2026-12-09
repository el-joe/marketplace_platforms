"use client";
import React, { useRef, useState, useMemo } from "react";
import { Swiper, SwiperSlide, useSwiper } from "swiper/react";
import { Button } from "@/src/components/ui/button";
import { ChevronLeftIcon, ChevronRightIcon } from "lucide-react";
import Image from "next/image";
import { useTranslations } from "next-intl";
import { Link } from "../../../../i18n/navigation";
import { useQuery } from "@tanstack/react-query";
import useLocale from "@/src/hooks/use-locale";
import { Skeleton } from "@/src/components/ui/skeleton";
import { ICategoryNavTree } from "./types";
import { Type } from "./types/category-nav-tree.type";
import { getCategoriesTreeService } from "./api/get";
import CategoryImage from "@/src/components/shared/category-image";
import { buildNavTree, NAV_TREE_LABELS } from "./helpers/build-nav-tree";
import { useStorefrontMarketersEnabled } from "@/src/hooks/use-storefront-marketers";

// ─── href helpers (unchanged) ─────────────────────────────────────────────────

function categoryHref(category: ICategoryNavTree): string {
  switch (category.type) {
    case Type.ClassiFied:
      // Virtual parent node → all classifieds; real node → category browse
      return category.id === "virtual-open-souq"
        ? "/classified"
        : `/classified/${category.slug}`;
    case Type.Travel:
      // Virtual parent node → Travel hub; real node → travel with category filter
      return category.id === "virtual-travel"
        ? "/travel"
        : category.slug
          ? `/travel?category=${category.slug}`
          : "/travel";
    case Type.Product:
    default:
      return `/${category.slug}`;
  }
}

function subCategoryHref(
  child: ICategoryNavTree,
  parent?: ICategoryNavTree,
): string {
  switch (child.type ?? parent?.type) {
    case Type.ClassiFied:
      return `/classified/${child.slug}`;
    case Type.Travel:
      return child.slug ? `/travel?category=${child.slug}` : "/travel";
    case Type.Product:
    default:
      return `/${child.slug}`;
  }
}

// ─── Component ────────────────────────────────────────────────────────────────

const CategoriesNav = () => {
  const [hoveredCategory, setHoveredCategory] =
    useState<null | ICategoryNavTree>(null);
  const timeoutRef = useRef<NodeJS.Timeout | null>(null);
  const locale = useLocale();
  const t = useTranslations("header.categoriesNav");
  const { data, isLoading } = useQuery({
    queryKey: ["categoriesTree"],
    queryFn: getCategoriesTreeService,
  });

  const marketersEnabled = useStorefrontMarketersEnabled();
  const navTree = useMemo(
    () => (data ? buildNavTree(data, NAV_TREE_LABELS, marketersEnabled) : []),
    [data, marketersEnabled],
  );

  return (
    <div
      className="w-full container hidden md:flex items-center gap-3 h-11 relative select-none"
      onMouseLeave={() => {
        if (timeoutRef.current) {
          clearTimeout(timeoutRef.current);
        }
        setHoveredCategory(null);
      }}
      // Keyboard path: focus opens a category's panel (see onFocus below),
      // Escape or tabbing out of the strip + panel closes it.
      onKeyDown={(e) => {
        if (e.key === "Escape" && hoveredCategory) {
          setHoveredCategory(null);
        }
      }}
      onBlur={(e) => {
        if (!e.currentTarget.contains(e.relatedTarget as Node | null)) {
          setHoveredCategory(null);
        }
      }}
    >
      {/* categories slide */}
      <Swiper
        slidesPerView={"auto"}
        freeMode
        className="flex-1 h-full px-4!"
        wrapperClass="items-center"
        spaceBetween={12}
      >
        {isLoading &&
          Array.from({ length: 12 }).map((_, i) => (
            <SwiperSlide key={i} className="w-fit! h-fit! px-2!">
              <Skeleton className="w-40 h-8" />
            </SwiperSlide>
          ))}
        {navTree.map((category, i) => (
          <SwiperSlide key={category.id ?? i} className="w-fit! h-fit!">
            <Link
              href={categoryHref(category)}
              aria-haspopup={category.children.length ? "true" : undefined}
              aria-expanded={
                category.children.length
                  ? hoveredCategory?.id === category.id
                  : undefined
              }
              className={`py-1 block border-b-2 border-transparent hover:border-brand-600 hover:text-brand-700 font-semibold transition-colors ${
                hoveredCategory?.id === category.id
                  ? "border-b-brand-600 text-brand-700"
                  : ""
              }`}
              onFocus={() => {
                if (timeoutRef.current) clearTimeout(timeoutRef.current);
                setHoveredCategory(category);
              }}
              onMouseEnter={() => {
                if (!hoveredCategory) {
                  timeoutRef.current = setTimeout(() => {
                    setHoveredCategory(category);
                  }, 300);
                } else {
                  setHoveredCategory(category);
                }
              }}
            >
              {category.name?.[locale]}
            </Link>
          </SwiperSlide>
        ))}
        <SwiperButtons />
      </Swiper>

      {/* category details dropdown */}
      <div
        className={`fixed top-26 inset-x-0 z-30 bg-black/35 h-screen ${
          hoveredCategory && hoveredCategory.children.length ? "" : "hidden"
        }`}
      >
        <div
          className="max-h-[calc(100vh-200px)] overflow-auto bg-white p-6 z-30 shadow-e2 border-t border-border-color"
          onMouseLeave={() => {
            setHoveredCategory(null);
          }}
        >
          <div className="flex items-stretch justify-between gap-5 h-full">
            {/* subcategories lists */}
            <div className="flex flex-col justify-between h-auto">
              {/* first level of subcategories */}
              <ul
                className={`${
                  !!hoveredCategory?.children.find((ch) => ch.children.length)
                    ? "flex gap-8"
                    : ""
                }`}
              >
                {hoveredCategory?.children.map((subCategory) => (
                  <li key={subCategory.id}>
                    <Link href={subCategoryHref(subCategory, hoveredCategory)}>
                      <h4
                        className={`${
                          subCategory.children.length
                            ? "font-bold text-primary hover:text-main"
                            : "hover:text-main"
                        } mb-3 transition-colors`}
                      >
                        {subCategory.name[locale]}
                      </h4>
                    </Link>
                    {/* second level of subcategories */}
                    <ul className="text-sm flex flex-col gap-2">
                      {subCategory.children.map((e) => (
                        <li key={e.id} className="text-light hover:text-main transition-colors">
                          <Link
                            href={subCategoryHref(e, subCategory)}
                            className="line-clamp-1"
                          >
                            {e.name[locale]}
                          </Link>
                        </li>
                      ))}
                    </ul>
                  </li>
                ))}
              </ul>

              {/* top brands — only for product categories */}
              {!!hoveredCategory?.brands?.length && (
                <div className="col-span-3 h-fit mt-auto">
                  <h4 className="font-semibold mb-3">{t("topBrands")}</h4>
                  <ul className="flex gap-4">
                    {hoveredCategory?.brands?.map((brand) => (
                      <li key={brand.id} className="flex flex-col items-center">
                        <Link
                          href={`/brand/${brand.slug}`}
                          className="w-24 h-16 relative rounded-lg border border-border-color bg-white transition-colors hover:border-brand-300"
                        >
                          {brand.logo_url ? (
                            <Image
                              src={brand.logo_url}
                              alt={brand.name[locale]}
                              fill
                              sizes="96px"
                              className="object-contain"
                            />
                          ) : (
                            <span className="flex size-full items-center justify-center text-xs font-semibold text-gray-500">
                              {brand.name[locale]}
                            </span>
                          )}
                        </Link>
                        <p className="text-light font-semibold text-sm">
                          {brand.name[locale]}
                        </p>
                      </li>
                    ))}
                  </ul>
                </div>
              )}
            </div>

            {/* image banner — only for product categories with an image */}
            {hoveredCategory?.image_url && (
              <Link
                href={categoryHref(hoveredCategory)}
                className="shrink-0 self-start"
              >
                <CategoryImage
                  src={hoveredCategory.image_url}
                  name={hoveredCategory.name?.[locale] ?? ""}
                  sizes="320px"
                  className="w-80 rounded-xl bg-white"
                />
              </Link>
            )}
          </div>
        </div>
      </div>
    </div>
  );
};

export default CategoriesNav;

const SwiperButtons = () => {
  const swiper = useSwiper();
  const t = useTranslations("header.categoriesNav");

  return (
    <div className="swiper-nav-btns">
      <Button
        aria-label={t("prev")}
        className={`${swiper.isBeginning ? "hidden" : ""} absolute -start-1 top-0 bg-white z-10 h-full items-center p-0!`}
        onClick={() => swiper.slidePrev()}
      >
        <ChevronLeftIcon className="rtl:rotate-180" />
      </Button>
      <Button
        aria-label={t("next")}
        className={`${swiper.isEnd ? "hidden" : ""} absolute -end-1 top-0 bg-white z-10 h-full items-center p-0!`}
        onClick={() => swiper.slideNext()}
      >
        <ChevronRightIcon className="rtl:rotate-180" />
      </Button>
    </div>
  );
};
