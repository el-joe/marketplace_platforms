import { getTranslations } from "next-intl/server";
import AccountEmptyState from "@/src/components/account/account-empty-state";

export default async function PaymentsEmptyState() {
  const t = await getTranslations("profile");
  return (
    <AccountEmptyState
      image="/images/profile/no-payment.svg"
      imageAlt={t("paymentsEmptyMessage")}
      title={t("paymentsEmptyTitle")}
      message={t("paymentsEmptyMessage")}
    />
  );
}
