import { getTranslations } from "next-intl/server";
import { ChevronRight } from "lucide-react";
import { Button } from "@/src/components/ui/button";
import Card from "@/src/components/shared/Card";
import Image from "next/image";
import AccountPageHeader from "@/src/components/account/account-page-header";
import CreditsEmptyState from "./components/empty-state";
import TransactionsList from "./components/transactions-list";
import WithdrawToBank from "./components/withdraw-to-bank";
import AddCreditsModal from "./components/add-credits-modal";
import { GiftCardWallet, Wallet, WalletTransaction } from "./helpers/types";

interface Props {
  wallet: Wallet;
  transactions: WalletTransaction[];
  giftCardWallets: GiftCardWallet[];
}

export default async function Credits({
  wallet,
  transactions,
  giftCardWallets,
}: Props) {
  const t = await getTranslations("profile");

  const isEmpty = transactions.length === 0;

  return (
    <>
      <AccountPageHeader
        title={t("creditsTitle")}
        className="mb-4"
        actions={
        <WithdrawToBank
          wallet={wallet}
          trigger={
            <Button
              variant="outline"
              className="rounded-[10px] h-10 px-4 gap-1 text-sm font-semibold bg-white border-gray-borders"
            >
              {t("withdrawToBank")}
              <ChevronRight className="size-4 rtl:rotate-180" />
            </Button>
          }
        />
        }
      />

      <Card className="rounded-[14px] border border-gray-borders overflow-hidden">
        <div className="px-4 py-5 md:px-5">
          <p className="text-sm text-gray">{t("availableBalance")}</p>
          <div className="flex items-baseline gap-1 mt-2 font-bold text-primary" dir="ltr">
            <span className="text-2xl">{wallet.currency}</span>
            <span className="text-3xl md:text-4xl">{wallet.balance.toFixed(2)}</span>
          </div>
        </div>

        <AddCreditsModal
          trigger={
            <button className="w-full flex items-center justify-between bg-brand-800 hover:bg-brand-900 transition-colors text-white px-4 md:px-5 h-14 cursor-pointer">
              <span className="flex items-center gap-1 font-semibold">
                {t("redeemGiftcards")}
                <Image
                  src="/images/profile/redeem-giftcards-push.svg"
                  alt={t("redeemGiftcards")}
                  width={32}
                  height={32}
                />
              </span>
              <ChevronRight className="size-5 rtl:rotate-180" />
            </button>
          }
        />
      </Card>

      {giftCardWallets.length > 0 && (
        <Card className="rounded-[14px] border border-gray-borders mt-4 px-4 md:px-5 py-5">
          <p className="text-sm text-gray mb-2">{t("giftcardsAndVouchers")}</p>
          <div className="flex flex-col gap-1">
            {giftCardWallets.map((giftCardWallet) => (
              <div
                key={giftCardWallet.currency_code}
                className="flex items-center justify-between"
              >
                <span className="text-sm text-gray">
                  {giftCardWallet.currency_code}
                </span>
                <span className="font-semibold text-light">
                  {giftCardWallet.balance_display}
                </span>
              </div>
            ))}
          </div>
        </Card>
      )}

      {isEmpty ? (
        <CreditsEmptyState />
      ) : (
        <TransactionsList transactions={transactions} />
      )}
    </>
  );
}
