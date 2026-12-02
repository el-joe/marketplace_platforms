"use client";
import { Button } from "@/src/components/ui/button";
import React from "react";
import useLocale from "@/src/hooks/use-locale";
import { Name } from "@/types/globals";
import { Link } from "@/i18n/navigation";
import { useTranslations } from "next-intl";
import { pickLocalized } from "../helpers/pick-localized";
import { ChevronRight } from "lucide-react";
import { sectionHeadingClass } from "./section-styles";

type Props = {
  title: string | Name;
  showVewAllButton?: boolean;
  viewAllUrl?: string | null;
};

const SectionTitle = ({ title, showVewAllButton, viewAllUrl }: Props) => {
  const locale = useLocale();
  const t = useTranslations("home");

  const resolvedTitle =
    typeof title === "string"
      ? title
      : pickLocalized(title as Name, locale);

  return (
    <div className="mb-3 flex items-center justify-between gap-3 lg:mb-4">
      <h2 className={`flex-1 ${sectionHeadingClass}`}>
        {resolvedTitle}
      </h2>
      {showVewAllButton && viewAllUrl && (
        <Link href={viewAllUrl} className="shrink-0">
          <Button
            variant={"ghost"}
            className="h-8 gap-1 rounded-full bg-brand-50 px-3 text-sm font-semibold text-brand-700 hover:bg-brand-100 hover:text-brand-800"
          >
            {t("viewAll")}
            <ChevronRight className="size-4 rtl:rotate-180" aria-hidden />
          </Button>
        </Link>
      )}
    </div>
  );
};

export default SectionTitle;
