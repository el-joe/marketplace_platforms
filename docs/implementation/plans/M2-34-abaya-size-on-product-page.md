# M2-34 — Abaya size chosen on the product page (not typed in the cart)

| | |
|---|---|
| Requirement | M2-34 (message 2, note 34) · Task T-0502 (currently BLOCKED: data) · related to M2-27 (done) |
| Size | M |
| Estimate | BE 1 · FE web 2.5 · FE mobile 1 · QA 1 · Design 1 · Catalog data 1 (admin) = **7.5 dev-days** |
| Depends on | Catalog data: the abaya products must be modelled as below. |

## 1. Goal and client wording
> «لا اشجع بأن يكون كتابة مقاسات العبايات في سلة التسوق وانما يكون في تصفح المنتج نفس تطبيق بقشة»

On the abaya product page (as in the Boksha app), the customer picks the size, and enters tailoring measurements where they apply, **before** adding to cart. Today the tester found no size selector; the size only shows inside the product name (e.g. «تست 1 XS»).

## 2. Decisions already made
- M2-27 (done): standard size chart per vendor, with `vendors.can_edit_size_guides` controlling who may change it.

## 3. Current state (verified)
There are two mechanisms, and the abaya uses neither correctly.
1. **Variant attributes** (stock per size):
   - `attributes` (`is_variant_attribute`, `type select`) + `category_attributes` (per category, `is_required`) + `product_variant_attributes`.
   - The product page already renders chips for variant attributes (`frontend/src/features/noon/productView/variants.tsx`), so the size selector exists for any product that has a Size variant attribute.
   - The abaya test product has **no** Size variant attribute; its sizes were created as separate products or names.
2. **Custom attributes** (made-to-measure input from the customer):
   - `product_custom_attributes` (types text/number/select/checkbox/notes, presets length/width/chest/sleeve/sleeve-from-neck in cm, plus the `size_guide` link).
   - The values are captured in `components/shared/custom-attributes-modal.tsx` **when adding to cart**, stored in `cart_item_custom_attribute_values`, shown and edited in `features/noon/cart/cart-item.tsx`, then copied to `order_item_custom_attribute_values`.
   - This is the "writing sizes in the cart" the client dislikes.
- Size guides: `size_guides` (per vendor, `title/intro`, rows), the partner "start from abaya template", and the storefront `components/shared/size-guide/size-guide-view.tsx`.
- Admin attributes: `admin/attributes` (`AttributeController`).

## 4. Solution
- **A. Ready-made abayas (standard sizes)** → a variant attribute.
  - Create the attribute **"Abaya size / مقاس العباية"** (`code=abaya_size`, select, `is_variant_attribute=1`, `is_filterable=1`). Values: 50, 52, 54, 56, 58, 60, 62 (length in inches, the GCC standard) and/or S–XXL, as the client confirms.
  - Attach it to the Abayas category tree via `category_attributes` with `is_required=1`, so every new abaya product must define sizes as variants, each with its own stock and SKU.
  - The product page shows chips (already built) with a "Size guide" link next to them. Unavailable sizes appear disabled, and the guide opens the vendor's size guide.
- **B. Tailored abayas (تفصيل)** → custom attributes, captured **on the product page**.
  - Render the custom-attribute form **inline on the product page** under the variants: a "Your measurements" card with numeric inputs, units, a required marker, a size-guide image, and "use my last measurements" for logged-in customers (from their last order's values).
  - "Add to cart" validates them there. The modal is used only from product cards and listings, where there is no product page context.
  - In the cart, the values are **read-only** with an "Edit on product page" link, instead of inline editing.
- **Admin and vendor guidance:**
  - A docs page (`resources/views/admin/docs`, AR/EN) titled "How to list an abaya".
  - An inline hint in the admin product form and the partner product-request form when the category is Abayas: "Ready-made: add sizes as variants. Tailored: enable measurements."
  - Validation that warns when an abaya product has neither sizes nor measurements.

## 5. User stories
- **Customer:** on an abaya page I tap my size (or type my measurements for a tailored abaya), open the size guide if unsure, then add to cart. In the cart I only review.
- **Vendor/admin:** when I add an abaya, the form asks for sizes as variants (ready-made) or turns on the measurement fields (tailored), using the standard chart.
- **Admin:** I can fix the existing abaya products that have the size in the name.

## 6. Data model
- **No schema change.**
- **Data (by migration-safe artisan command, owner-run):**
  - `catalog:ensure-abaya-size-attribute` creates the attribute and values and attaches them to the Abayas categories. It is idempotent.
  - Optional assisted conversion `catalog:abaya-sizes-to-variants --dry-run`: groups products whose names differ only by a size suffix into one product with variants. A report is produced first, and the admin confirms per group.

## 7. Backend
- `ProductDetailController` (customer API): it already returns `custom_attributes` and `size_guide`. Add `last_values` per custom attribute for the logged-in customer (from the latest `order_item_custom_attribute_values` of the same product or category).
- `CartController::updateItem`: keep accepting custom values (API compatibility), but the web UI no longer edits them inline.
- The admin product save / partner product request: a soft validation warning for the Abayas category.

## 8. UI
- **Storefront** `productView/index.tsx`:
  - Variants chips (existing) plus a size-guide link.
  - New `productView/custom-measurements.tsx` rendered inline (desktop right column; on mobile, above the sticky add-to-cart bar).
  - `cart-button.tsx` / `floating-cart-button.tsx` send the values directly.
  - `cart-item.tsx` becomes a read-only summary.
- **customer_app:** the same on `lib/features/product`.
- **Admin/partner:** hints and the docs page.
- **Figma:** frames *PDP / abaya ready-made (size chips + guide)*, *PDP / tailored measurements card (mobile and desktop, RTL)*, *Cart / measurements read-only*.

## 9. Edge cases
- A size is out of stock → the chip is disabled with "Notify me" (if available).
- Both a Size variant and custom measurements (ready-made plus length adjustment) → show both: size chips first, then the measurement card.
- A guest gets no "last measurements".
- Adding from a product card (no product page) still opens the existing modal, so measurements remain mandatory.
- Measurement validation: a numeric range (e.g. length 100–170 cm) when `unit=cm`; out-of-range values show a friendly error.

## 10. Acceptance criteria
1. A ready-made abaya shows a size selector on the product page; adding to cart without choosing a size is impossible; the cart line shows the chosen size.
2. A tailored abaya shows the measurement fields on the product page, required ones are enforced before add-to-cart, and the cart shows them read-only.
3. New abaya products can't be saved without sizes, or without measurements enabled (warning or required per category setting).
4. Works in AR (RTL) and EN, at 375 px and on desktop.

## 11. QA test cases (browser)
| # | Steps | Expected |
|---|---|---|
| 1 | Admin runs the attribute command; creates abaya "Black classic" with sizes 52/54/56 | Variants saved |
| 2 | `/uae-ar/products/black-classic` | Size chips; the guide opens |
| 3 | Add without a size | Prompt to choose a size |
| 4 | Choose 54 → add | Cart shows "Size: 54" |
| 5 | Tailored abaya: fill measurements on the product page → add | Cart shows the measurements read-only |
| 6 | Leave a required field empty | Inline error, nothing added |
| 7 | Logged-in repeat buyer | "Use my last measurements" pre-fills |
| 8 | Mobile 375 px RTL | Card above the sticky bar, no overlap |

## 12. Dependencies
- None in code. The client must confirm the size values.

## 13. Risks
- Existing products modelled as separate products → the conversion needs care (orders keep their old product ids; only the listing structure changes going forward).

## 14. Open questions for the client
1. Which **standard abaya sizes** should we use: lengths 50–62 (inches), letter sizes S–XXL, or both?
