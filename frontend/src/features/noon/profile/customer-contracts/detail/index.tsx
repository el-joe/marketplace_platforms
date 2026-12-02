import type { ReactNode } from "react";
import { getTranslations } from "next-intl/server";
import { Link } from "@/i18n/navigation";
import StatusBadge, { toneFromVariant } from "@/src/components/account/status-badge";
import Card from "@/src/components/shared/Card";
import LocalDateTime from "@/src/components/shared/local-date-time";
import type { MyContractDetail } from "@/src/services/customer-contracts";
import ContractDocument from "../components/contract-document";
import ContractDownloadButton from "../components/contract-download-button";
import { STATUS_VARIANT } from "../helpers/constants";

type Props = {
  contract: MyContractDetail;
};

export default async function CustomerContractDetail({ contract }: Props) {
  const t = await getTranslations("myContracts");

  const facts: [string, ReactNode][] = [
    [t("listing"), [contract.listing.title, contract.listing.number].filter(Boolean).join(" · ")],
    [t("category"), contract.category?.name ?? null],
    [t("country"), contract.country?.name ?? null],
    [t("purposeLabel"), t(`purpose.${contract.purpose}`)],
    [t("versionLabel"), t("version", { version: contract.template_version })],
    [t("signerName"), contract.signer_name],
    [t("acceptedAt"), <LocalDateTime key="acceptedAt" value={contract.signed_at} />],
  ];

  return (
    <div className="flex flex-col gap-4">
      <Link href="/my-contracts" className="text-sm text-blue underline w-fit">
        {t("back")}
      </Link>

      <div className="flex flex-wrap items-center gap-3">
        <h1 className="text-xl font-bold leading-[30px] text-primary md:text-[22px]">{contract.name}</h1>
        <StatusBadge tone={toneFromVariant(STATUS_VARIANT[contract.status])}>
          {t(`status.${contract.status}`)}
        </StatusBadge>
        {contract.download_url && (
          <ContractDownloadButton
            downloadUrl={contract.download_url}
            fileName={contract.file_name ?? `contract-${contract.listing.number ?? contract.id}.html`}
            label={t("download")}
            failedMessage={t("downloadFailed")}
            className="ms-auto"
          />
        )}
      </div>

      {contract.status === "superseded" && (
        <p className="text-sm text-gray">{t("supersededNote")}</p>
      )}

      <Card className="rounded-[14px] grid grid-cols-1 gap-3 p-4 border border-gray-borders sm:grid-cols-2">
        {facts
          .filter(([, value]) => value)
          .map(([label, value]) => (
            <div key={label} className="min-w-0">
              <p className="text-xs text-gray">{label}</p>
              <p className="text-sm font-medium wrap-break-word">{value}</p>
            </div>
          ))}
      </Card>

      <p className="text-xs text-gray">{t("recordedNote")}</p>

      <Card className="rounded-[14px] p-4 border border-gray-borders">
        <h2 className="mb-3 text-base font-semibold">{t("acceptedText")}</h2>
        <ContractDocument contract={contract} />
      </Card>
    </div>
  );
}
