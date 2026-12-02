"use client";
import CustomAttributesModal from "@/src/components/shared/custom-attributes-modal";
import { Spinner } from "@/src/components/ui/spinner";
import type { Product } from "@/types/globals";
import { useProductTileActions } from "../helpers/use-product-tile-actions";

type Props = {
  product: Product;
  label: string;
};

/** Primary "Add to cart" button of the deal-of-day card (40 high, radius 10, brand teal). */
export function DealCartButton({ product, label }: Props) {
  const actions = useProductTileActions(product);

  return (
    <>
      <button
        type="button"
        disabled={actions.isAddingToCart}
        onClick={actions.addToCart}
        className="flex h-10 shrink-0 cursor-pointer items-center justify-center gap-2 rounded-[10px] bg-brand-600 px-4 text-sm leading-[22px] font-semibold text-white transition hover:bg-brand-700 disabled:opacity-70"
      >
        {actions.isAddingToCart && <Spinner />}
        {label}
      </button>
      {product.has_custom_attributes && (
        <CustomAttributesModal
          open={actions.askAttributes}
          attributes={product.custom_attributes ?? []}
          onClose={actions.closeAttributes}
          isSubmitting={actions.isAddingToCart}
          onSubmit={actions.submitAttributes}
        />
      )}
    </>
  );
}
