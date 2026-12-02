import { format } from "date-fns";
import Card from "@/src/components/shared/Card";
import Price from "@/src/components/shared/Price";
import type { WalletTransaction } from "../helpers/types";

type Props = {
  transactions: WalletTransaction[];
};

export default async function TransactionsList({ transactions }: Props) {
  return (
    <Card className="rounded-[14px] border border-gray-borders mt-4 divide-y divide-gray-borders">
      {transactions.map((transaction) => {
        const isCredit = transaction.type === "credit";

        return (
          <div
            key={transaction.id}
            className="flex items-center justify-between gap-3 px-4 py-4 md:px-5"
          >
            <div>
              <p className="text-sm font-semibold text-primary">{transaction.description}</p>
              <p className="text-sm text-gray mt-1">
                {format(
                  new Date(transaction.created_at),
                  "dd MMM yyyy, hh:mm a",
                )}
              </p>
            </div>
            <div className={`shrink-0 ${isCredit ? "text-emerald-700" : "text-red-700"}`}>
              {isCredit ? "+" : "-"}
              <Price
                currentPrice={transaction.amount}
                size="sm"
              />
            </div>
          </div>
        );
      })}
    </Card>
  );
}
