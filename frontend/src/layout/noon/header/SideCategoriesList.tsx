"use client";
import React, { useMemo, useState } from "react";
import { Button } from "@/src/components/ui/button";
import {
  ChevronDown,
  ChevronLeft,
  ChevronRight,
  MenuIcon,
} from "lucide-react";
import {
  Sheet,
  SheetContent,
  SheetHeader,
  SheetTitle,
  SheetTrigger,
} from "@/src/components/ui/sheet";
import Logo from "@/src/components/shared/Logo";
import { useQuery } from "@tanstack/react-query";
// import { getCategoriesTree } from "@/src/services/get";
import { useTranslations } from "next-intl";
import useLocale from "@/src/hooks/use-locale";
import { Skeleton } from "@/src/components/ui/skeleton";
import { cn } from "@/src/lib/utils";
import { useRouter } from "../../../../i18n/navigation";
import { getCategoriesTreeService } from "./api/get";
import { ICategoryNavTree } from "./types";
import { categoryHref as subCategoryHref } from "@/src/features/noon/categories/helpers/category-href";
import {
  buildNavTree,
  isVirtualGroup,
  NAV_TREE_LABELS,
  VIRTUAL_CLASSIFIED_ID,
} from "./helpers/build-nav-tree";
import { useStorefrontMarketersEnabled } from "@/src/hooks/use-storefront-marketers";

/** Landing page of a virtual nav group. */
const groupHref = (group: ICategoryNavTree) =>
  group.id === VIRTUAL_CLASSIFIED_ID ? "/classified" : "/travel";

const SideCategoriesList = () => {
  const [selectedCategory, setSelectedCategory] = useState<ICategoryNavTree[]>(
    [],
  );
  const t = useTranslations("header");
  const locale = useLocale();
  const router = useRouter();
  const { data, isLoading } = useQuery({
    queryKey: ["categoriesTree"],
    queryFn: getCategoriesTreeService,
  });
  // Same grouping as the desktop nav: products, then Classifieds, Travel, Marketers.
  const marketersEnabled = useStorefrontMarketersEnabled();
  const navTree = useMemo(
    () => (data ? buildNavTree(data, NAV_TREE_LABELS, marketersEnabled) : []),
    [data, marketersEnabled],
  );
  const [expandedGroup, setExpandedGroup] = useState<string | null>(null);
  const [open, setOpen] = useState(false);
  // Close the drawer when a category is opened, so the new page is visible.
  const go = (href: string) => {
    setOpen(false);
    router.push(href);
  };
  return (
    <Sheet open={open} onOpenChange={setOpen}>
      <SheetTrigger
        render={
          <Button variant={"ghost"} className={"p-0"}>
            <MenuIcon className="size-5 md:hidden" />
          </Button>
        }
      />
      {/* Drawer opens from the reading-start edge: right in Arabic (RTL), left in LTR. */}
      <SheetContent
        side={locale === "ar" ? "right" : "left"}
        className="overflow-auto"
      >
        <SheetHeader>
          <SheetTitle className={"w-24"}>
            <Logo />
          </SheetTitle>
        </SheetHeader>
        <div className="px-4 pb-8 relative">
          {/* top parent category */}
          <div
            className={cn(
              "transition duration-500",
              !!selectedCategory.length &&
                "translate-x-[calc(-100%_-20px)] rtl:translate-x-[calc(100%_+20px)]",
            )}
          >
            <p className="text-base font-bold mb-3">{t("categories")}</p>
            <ul>
              {isLoading &&
                Array.from({ length: 12 }).map((e, i) => (
                  <li key={i}>
                    <Skeleton className="w-full h-6 my-3" />
                  </li>
                ))}
              {navTree.map((category) =>
                isVirtualGroup(category) ? (
                  // Classifieds / Travel: the sections open directly beneath the
                  // group row (not on a separate panel after the other entries).
                  <li key={category.id} className="border-b border-border">
                    <button
                      type="button"
                      aria-expanded={expandedGroup === category.id}
                      className="w-full py-3 flex justify-between items-center font-semibold text-start"
                      onClick={() =>
                        setExpandedGroup((current) =>
                          current === category.id ? null : category.id,
                        )
                      }
                    >
                      {category.name[locale]}
                      <ChevronDown
                        className={cn(
                          "size-4 transition-transform",
                          expandedGroup === category.id && "rotate-180",
                        )}
                      />
                    </button>
                    {expandedGroup === category.id && (
                      <ul className="pb-2 ps-3">
                        <li
                          className="py-2.5 text-sm font-semibold text-blue cursor-pointer"
                          onClick={() => go(groupHref(category))}
                        >
                          {t("viewAllSection")}
                        </li>
                        {category.children.map((child) => (
                          <li
                            key={child.id}
                            className="py-2.5 text-sm border-t border-border/60 cursor-pointer"
                            onClick={() =>
                              go(subCategoryHref(child, category))
                            }
                          >
                            {child.name[locale]}
                          </li>
                        ))}
                      </ul>
                    )}
                  </li>
                ) : (
                  <li
                    key={category.id}
                    className="py-3 border-b border-border flex justify-between items-center"
                    onClick={() => {
                      if (!!category.children.length) {
                        setSelectedCategory([category]);
                      } else {
                        go(subCategoryHref(category));
                      }
                    }}
                  >
                    {category.name[locale]}
                    {!!category.children.length &&
                      (locale === "ar" ? (
                        <ChevronLeft className="size-3" />
                      ) : (
                        <ChevronRight className="size-3" />
                      ))}
                  </li>
                ),
              )}
            </ul>
          </div>
          {/* chields category */}
          {selectedCategory.map((s, i) => (
            <div
              key={s.id}
              className={cn(
                "transition duration-500 absolute top-0 px-3 inset-x-0",
                i < selectedCategory.length - 1 &&
                  "translate-x-[calc(-100%_-20px)] rtl:translate-x-[calc(100%_+20px)]",
                i > selectedCategory.length &&
                  "translate-x-[calc(100%_+20px)] rtl:translate-x-[calc(-100%_-20px)]",
              )}
            >
              <p
                className="text-base font-bold mb-3 flex items-center"
                onClick={() => setSelectedCategory((p) => p.slice(0, -1))}
              >
                {locale == "ar" ? (
                  <ChevronRight className="size-5" />
                ) : (
                  <ChevronLeft className="size-5" />
                )}
                {selectedCategory.slice(-1)[0]?.name[locale]}
              </p>
              <ul>
                {isLoading &&
                  Array.from({ length: 12 }).map((e, i) => (
                    <li key={i}>
                      <Skeleton className="w-full h-6 my-3" />
                    </li>
                  ))}
                {selectedCategory.slice(-1)[0]?.children.map((category) => (
                  <li
                    key={category.id}
                    className="py-3 border-b border-border flex justify-between items-center"
                    onClick={() => {
                      if (!!category.children.length) {
                        setSelectedCategory((p) => [...p, category]);
                      } else {
                        go(
                          subCategoryHref(
                            category,
                            selectedCategory.slice(-1)[0],
                          ),
                        );
                      }
                    }}
                  >
                    {category.name[locale]}
                    {!!category.children.length &&
                      (locale === "ar" ? (
                        <ChevronLeft className="size-3" />
                      ) : (
                        <ChevronRight className="size-3" />
                      ))}
                  </li>
                ))}
              </ul>
            </div>
          ))}

          {/* <div
            className={cn(
              "transition delay-500",
              selectedCategory.length > 1 && "translate-x-[calc(-100%_-20px)]",
              selectedCategory.length < 1 && "translate-x-[calc(100%_+20px)]",
            )}
          >
            <p className="text-base font-bold">{data?.find(category=>category.id === selectedCategory)}</p>
            <ul>
              {isLoading &&
                Array.from({ length: 12 }).map((e, i) => (
                  <li key={i}>
                    <Skeleton className="w-full h-6 my-3" />
                  </li>
                ))}
              {data?.map((category) => (
                <li
                  key={category.id}
                  className="py-3 border-b border-border flex justify-between items-center"
                  onClick={() => setSelectedCategory([category.id])}
                >
                  {category.name}
                  {locale === "ar" ? (
                    <ChevronLeft className="size-3" />
                  ) : (
                    <ChevronRight className="size-3" />
                  )}
                </li>
              ))}
            </ul>
          </div> */}
        </div>
      </SheetContent>
    </Sheet>
  );
};

export default SideCategoriesList;
