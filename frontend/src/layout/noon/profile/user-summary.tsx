"use client";
import { useTranslations } from "next-intl";
import { useAuth } from "@/src/hooks/use-auth";
import { cn } from "@/src/lib/utils";

/** Avatar + greeting + email + profile completion. `compact` = mobile bar row. */
export default function UserSummary({ compact = false }: { compact?: boolean }) {
  const t = useTranslations("profile");

  const { profile } = useAuth();

  const splitUserName = profile?.name?.split(" ") as string[];

  const completion = profile?.profile_completion?.percentage;

  return (
    <div className={cn(!compact && "px-1 pb-4")}>
      <div className="flex items-center gap-3">
        <div
          className={cn(
            "flex shrink-0 items-center justify-center rounded-full bg-brand-800 font-semibold uppercase text-white",
            compact ? "size-9 text-xs" : "size-11 text-sm",
          )}
          aria-hidden="true"
        >
          {splitUserName?.[0]?.[0]}
          {splitUserName?.[1]?.[0]}
        </div>
        <div className="min-w-0 flex-1">
          <p className="truncate text-sm font-semibold text-primary">
            {t("greeting", { name: splitUserName?.[0] })}
          </p>
          <p className="truncate text-xs text-gray">
            <bdi>{profile?.email}</bdi>
          </p>
        </div>
        {compact && (
          <span className="shrink-0 rounded-full bg-brand-50 px-2 py-0.5 text-xs font-semibold text-brand-700">
            {completion}%
          </span>
        )}
      </div>
      {!compact && (
        <>
          <div className="mt-3 flex items-center gap-2">
            <p className="text-xs text-light">{t("profileCompletion")}</p>
            <span className="rounded-full bg-brand-50 px-2 py-0.5 text-xs font-semibold text-brand-700">
              {completion}%
            </span>
          </div>
          <div className="mt-2 h-1.5 overflow-hidden rounded-full bg-gray-2">
            <div
              className="h-full rounded-full bg-brand-600"
              style={{ width: `${completion}%` }}
            />
          </div>
        </>
      )}
    </div>
  );
}
