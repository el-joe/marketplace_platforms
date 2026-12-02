"use client";

import AccountPageHeader from "@/src/components/account/account-page-header";
import AccountEmptyState from "@/src/components/account/account-empty-state";
import { useTranslations } from "next-intl";
import { useQuery } from "@tanstack/react-query";
import { ChevronRight } from "lucide-react";
import { Link } from "@/i18n/navigation";
import StatusBadge, { toneFromVariant } from "@/src/components/account/status-badge";
import { Skeleton } from "@/src/components/ui/skeleton";
import {
  getWarrantyClaims,
  type WarrantyClaimStatus,
} from "@/src/features/noon/profile/warranty/api/warranty.actions";

const STATUS_VARIANT: Record<
  WarrantyClaimStatus,
  "blue" | "yellow" | "green" | "red" | "gray"
> = {
  submitted: "blue",
  under_review: "yellow",
  approved: "green",
  rejected: "red",
  resolved: "gray",
};

export default function WarrantyClaims() {
  const t = useTranslations("profile");

  const { data, isLoading } = useQuery({
    queryKey: ["warranty-claims"],
    queryFn: () => getWarrantyClaims(1),
  });

  const header = <AccountPageHeader title={t("warrantyClaims")} />;

  if (isLoading) {
    return (
      <>
        {header}
        <div className="space-y-3">
          {[1, 2, 3].map((i) => (
            <Skeleton key={i} className="h-20 rounded-[14px]" />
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
          title={t("noClaimsRequested")}
          message={t("noClaimsRequestedMessage")}
        />
      </>
    );
  }

  return (
    <>
    {header}
    <div className="space-y-3">
      {data.items.map((claim) => (
        <Link
          key={claim.id}
          href={`/warranty-claims/${claim.claim_number}`}
          className="flex items-center justify-between gap-3 rounded-[14px] border border-gray-borders bg-white p-4 transition-colors hover:border-brand-200 md:px-5"
        >
          <div className="flex flex-col gap-1">
            <span className="text-xs text-gray font-mono" dir="ltr">{claim.claim_number}</span>
            <span className="text-sm font-semibold text-primary">{claim.product.name ?? "—"}</span>
            <span className="text-xs text-gray">
              {t(`issueTypes.${claim.issue_type}`)}
            </span>
            <span className="text-xs text-gray">{claim.created_at.slice(0, 10)}</span>
          </div>
          <div className="flex items-center gap-2">
            <StatusBadge tone={toneFromVariant(STATUS_VARIANT[claim.status] ?? "gray")}>
              {t(`claimStatus.${claim.status}`)}
            </StatusBadge>
            <ChevronRight className="size-4 text-gray rtl:rotate-180" />
          </div>
        </Link>
      ))}
    </div>
    </>
  );
}
