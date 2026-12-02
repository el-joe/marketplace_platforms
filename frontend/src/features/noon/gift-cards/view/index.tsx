import { getLocale, getTranslations } from "next-intl/server";
import { ArrowLeftIcon, ArrowRightIcon } from "lucide-react";
import { Link } from "@/i18n/navigation";
import { Breadcrumb } from "@/src/components/ui/breadcrumb";
import GiftCardForm from "./components/gift-card-form";
import type { GiftCardBatch } from "../helpers/types";

type Props = {
  batch: GiftCardBatch;
};

export default async function GiftCardView({ batch }: Props) {
  const [t, locale] = await Promise.all([
    getTranslations("giftCards"),
    getLocale(),
  ]);
  const categoryLabel = locale === "ar" ? batch.title_ar : batch.title_en;

  const breadCrumbList = [
    { label: t("home"), href: "/" },
    { label: t("giftCards"), href: "/gift-cards" },
    { label: categoryLabel, href: "" },
  ];

  return (
    <div className="bg-gray-5">
    <div className="max-w-[1080px] container py-4 lg:py-6">
      <Breadcrumb list={breadCrumbList} />

      <Link
        href="/gift-cards"
        className="flex w-fit items-center gap-2 mt-3 mb-2 text-xl lg:text-2xl font-bold text-light hover:text-brand-700"
      >
        {locale === "ar" ? (
          <ArrowRightIcon className="size-5" />
        ) : (
          <ArrowLeftIcon className="size-5" />
        )}
        {categoryLabel}
      </Link>

      <GiftCardForm batch={batch} />
    </div>
    </div>
  );
}
