"use client";
import { useCallback, useState } from "react";
import { useCartContext } from "@/src/providers/cart-provider";
import { useWishlistContext } from "@/src/providers/wishlist-provider";
import type { Product } from "@/types/globals";

type CustomValues = { product_custom_attribute_id: string; value: string }[];

/**
 * Wishlist + add-to-cart actions of the v2 product tile (same providers and
 * rules as the shared ProductCard: a product with custom attributes asks for
 * them first).
 */
export function useProductTileActions(product: Product) {
  const [isWishlisted, setIsWishlisted] = useState(!!product.is_wishlisted);
  const [askAttributes, setAskAttributes] = useState(false);
  const wishlist = useWishlistContext();
  const cart = useCartContext();

  const cartItem = cart.cart?.cart?.items.find(
    (item) => item.listing_id === product.listing_id,
  );
  const isAddingToCart =
    cart.isMutating &&
    (cart.targetItemMutating === product.listing_id ||
      cart.targetItemMutating === cartItem?.cart_item_id);
  const isSavingWishlist =
    wishlist.isMutating && wishlist.targetItemMutating === product.listing_id;

  const toggleWishlist = useCallback(() => {
    wishlist
      .addItem({
        listingId: product.listing_id,
        productVariantId: product.variant_id,
      })
      .then((res) => setIsWishlisted((current) => current || !!res?.success))
      .catch(() => {});
  }, [wishlist, product.listing_id, product.variant_id]);

  const add = useCallback(
    (customAttributeValues?: CustomValues) =>
      cart.addItem({
        quantity: 1,
        vendorListingId: product.listing_id,
        listingType: product.listing_type,
        ...(customAttributeValues ? { customAttributeValues } : null),
      }),
    [cart, product.listing_id, product.listing_type],
  );

  const addToCart = useCallback(() => {
    if (product.has_custom_attributes) {
      setAskAttributes(true);
      return;
    }
    add().catch(() => {});
  }, [add, product.has_custom_attributes]);

  const submitAttributes = useCallback(
    (values: CustomValues) => {
      add(values)
        .then(() => setAskAttributes(false))
        .catch(() => {});
    },
    [add],
  );

  return {
    isWishlisted,
    isSavingWishlist,
    toggleWishlist,
    quantityInCart: cartItem?.quantity ?? 0,
    isAddingToCart,
    addToCart,
    askAttributes,
    closeAttributes: useCallback(() => setAskAttributes(false), []),
    submitAttributes,
  };
}
