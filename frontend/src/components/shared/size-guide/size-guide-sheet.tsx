"use client";
import { RulerIcon } from "lucide-react";
import { useTranslations } from "next-intl";
import { Link } from "@/i18n/navigation";
import useLocale from "@/src/hooks/use-locale";
import {
  Sheet,
  SheetContent,
  SheetHeader,
  SheetTitle,
  SheetTrigger,
} from "@/src/components/ui/sheet";
import SizeGuideView from "./size-guide-view";
import { SizeGuide } from "./types";

/** "Size guide" link on the PDP that opens the vendor's size map in a side sheet. */
export default function SizeGuideSheet({ guide }: { guide: SizeGuide }) {
  const t = useTranslations("sizeGuide");
  const locale = useLocale();

  return (
    <Sheet>
      <SheetTrigger
        render={
          <button
            type="button"
            className="inline-flex items-center gap-1.5 rounded-full border border-brand-200 bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700 transition-colors hover:bg-brand-100 md:text-sm"
          />
        }
      >
        <RulerIcon className="size-4" />
        {t("open")}
      </SheetTrigger>
      <SheetContent
        side={locale === "ar" ? "left" : "right"}
        className="w-full sm:max-w-xl overflow-y-auto p-4"
      >
        <SheetHeader className="-mx-4 -mt-4 mb-1 border-b border-border-color bg-brand-50 px-4 py-4">
          <SheetTitle className="flex items-center gap-2 text-brand-900">
            <RulerIcon aria-hidden className="size-5 text-brand-600" />
            {guide.title[locale] || guide.title.en}
          </SheetTitle>
        </SheetHeader>
        <SizeGuideView guide={guide} />
        <Link
          href={`/size-guide/${guide.id}`}
          target="_blank"
          className="self-start text-sm font-semibold text-main underline underline-offset-4"
        >
          {t("openFullPage")}
        </Link>
      </SheetContent>
    </Sheet>
  );
}
