import { fetchInstance } from "@/src/lib/utils";
import type {
  ApiEnvelope,
  CardToken,
  LoyaltySummary,
  LoyaltyTransactionsPage,
  StorePurchase,
} from "../helpers/types";
import type { HistoryFilter } from "../helpers/constants";

/** Feature-only: GET /loyalty/summary — balance, tier progress, next expiry, member number. */
export async function getLoyaltySummary(): Promise<LoyaltySummary> {
  const envelope =
    await fetchInstance<ApiEnvelope<LoyaltySummary>>("/loyalty/summary");
  return envelope.data;
}

/** Feature-only: GET /loyalty/transactions — the localized points history. */
export async function getLoyaltyTransactions(
  filter: HistoryFilter = "all",
  page = 1,
): Promise<LoyaltyTransactionsPage> {
  return fetchInstance<LoyaltyTransactionsPage>(
    `/loyalty/transactions?filter=${filter}&page=${page}`,
  );
}

/** Feature-only: GET /loyalty/card-token — a fresh signed member QR (never the referral link). */
export async function getCardToken(): Promise<CardToken> {
  const envelope = await fetchInstance<ApiEnvelope<CardToken>>(
    "/loyalty/card-token",
  );
  return envelope.data;
}

/** Feature-only: GET /store-purchases — in-store receipts of the customer. */
export async function getStorePurchases(): Promise<StorePurchase[]> {
  const envelope =
    await fetchInstance<ApiEnvelope<StorePurchase[]>>("/store-purchases");
  return envelope.data;
}
