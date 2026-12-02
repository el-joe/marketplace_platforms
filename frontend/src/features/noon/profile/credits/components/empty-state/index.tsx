import { getTranslations } from "next-intl/server";
import AccountEmptyState from "@/src/components/account/account-empty-state";
import { Button } from "@/src/components/ui/button";
import AddCreditsModal from "../add-credits-modal";

export default async function CreditsEmptyState() {
  const t = await getTranslations("profile");
  return (
    <AccountEmptyState
      className="mt-4"
      image="/images/profile/no-transactions.svg"
      imageAlt={t("transactionsEmptyTitle")}
      title={t("transactionsEmptyTitle")}
      message={t("transactionsEmptyMessage")}
      action={
        <AddCreditsModal
          trigger={
            <Button className="bg-brand-600 hover:bg-brand-700 text-white uppercase font-semibold px-8 h-11 rounded-[10px] md:w-md w-full">
              {t("addCredits")}
            </Button>
          }
        />
      }
    />
  );
}
