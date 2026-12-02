import { getTranslations } from "next-intl/server";
import AccountPageHeader from "@/src/components/account/account-page-header";
import PaymentTransactionCard from "./components/payment-method-card";
import PaymentsEmptyState from "./components/empty-state";
import { getPaymentHistory } from "./api/payments.actions";

export default async function Payments() {
  const t = await getTranslations("profile");

  const history = await getPaymentHistory();

  const transactions = history?.items ?? [];

  return (
    <>
      <AccountPageHeader
        title={t("paymentsTitle")}
        subtitle={t("paymentsSubtitle")}
      />

      {transactions.length === 0 ? (
        <PaymentsEmptyState />
      ) : (
        <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3 md:gap-4">
          {transactions.map((transaction) => (
            <PaymentTransactionCard
              key={transaction.id}
              transaction={transaction}
            />
          ))}
        </div>
      )}
    </>
  );
}
