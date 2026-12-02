"use client";
import { SearchIcon } from "lucide-react";
import { useTranslations } from "next-intl";
import ProductCard from "@/src/components/shared/product-card";
import { Link } from "@/i18n/navigation";
import { IImageSearchResult } from "@/src/services/ai";

type Props = {
  result: IImageSearchResult;
  onOpenProduct: (productId: string) => void;
  onNavigate: () => void;
};

/** "Similar to your photo" grid (same product card as search) + refine-by-text chip. */
export default function ImageSearchResults({
  result,
  onOpenProduct,
  onNavigate,
}: Props) {
  const t = useTranslations("ai.imageSearch");

  return (
    <div className="space-y-3">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <div>
          <h3 className="text-base font-semibold">{t("resultsTitle")}</h3>
          <p className="text-xs text-muted-foreground">
            {t("resultsCount", { count: result.items.length })}
          </p>
        </div>
        {!!result.refine_query && (
          <Link
            href={`/search/?q=${encodeURIComponent(result.refine_query)}`}
            onClick={onNavigate}
            className="inline-flex items-center gap-1.5 rounded-full border border-primary/40 bg-primary/5 px-3 py-1 text-xs font-medium text-primary hover:bg-primary/10"
          >
            <SearchIcon className="size-3.5" />
            {t("refine", { query: result.refine_query })}
          </Link>
        )}
      </div>

      {result.items.length ? (
        <div className="grid grid-cols-2 sm:grid-cols-3 gap-3">
          {result.items.map((product, index) => (
            <div
              key={`${product.listing_id}-${index}`}
              className="[&>div]:w-full"
              onClickCapture={(e) => {
                // Only a click that opens the product (a link) counts and closes the sheet.
                if (!(e.target as HTMLElement).closest("a")) return;
                onOpenProduct(product.product_id);
                onNavigate();
              }}
            >
              <ProductCard productData={product} />
            </div>
          ))}
        </div>
      ) : (
        <p className="rounded-lg bg-muted/60 p-4 text-sm text-muted-foreground">
          {t("noResults")}
        </p>
      )}
    </div>
  );
}
