/** History filter chips (design board 05): all / in-store / online / redeemed / expired. */
export const HISTORY_FILTERS = [
  "all",
  "in_store",
  "online",
  "redeemed",
  "expired",
] as const;

export type HistoryFilter = (typeof HISTORY_FILTERS)[number];

/** The member QR is refreshed every 60 s (the server accepts it for 90 s, once). */
export const CARD_REFRESH_MS = 60_000;

/** Ledger movement types / statuses, labelled from the storefront locale files. */
export const TXN_TYPES = [
  "earn",
  "redeem",
  "expire",
  "reverse_earn",
  "reverse_redeem",
  "adjust",
  "signup_bonus",
  "referral_bonus",
  "migration_opening",
] as const;

export const TXN_STATUSES = ["pending", "available", "void"] as const;
