import NawyCard from "@/src/features/noon/profile/nawy-card";
import {
  getLoyaltySummary,
  getLoyaltyTransactions,
  getStorePurchases,
} from "@/src/features/noon/profile/nawy-card/api/loyalty.actions";

export default async function NawyCardPage() {
  const [summary, history, purchases] = await Promise.all([
    getLoyaltySummary(),
    getLoyaltyTransactions(),
    getStorePurchases(),
  ]);

  return <NawyCard summary={summary} history={history} purchases={purchases} />;
}
