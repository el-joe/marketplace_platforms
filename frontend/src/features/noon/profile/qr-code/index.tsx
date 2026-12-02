import { getTranslations } from "next-intl/server";
import Image from "next/image";
import Card from "@/src/components/shared/Card";
import { getQrCode } from "./api/qr-code.actions";
import CopyReferralLink from "./components/copy-referral-link";

export default async function QrCode() {
  const t = await getTranslations("profile");

  let qrCode = null;
  try {
    qrCode = await getQrCode();
  } catch {
    // QR code not yet generated or fetch failed — show empty state
  }

  return (
    <>
      <h1 className="text-xl font-bold leading-[30px] text-primary md:text-[22px]">{t("qrCodeTitle")}</h1>
      <p className="mt-1 text-sm text-gray">{t("qrCodeSubtitle")}</p>

      <Card className="rounded-[14px] border border-gray-borders mt-4 flex flex-col items-center gap-4 p-6 md:p-8">
        {qrCode?.qr_url ? (
          <>
            <div className="relative size-39.5 shrink-0">
              <Image
                src={qrCode.qr_url}
                alt={t("qrCodeTitle")}
                fill
                className="object-contain h-full w-full"
              />
            </div>

            <div className="text-center">
              <p className="text-xs text-gray mb-1">{t("referralCodeLabel")}</p>
              <span className="font-mono font-bold text-lg tracking-widest text-primary">
                {qrCode.referral_code}
              </span>
            </div>

            <div className="w-full max-w-sm">
              <CopyReferralLink referralLink={qrCode.referral_link} />
            </div>
          </>
        ) : (
          <p className="text-gray text-sm py-8">{t("qrCodeUnavailable")}</p>
        )}
      </Card>
    </>
  );
}
