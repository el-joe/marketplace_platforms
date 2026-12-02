import { useTranslations } from "next-intl";
import { ChevronRight, ShieldCheck, Store, Hourglass } from "lucide-react";
import { Link } from "@/i18n/navigation";
import { Badge } from "@/src/components/ui/badge";
import type { WarrantyPurchase } from "@/src/features/noon/profile/warranty/api/warranty.actions";
import { STATUS_CONFIG } from "../helpers/constants";

export default function WarrantyCard({ purchase }: { purchase: WarrantyPurchase }) {
  const t = useTranslations("profile");
  const config = STATUS_CONFIG[purchase.status] ?? STATUS_CONFIG.expired;
  const providerName =
    purchase.provider?.type === "vendor"
      ? (purchase.provider.name ?? "—")
      : t("warrantyProviderPlatform");
  const features = purchase.plan.features ?? [];

  return (
    <div className="rounded-xl border border-border bg-white p-4 space-y-3">
      <div className="flex items-start justify-between gap-3">
        <div>
          <p className="text-sm font-semibold leading-snug">
            {purchase.product.name ?? t("unknownProduct")}
          </p>
          <p className="text-xs text-gray-500 mt-0.5">{purchase.product.sku}</p>
        </div>
        <Badge variant={config.variant} className="flex items-center gap-1 shrink-0">
          {config.icon}
          {t(`warrantyStatus.${purchase.status}`)}
        </Badge>
      </div>

      <div className="flex items-center gap-2">
        <ShieldCheck className="size-4 text-blue-500 shrink-0" />
        <span className="text-sm text-gray-700">
          {purchase.plan.name ?? t("unknownPlan")}
          {purchase.plan.duration_label ? ` · ${purchase.plan.duration_label}` : ""}
        </span>
      </div>

      <div className="flex items-center gap-2">
        <Store className="size-4 text-gray-400 shrink-0" />
        <span className="text-sm text-gray-700">
          {t("warrantyProvidedBy")}: {providerName}
        </span>
      </div>

      {(purchase.coverage_starts_at || purchase.coverage_ends_at) && (
        <div className="text-xs text-gray-400 flex flex-wrap gap-3">
          {purchase.coverage_starts_at && (
            <span>
              {t("coverageFrom")}: {purchase.coverage_starts_at}
            </span>
          )}
          {purchase.coverage_ends_at && (
            <span>
              {t("coverageUntil")}: {purchase.coverage_ends_at}
            </span>
          )}
        </div>
      )}

      {purchase.remaining && (
        <div className="flex items-center gap-2 text-sm font-medium text-green-700">
          <Hourglass className="size-4 shrink-0" />
          {purchase.remaining.months > 0
            ? t("warrantyRemainingMonths", {
                months: purchase.remaining.months,
                days: purchase.remaining.days,
              })
            : t("warrantyRemaining", { days: purchase.remaining.days })}
        </div>
      )}

      {purchase.status === "active" &&
        !purchase.coverage_started &&
        purchase.provider?.warranty_months &&
        purchase.coverage_starts_at && (
          <p className="text-xs text-gray-500">
            {t("warrantySellerFirst", {
              months: purchase.provider.warranty_months,
              date: purchase.coverage_starts_at,
            })}
          </p>
        )}

      {features.length > 0 && (
        <div>
          <p className="text-xs font-semibold text-gray-600 mb-1">
            {t("warrantyCoverageDetails")}
          </p>
          <ul className="list-disc ps-5 text-xs text-gray-600 space-y-0.5">
            {features.map((feature) => (
              <li key={feature}>{feature}</li>
            ))}
          </ul>
        </div>
      )}

      {purchase.is_claimable && (
        <Link
          href={`/warranty-claims/create?order_item_id=${purchase.order_item_id ?? ""}`}
          className="flex items-center justify-between rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-sm text-blue-600 font-medium hover:bg-blue-100 transition-colors"
        >
          <span>{t("fileWarrantyClaim")}</span>
          <ChevronRight className="size-4 rtl:rotate-180" />
        </Link>
      )}

      {purchase.status === "pending" && (
        <p className="text-xs text-gray-400 italic">{t("warrantyPendingNote")}</p>
      )}

      {purchase.status === "expired" && (
        <p className="text-xs text-gray-400 italic">{t("warrantyExpiredNote")}</p>
      )}
    </div>
  );
}
