/** Photo formats accepted for virtual try-on (max 10 MB). */
export const TRY_ON_ACCEPT = "image/jpeg,image/png,image/webp,image/heic,image/heif";
export const TRY_ON_MAX_BYTES = 10 * 1024 * 1024;
/** How often the result is polled while the AI job runs. */
export const TRY_ON_POLL_MS = 3000;
/** Stop polling after this long (the job's own timeout is ~3 minutes). */
export const TRY_ON_POLL_LIMIT_MS = 4 * 60 * 1000;
export const TRY_ON_TYPES = ["glasses", "watch", "apparel", "abaya", "shoes"] as const;
