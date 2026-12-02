import { getTranslations } from "next-intl/server";
import Card from "@/src/components/shared/Card";
import LoyaltyCard from "./components/loyalty-card";
import PointsHistory from "./components/points-history";
import StorePurchases from "./components/store-purchases";
import { HISTORY_FILTERS, TXN_STATUSES, TXN_TYPES } from "./helpers/constants";
import type {
  LoyaltySummary,
  LoyaltyTransactionsPage,
  StorePurchase,
} from "./helpers/types";

type Props = {
  summary: LoyaltySummary;
  history: LoyaltyTransactionsPage;
  purchases: StorePurchase[];
};

/** M1-02: Profile → Nawy card & points (web, AR/EN, mobile-first). */
export default async function NawyCard({ summary, history, purchases }: Props) {
  const t = await getTranslations("nawyCard");

  return (
    <>
      <h1 className="text-xl font-bold leading-[30px] text-primary md:text-[22px]">{t("title")}</h1>
      <p className="mt-1 text-sm text-gray">{t("subtitle")}</p>

      <div className="mt-4 flex flex-col lg:flex-row gap-4 items-start">
        <LoyaltyCard summary={summary} />
        <Card className="rounded-[14px] border border-gray-borders w-full lg:flex-1 p-4 space-y-2 text-sm">
          <p className="font-semibold text-light">{t("howItWorks")}</p>
          <p className="text-gray">
            {t("earnRule", {
              rate: summary.earn_rate ?? 0,
              currency: summary.currency ?? "",
            })}
          </p>
          <p className="text-gray">
            {t("redeemRule", {
              value: Number(((summary.point_value ?? 0) * 100).toFixed(2)),
              currency: summary.currency ?? "",
              min: summary.min_redeem ?? 0,
              pct: summary.max_redeem_pct ?? 0,
            })}
          </p>
          {summary.expiry_months ? (
            <p className="text-gray">
              {t("expiryRule", { months: summary.expiry_months })}
            </p>
          ) : null}
          <p className="rounded-[10px] bg-section-bg text-main p-3 text-xs font-semibold">
            {t("inStoreHint")}
          </p>
          {summary.tier?.benefits && (
            <p className="text-gray">{summary.tier.benefits}</p>
          )}
        </Card>
      </div>

      <PointsHistory
        initial={history.data}
        lastPage={history.meta.last_page}
        labels={{
          title: t("history"),
          empty: t("emptyHistory"),
          loadMore: t("loadMore"),
          expires: t("expires"),
          types: Object.fromEntries(
            TXN_TYPES.map((key) => [key, t(`types.${key}`)]),
          ),
          statuses: Object.fromEntries(
            TXN_STATUSES.map((key) => [key, t(`statuses.${key}`)]),
          ),
          filters: Object.fromEntries(
            HISTORY_FILTERS.map((key) => [key, t(`filters.${key}`)]),
          ),
        }}
      />

      <StorePurchases purchases={purchases} />
    </>
  );
}
