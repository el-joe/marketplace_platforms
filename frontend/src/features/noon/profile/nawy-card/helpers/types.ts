export type LoyaltyTier = {
  code: string;
  name: string;
  name_ar?: string;
  name_en?: string;
  min_points: number;
  multiplier: number;
  color: string;
  benefits: string | null;
  points_needed?: number;
};

export type LoyaltySummary = {
  enabled: boolean;
  currency?: string;
  balance?: number;
  pending?: number;
  balance_value?: number;
  point_value?: number;
  earn_rate?: number;
  instore_earn_rate?: number;
  min_redeem?: number;
  max_redeem_pct?: number;
  expiry_months?: number | null;
  qualifying_points?: number;
  tier?: LoyaltyTier | null;
  next_tier?: LoyaltyTier | null;
  tier_progress_pct?: number;
  next_expiry?: { date: string | null; points: number };
  member_number: string;
  member_since?: string | null;
};

export type LoyaltyTransaction = {
  id: string;
  type: string;
  label: string;
  status: "pending" | "available" | "void";
  status_label: string;
  channel: "online" | "in_store" | "system" | "admin";
  points: number;
  balance_after: number;
  store: string | null;
  reference: string | null;
  expires_at: string | null;
  created_at: string;
};

export type LoyaltyTransactionsPage = {
  data: LoyaltyTransaction[];
  meta: {
    current_page: number;
    last_page: number;
    total: number;
    filter: string;
  };
};

export type CardToken = {
  token: string;
  expires_at: string;
  ttl_seconds: number;
  qr_svg: string;
};

export type StorePurchase = {
  sale_number: string;
  store: string | null;
  status: string;
  status_label: string;
  currency: string;
  total: number;
  points_earned: number;
  points_redeemed: number;
  items_count: number;
  created_at: string;
};

export type ApiEnvelope<T> = { success: boolean; data: T };
