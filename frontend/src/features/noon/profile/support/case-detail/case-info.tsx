import { useTranslations } from "next-intl";
import Card from "@/src/components/shared/Card";
import StatusBadge, { toneFromVariant } from "@/src/components/account/status-badge";
import { Separator } from "@/src/components/ui/separator";
import type { CaseDetails } from "../types";
import { priorityVariant, statusVariant } from "../case-status";
import LocalDateTime from "@/src/components/shared/local-date-time";

type Props = {
  data: CaseDetails;
};

function InfoRow({ label, value }: { label: string; value: React.ReactNode }) {
  return (
    <div>
      <p className="text-xs text-gray uppercase tracking-wide mb-1">{label}</p>
      <div className="text-sm font-semibold text-primary">{value}</div>
    </div>
  );
}

export default function CaseInfo({ data }: Props) {
  const t = useTranslations("support");

  return (
    <Card className="rounded-[14px] border border-gray-borders p-4 md:p-5 flex flex-col gap-4 lg:sticky lg:top-6">
      <div>
        <p className="text-xs text-gray uppercase tracking-wide mb-1">
          {data.mode === "ticket" ? t("columns.number") : t("columns.number")}
        </p>
        <h2 className="text-base font-semibold text-primary">
          {data.mode === "ticket" ? data.ticket_number : data.dispute_number}
        </h2>
      </div>

      <StatusBadge tone={toneFromVariant(statusVariant(data.status))} className="w-fit">
        {t(`status.${data.status}`)}
      </StatusBadge>

      <Separator />

      {data.mode === "ticket" ? (
        <>
          <InfoRow label={t("columns.subject")} value={data.subject} />
          <InfoRow
            label={t("columns.category")}
            value={t(`category.${data.category}`)}
          />
          <InfoRow
            label={t("columns.priority")}
            value={
              <StatusBadge tone={toneFromVariant(priorityVariant(data.priority))}>
                {t(`priority.${data.priority}`)}
              </StatusBadge>
            }
          />
        </>
      ) : (
        <>
          <InfoRow label={t("columns.order")} value={data.order_number} />
          <InfoRow
            label={t("columns.reason")}
            value={t(`reason.${data.reason}`)}
          />
          <InfoRow label={t("columns.description")} value={data.description} />
          {data.resolution && (
            <InfoRow
              label={t("resolution")}
              value={t(`resolutionType.${data.resolution}`)}
            />
          )}
          {data.compensation && (
            <InfoRow label={t("compensation")} value={data.compensation} />
          )}
          {data.resolution_notes && (
            <InfoRow
              label={t("resolutionNotes")}
              value={
                <span className="font-normal text-light">
                  {data.resolution_notes}
                </span>
              }
            />
          )}
        </>
      )}

      <Separator />

      <InfoRow
        label={t("createdAt")}
        value={<LocalDateTime value={data.created_at} />}
      />
      {data.resolved_at && (
        <InfoRow
          label={t("resolvedAt")}
          value={<LocalDateTime value={data.resolved_at} />}
        />
      )}
    </Card>
  );
}
