"use client";
import { SparklesIcon } from "lucide-react";
import ProductCard from "@/src/components/shared/product-card";
import { cn } from "@/src/lib/utils";
import { IAssistantChatMessage } from "../helpers/use-assistant";

type Props = {
  message: IAssistantChatMessage;
  overBudgetLabel: string;
  onChip: (text: string) => void;
  onOpenProduct: () => void;
};

/** One chat bubble; assistant replies carry product cards (with the AI reason) and follow-up chips. */
export default function AssistantMessage({
  message,
  overBudgetLabel,
  onChip,
  onOpenProduct,
}: Props) {
  const isUser = message.role === "user";

  return (
    <div className={cn("flex flex-col gap-2", isUser ? "items-end" : "items-start")}>
      <div
        className={cn(
          "max-w-[85%] rounded-2xl px-3.5 py-2 text-sm leading-relaxed whitespace-pre-line",
          isUser
            ? "bg-blue-600 text-white! rounded-ee-sm"
            : message.isError
              ? "bg-red-50 text-red-700 rounded-es-sm"
              : "bg-muted text-foreground rounded-es-sm",
        )}
      >
        {!isUser && !message.isError && (
          <SparklesIcon className="me-1 inline size-3.5 text-amber-500 align-[-2px]" />
        )}
        {message.text}
      </div>

      {message.overBudget && (
        <p className="text-xs text-amber-700">{overBudgetLabel}</p>
      )}

      {!!message.items?.length && (
        <div className="-mx-1 flex w-full gap-3 overflow-x-auto px-1 pb-2 snap-x">
          {message.items.map((product) => (
            <div
              key={product.listing_id}
              className="snap-start shrink-0 w-40 flex flex-col gap-1.5 [&>div:first-child]:w-full"
              onClickCapture={(e) => {
                if ((e.target as HTMLElement).closest("a")) onOpenProduct();
              }}
            >
              <ProductCard productData={product} />
              {product.ai_reason && (
                <p className="text-[11px] leading-snug text-muted-foreground line-clamp-2">
                  {product.ai_reason}
                </p>
              )}
            </div>
          ))}
        </div>
      )}

      {!!message.chips?.length && (
        <div className="flex flex-wrap gap-2">
          {message.chips.map((chip) => (
            <button
              key={chip}
              type="button"
              onClick={() => onChip(chip)}
              className="rounded-full border border-primary/40 px-3 py-1 text-xs text-primary hover:bg-primary/5 cursor-pointer"
            >
              {chip}
            </button>
          ))}
        </div>
      )}
    </div>
  );
}
