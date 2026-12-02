"use client";

import AccountPageHeader from "@/src/components/account/account-page-header";
import AccountEmptyState from "@/src/components/account/account-empty-state";
import { useTranslations } from "next-intl";
import { useQuery } from "@tanstack/react-query";
import { Skeleton } from "@/src/components/ui/skeleton";
import { getWarrantyPurchases } from "@/src/features/noon/profile/warranty/api/warranty.actions";
import WarrantyCard from "./components/warranty-card";

export default function MyWarranties() {
  const t = useTranslations("profile");

  const { data, isLoading } = useQuery({
    queryKey: ["warranty-purchases"],
    queryFn: () => getWarrantyPurchases(1),
  });

  const header = <AccountPageHeader title={t("myWarranties")} />;

  if (isLoading) {
    return (
      <>
        {header}
        <div className="space-y-3">
          {[1, 2, 3].map((i) => (
            <Skeleton key={i} className="h-28 rounded-[14px]" />
          ))}
        </div>
      </>
    );
  }

  if (!data?.items?.length) {
    return (
      <>
        {header}
        <AccountEmptyState
          image="/images/profile/claims.svg"
          title={t("noWarrantyPurchases")}
          message={t("noWarrantyPurchasesMessage")}
        />
      </>
    );
  }

  return (
    <>
      {header}
      <div className="space-y-3">
        {data.items.map((purchase) => (
          <WarrantyCard key={purchase.id} purchase={purchase} />
        ))}
      </div>
    </>
  );
}
