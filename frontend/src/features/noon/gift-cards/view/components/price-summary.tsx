"use client";

import { useTranslations } from "next-intl";
import { Button } from "@/src/components/ui/button";
import Price from "@/src/components/shared/Price";

type Props = {
  quantity: number;
  totalAmount: number;
  disabled: boolean;
  isSubmitting: boolean;
  onSubmit: () => void;
};

export default function PriceSummary({
  quantity,
  totalAmount,
  disabled,
  isSubmitting,
  onSubmit,
}: Props) {
  const t = useTranslations("giftCards");

  return (
    <div>
      <div className="flex items-center justify-between text-gray text-[15px]">
        <p className="font-medium">
          {quantity} {t("giftCard")}
        </p>
        <Price currentPrice={totalAmount} size="lg" />
      </div>
      <Button
        disabled={disabled}
        onClick={onSubmit}
        className="w-full h-12 rounded-xl bg-brand-600 font-bold text-white uppercase shadow-e1 transition-colors hover:bg-brand-700 disabled:opacity-50"
      >
        {isSubmitting ? t("purchasing") : t("proceedToBuy")}
      </Button>
    </div>
  );
}
