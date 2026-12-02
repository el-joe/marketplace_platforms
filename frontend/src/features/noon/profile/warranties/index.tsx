"use client";

import Image from "next/image";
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

  if (isLoading) {
    return (
      <div className="space-y-3">
        {[1, 2, 3].map((i) => (
          <Skeleton key={i} className="h-28 rounded-xl" />
        ))}
      </div>
    );
  }

  if (!data?.items?.length) {
    return (
      <div className="flex min-h-[70vh] flex-col items-center justify-center text-center">
        <Image src="/images/profile/claims.svg" alt="" width={321} height={231} />

        <h2 className="mt-6 text-2xl font-bold text-light">
          {t("noWarrantyPurchases")}
        </h2>
        <p className="mt-1 text-sm text-gray">{t("noWarrantyPurchasesMessage")}</p>
      </div>
    );
  }

  return (
    <div className="space-y-3">
      {data.items.map((purchase) => (
        <WarrantyCard key={purchase.id} purchase={purchase} />
      ))}
    </div>
  );
}
