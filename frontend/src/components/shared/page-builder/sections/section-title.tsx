"use client";
import { Button } from "@/src/components/ui/button";
import React from "react";
import useLocale from "@/src/hooks/use-locale";
import { Name } from "@/types/globals";
import { Link } from "@/i18n/navigation";
import { useTranslations } from "next-intl";
import { pickLocalized } from "../helpers/pick-localized";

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
    <div className="flex items-center justify-between my-4">
      <h2 className="text-light flex-1 font-bold text-lg md:text-xl xl:text-2xl">
        {resolvedTitle}
      </h2>
      {showVewAllButton && viewAllUrl && (
        <Link href={viewAllUrl}>
          <Button variant={"outline"}>{t("viewAll")}</Button>
        </Link>
      )}
    </div>
  );
};

export default SectionTitle;
