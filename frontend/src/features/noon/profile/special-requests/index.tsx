"use client";

import { useQuery } from "@tanstack/react-query";
import { useTranslations } from "next-intl";
import { ChevronRight } from "lucide-react";
import { Link } from "@/i18n/navigation";
import StatusBadge, { toneFromVariant } from "@/src/components/account/status-badge";
import { Button } from "@/src/components/ui/button";
import AccountPageHeader from "@/src/components/account/account-page-header";
import AccountEmptyState from "@/src/components/account/account-empty-state";
import { Skeleton } from "@/src/components/ui/skeleton";
import useLocale from "@/src/hooks/use-locale";
import { getSpecialRequests } from "./api/special-requests.actions";
import { STATUS_VARIANT } from "./helpers/constants";
import { useRequestActions } from "./helpers/use-request-actions";

export default function SpecialRequests() {
  const t = useTranslations("specialRequests");
  const locale = useLocale();
  const { closeRequest, isClosing } = useRequestActions();

  const { data, isLoading } = useQuery({
    queryKey: ["special-requests"],
    queryFn: () => getSpecialRequests(),
  });

  return (
    <div className="space-y-3">
      <AccountPageHeader
        title={t("myRequests")}
        className="mb-2"
        actions={
          <Button
            render={<Link href="/special-requests/create" />}
            nativeButton={false}
            className="h-10 rounded-[10px] bg-brand-600 px-5 font-semibold text-white hover:bg-brand-700"
          >
            {t("newRequest")}
          </Button>
        }
      />

      {isLoading && [1, 2, 3].map((i) => <Skeleton key={i} className="h-20 rounded-[14px]" />)}

      {!isLoading && !data?.data?.length && (
        <AccountEmptyState title={t("empty")} />
      )}

      {data?.data?.map((r) => (
        <div
          key={r.id}
          className="flex flex-wrap items-center justify-between gap-3 rounded-[14px] border border-gray-borders bg-white p-4 md:px-5"
        >
          <Link href={`/special-requests/${r.id}`} className="min-w-0 flex-1 basis-56 space-y-1">
            <span className="block text-sm font-semibold text-primary">
              {(locale === "ar" && r.title_ar) || r.title_en}
            </span>
            <span className="block text-xs text-gray">
              {(locale === "ar" && r.category?.name_ar) || r.category?.name_en}
              {"\u00B7"}
              {r.city
                ? (locale === "ar" && r.city.name_ar) || r.city.name_en
                : t("allCities")}
            </span>
            <span className="block text-xs text-gray">{r.created_at.slice(0, 10)}</span>
          </Link>
          <StatusBadge tone={toneFromVariant(STATUS_VARIANT[r.status] ?? "gray")}>
            {t(`status.${r.status}`)}
          </StatusBadge>
          {r.status !== "closed" && (
            <Button
              variant="outline"
              disabled={isClosing}
              onClick={() => closeRequest(r.id)}
            >
              {t("close")}
            </Button>
          )}
          <ChevronRight className="size-4 text-gray rtl:rotate-180" />
        </div>
      ))}
    </div>
  );
}
