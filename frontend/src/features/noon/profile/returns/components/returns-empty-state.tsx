import { getTranslations } from "next-intl/server";
import AccountEmptyState from "@/src/components/account/account-empty-state";

export default async function ReturnsEmptyState() {
  const t = await getTranslations("profile");
  return (
    <AccountEmptyState
      image="/images/profile/no-returns-found.svg"
      imageAlt={t("noReturnsRequested")}
      title={t("noReturnsRequested")}
      message={t("noReturnsRequestedMessage", { period: t("last3Months") })}
    />
  );
}
