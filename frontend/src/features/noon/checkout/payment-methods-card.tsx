"use client";
import Image from "next/image";
import { IPrepareCheckout } from "./types/checkout.type";
import { useTranslations } from "next-intl";
import useLocale from "@/src/hooks/use-locale";

type Props = {
  selectedPaymentMethod: string;
  methods: IPrepareCheckout["available_payment_gateways"];
  setPaymentMethod: (method: string) => void;
  total: number;
  walletBalance: number;
  codOnlyMessage?: string | null;
};

// Online card gateways — shown with an explicit "card payments accepted" note
// (required by Thawani's merchant activation checklist).
const CARD_GATEWAYS = ["thawani", "paytabs", "stripe"];

export default function PaymentMethodsCard({
  methods,
  selectedPaymentMethod,
  setPaymentMethod,
  total,
  walletBalance,
  codOnlyMessage,
}: Props) {
  const t = useTranslations("checkout");
  const locale = useLocale();

  return (
    <div className="p-3 bg-white rounded-2xl">
      <h3 className="text-base font-semibold mb-3">{t("payWith")}</h3>
      {codOnlyMessage && (
        <p className="text-sm text-gray mb-3">{codOnlyMessage}</p>
      )}
      <div className="flex flex-col gap-2">
        {(methods ?? []).map((m) => {
          const isWallet = m.gateway_code === "wallet";
          const walletTooLow = isWallet && total > walletBalance;
          const unavailableReason =
            m.is_available === false ? m.unavailable_reason : null;
          const isDisabled = walletTooLow || m.is_available === false;
          const isCard = CARD_GATEWAYS.includes(m.gateway_code);

          return (
            <div
              key={m.id}
              className={`${m.id === selectedPaymentMethod && !isDisabled ? "bg-light-green border border-blue-2" : "bg-gray-2"} ${isDisabled ? "opacity-50 cursor-not-allowed" : "cursor-pointer"} p-3 flex items-center gap-3 rounded-xl`}
              onClick={() => !isDisabled && setPaymentMethod(m.id)}
            >
              {m?.image_url ? (
                <Image
                  src={m.image_url}
                  alt={m?.display_name[locale] || ""}
                  width={210}
                  height={120}
                  className="w-16 aspect-video object-contain"
                />
              ) : (
                <span aria-hidden className="w-16 aspect-video rounded-md bg-white/70" />
              )}
              <div>
                <p className="text-base font-semibold mb-1">
                  {m.display_name[locale]}
                </p>
                <p
                  className={
                    isDisabled ? "text-red text-sm" : "text-gray text-sm"
                  }
                >
                  {walletTooLow
                    ? t("insufficientWalletBalance")
                    : isDisabled
                      ? unavailableReason || m.display_name[locale]
                      : isCard
                        ? t("cardPaymentsAccepted")
                        : m.display_name[locale]}
                </p>
              </div>
            </div>
          );
        })}
      </div>
    </div>
  );
}
