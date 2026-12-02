import CurrencySymbol from "@/src/components/shared/CurrencySymbol";
import { cn } from "@/src/lib/utils";
import type { Product } from "@/types/globals";

type Props = {
  product: Pick<Product, "price" | "compare_at_price" | "currency">;
  /** Size of the selling price. */
  size?: "md" | "xl";
  className?: string;
};

/**
 * Currency · price · struck was-price, as on the deal cards (the was-price only
 * shows when it is higher). Price 20 / 1.2 bold (Cairo 1.3), row gap 6.
 */
export function PriceLine({ product, size = "md", className }: Props) {
  const price = Number(product.price) || 0;
  const was = Number(product.compare_at_price) || 0;
  return (
    <div
      className={cn(
        "flex items-center gap-1.5 overflow-hidden whitespace-nowrap text-[#16181e]",
        className,
      )}
    >
      <span className="shrink-0 text-xs leading-[18px]">
        <CurrencySymbol code={product.currency} imageClassName="h-3" />
      </span>
      <span
        dir="ltr"
        className={cn(
          "shrink-0",
          size === "xl"
            ? "text-[32px] leading-[1.15] font-extrabold rtl:leading-[1.3]"
            : "text-xl leading-[1.2] font-bold rtl:leading-[1.3]",
        )}
      >
        {price.toLocaleString("en")}
      </span>
      {was > price && (
        <span
          dir="ltr"
          className="shrink-0 text-xs leading-[1.35] text-[#7e859b] line-through rtl:leading-[1.5]"
        >
          {was.toLocaleString("en")}
        </span>
      )}
    </div>
  );
}
