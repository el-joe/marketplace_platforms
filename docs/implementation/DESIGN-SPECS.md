# Design Specs — Client Notes, December 2026

**Figma file:** [Nawy — Client Notes Dec 2026](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN)
(file key `h5y36xjhChPLESjy4BI0ZN`). Node links below use `?node-id=` and open the exact frame.

Scope: M1-01, M1-02, M1-07, M1-10, M1-11, M2-09, M2-17, M2-18, M2-19, M2-35.
Arabic RTL is the primary layout. English (LTR) frames exist only where the layout differs (scope filter). Mobile frames are 375 wide and desktop frames are 1440 wide. Admin and vendor-portal desktop frames use a 240 px sidebar on the right (RTL) and 32 px content padding.

## 0. Foundations (page `00 Cover & Foundations`)

These tokens come from `frontend/app/[locale]/globals.css` and the Cairo font loaded in `app/[locale]/layout.tsx`. In Figma they are local variables in the collection **Nawy Tokens**.

| Token | Value | Use |
|---|---|---|
| `color/main` | `#06807F` (`--main-color`) | Primary buttons, active states, links |
| `color/main-dark` | `#11535F` (`--color-green-2`) | Admin/vendor sidebar, countdown boxes |
| `color/section-bg` | `#E4F1EE` | Info boxes, image fallback tile |
| `color/yellow` | `#F8B200` | Logo, AI sparkle, loyalty tier, Nawy scope badge |
| `color/orange` / `color/red` | `#F36302` / `#E12413` | Urgency, discounts, errors |
| `color/green` / `color/light-green` | `#38AE04` / `#EFFDF2` | Success, points earned |
| `color/text-primary` / `text-light` / `text-gray` | `#0E0E0E` / `#404553` / `#7E859B` | Text |
| `color/border` / `gray-2` / `background` | `#E5E5E5` / `#F3F4F8` / `#FAFAFA` | Borders, surfaces, page background |
| Radius | sm 6 · **md 10** (`--radius`) · lg 16 · pill 999 | |
| Spacing | 4 / 8 / 12 / 16 / 24 / 32 | Mobile side gutter is 16. Desktop content gutter is 60 on storefront pages. |
| Shadows | Card `0 2 12 rgba(0,0,0,.08)` · Modal `0 12 40 rgba(0,0,0,.18)` | |
| Type (Cairo) | 24/36 Bold · 18/28 Bold · 16/24 SemiBold · 14/22 Regular+SemiBold · 12/18 · 10/14 SemiBold | |
| Icons | Lucide, 24 grid, 2 px stroke | |
| AI accent | linear gradient `#06807F → #460173` with a yellow sparkle | Used only for AI actions |

**Shared components** (frame "Components"): Button (Primary / Secondary / Ghost / Accent, 44 h, radius 10), Chip (Default / Selected, 32 h pill), Toggle (40×24), Category Circle (Mobile 80 / Desktop 96), Product Card / Mini (156 w), Input (44 h), Section Title, AppBar Mobile / Page / Desktop, BottomNav.

---

## 1. Category image system — M1-10 (page `01`)

Frames: [Spec board](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=4-2) · [Mobile home circles](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=5-29) · [Mobile /category grid](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=5-182) · [Mobile drawer](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=5-288) · [Desktop circles + grid](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=5-390)

### Category image spec (for the Frontend dev and the admin upload)

| Rule | Value |
|---|---|
| Ratio | **1:1**. One master file serves every surface. |
| Upload size | **Minimum 600×600 px.** Recommended 1000×1000. Maximum 2 MB. Reject anything under 600 px. If the image is not square, warn and offer a centre crop. |
| Format | WebP or PNG (transparent allowed). JPG is accepted. sRGB. |
| Safe area | **10% margin on every side**: the subject stays inside the central 80% square **and** inside the inscribed 80% circle, because the home tile is masked to a circle. |
| Subject | One product or a tight group, centred, filling 60–80% of the canvas. No text, logos, prices or frames. |
| Background | Plain `#F3F4F8` or transparent. The UI paints `#F3F4F8` behind it. No scenes, dark backgrounds or gradients. |
| Rendering | `object-fit: cover; object-position: center`. Never stretch. Serve with next/image at the rendered size ×2 (≤ 400 px). |
| Fallback | No image: show a `#E4F1EE` tile with the first letter in Cairo Bold, colour `#06807F`. This is the current behaviour, restyled. |
| Admin preview | The upload field shows the safe-area overlay (circle and 10% square) on the preview. |

### Rendered sizes

| Surface | Mobile 375 | Desktop 1440 | Shape |
|---|---|---|---|
| Home "Shop by category" | 80×80 circle, gap 12, horizontal scroll (2 rows), label 12/18 SemiBold, maximum 2 lines | 96×96 circle, 10 per row, space-between, label 14/22 SemiBold | `rounded-full`, 1 px `#E5E7EB` border, bg `#F9FAFB` (Tailwind `size-20 lg:size-24`) |
| `/category` grid | 3 columns, tile ≈106×106, gap 12 (row gap 16), radius 10 | 6 columns × 200×200, gap 24, radius 16, content width 1320 (60 px gutters) | Rounded square, bg `#F3F4F8`, label centred under the tile, maximum 2 lines |
| Side drawer | Row 52 h, thumbnail 40×40 radius 8, chevron 18 points left (RTL) | Mega menu thumbnail 48×48 radius 8 | Drawer is 300 wide and **slides in from the right** in Arabic (see M1-13) |

Components: `Category Circle`, `Category Grid Tile` (Mobile / Desktop), `Drawer Row`.
Good and bad examples are on the spec board: edge-touching subjects, landscape photos, dark backgrounds and tiny subjects all render badly in the circle.

---

## 2. Homepage entry tiles — M1-07 (page `02`)

Frames: [Mobile](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=6-80) · [Mobile, 2 visible](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=6-197) · [Desktop](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=6-216) · [Admin show/hide](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=6-389) · component `Home Entry Tile` ([set](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=6-79))

- **Placement:** directly under the hero banner and above "Shop by category".
- **Tiles:** Celebrity stores (purple `#460173`, crown icon), Global / عالمي (teal `#06807F`, globe icon), Classifieds (orange `#F36302`, megaphone icon, title colour `#973414`).
- **Mobile tile:** width = (343 − 2×8) / 3 ≈ 109, min height 128, padding 12, radius 16, bg = tint of the accent (`#F3ECFA`, `#E4F1EE`, `#FFF4EC`), 1 px border at 18% of the accent. Icon circle 40 with a 22 px white icon. Title 14 Bold (2 lines). Subtitle 10 SemiBold (2 lines, truncated). Align tiles to equal height.
- **Desktop tile:** 424×140, 3 across with gap 24, padding 24. Artwork slot 120×100, radius 12 (admin image at least 240×200). Title 18 Bold, subtitle 14, "تسوّق الآن" link 12 SemiBold.
- **Visibility rule:** visible tiles share the row equally (`flex:1`). One visible tile renders full width (horizontal layout). With none visible, the section is not rendered.
- **Links:** Celebrity → `/celebrities`. Global → `/category?scope=global` (depends on M1-11). Classifieds → `/classifieds`.
- **Admin:** a "Homepage entries" table per country with columns drag handle, entry (icon + AR title), EN title, image, link, order, **Show** toggle, and edit. Changes apply immediately for the selected country only.

---

## 3. Cart upsell "Nawy Options" — M1-01 (page `03`)

Frames: [Mobile cart](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=7-228) · [Desktop cart](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=7-404) · [Admin picker](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=7-598) · components `Cart Item`, `Cart Upsell / Nawy Options — Mobile|Desktop`

- **When:** always rendered when the cart has at least one item. It is hidden for an empty cart.
- **Where:** mobile places it after the cart items and before the order summary. Desktop places it at the bottom of the 856 px items column, with the 440 px summary column on the left (RTL) and sticky.
- **Block:** white, 1.5 px `#06807F` border, radius 16, padding 16, gap 12. The header has a 32 px teal circle with a yellow sparkle, the title "خيارات ناوي" (16 Bold, `#11535F`) and the subtitle "أضفها إلى طلبك — تُشحن مع طلبك" (12). Arrows (20) sit on the end side.
- **Products:** `Product Card / Mini`, 156 w, 1:1 image, "خيارات ناوي" badge (10 SemiBold on teal, radius 4), 2-line title 12, price 16 Bold plus currency 12, and a 28 px teal "+" circle. Mobile is a horizontal scroll with gap 8. Desktop is a 5-column grid with gap 16.
- **Behaviour:** "+" adds quantity 1 without leaving the cart and shows a toast. Exclude products already in the cart and products out of stock in the customer's country. Show at most 10 (admin-set). Track the add source as `cart_upsell`.
- **Admin:** an enable toggle, section title AR/EN, a max-products field, a search limited to **platform (Nawy) products only**, and a picked list with drag order, stock pill and remove.
- **Mobile also shows:** a free-shipping progress bar (`#EFFDF2` box, 6 px bar) and a sticky checkout bar (total + primary button).

---

## 4. Category scope filter — M1-11 (page `04`)

Frames: [Mobile AR](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=8-81) · [Mobile EN](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=8-232) · [Sort sheet](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=8-383) · [Desktop](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=8-403) · [Admin category form](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=8-560) · component `Scope Segmented` (selected × lang)

- **Segmented control:** 40 h, 4 px inner padding, `#F3F4F8` pill track. The selected segment is white with the card shadow and teal text. Segments are **الكل / عالمي (globe) / خيارات ناوي (sparkle)** (EN: All / Global / Nawy Options). Mobile width 343. Desktop width 420, on the end side of the title row.
- **Query:** `?scope=all|global|nawy&sort=az|za|newest|oldest`. "All" includes general categories. A category tagged with both scopes appears under Global **and** Nawy.
- **Scope badge** on tiles (top start corner, 6 px inset, 10 SemiBold pill): Global = teal with globe, Nawy = yellow with sparkle (dark text), both = black "عالمي + ناوي".
- **Sort:** mobile uses a 32 h outline pill "ترتيب: أ–ي" that opens a bottom sheet (radius 16 top, 52 h radio rows, Apply button). Desktop uses a 40 h dropdown with a 220 w menu (40 h rows, selected row `#E4F1EE` with a check). Options are A–Z, Z–A, newest, oldest (A–Z uses the name in the active locale).
- **EN frame:** a full LTR mirror. The back chevron points left and the grid fills left to right.
- **Admin category form:** "نطاق الفئة" shows two checkbox cards (Global, Nawy Options) and both can be selected. With none selected the category is General, which is today's behaviour. For a Nawy Options product, the default Nawy category chip is locked and an extra-categories multi-select adds General or Global categories.

---

## 5. In-store purchase + loyalty — M1-02 (page `05`)

Frames: [Customer loyalty card](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=9-238) · [Cashier mobile](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=9-535) · [Sale recorded](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=9-624) · [Cashier desktop (vendor portal)](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=10-262) · [Admin loyalty settings](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=10-402) · component `Loyalty Card`

- **Loyalty card (account › مكافآت ناوي):** 343 w, radius 20, padding 20, gradient `#11535F → #06807F`. It shows the logo, a tier pill (yellow), the points balance (32 ExtraBold), the value in AED (12 SemiBold yellow), a **QR 84 px on a white 6 px padded tile** (signed member token, refreshed every 60 s), the member ID, and progress to the next tier (6 px bar). Below the card: an in-store hint, Redeem/How to earn buttons, filter chips (all / in-store / online / redeemed), and a history list (36 px icon circle, + green / − red).
- **Cashier flow (vendor portal):** three sections.
  1. Customer: phone input, or a "Scan customer QR" button. A found customer shows a green card with a masked phone, tier and balance. An unknown number creates a guest account and sends an SMS.
  2. Items: product search plus barcode scan, a table (product / price / qty stepper / total / delete), or "+ manual amount".
  3. Payment: chips for cash / card / points, an optional store receipt no., totals, and a **points preview pill** (yellow 15%), then the primary button "تسجيل البيع ومنح النقاط".

  Desktop uses a 360 px summary column. Mobile has a sticky bottom bar.
- **Success:** a modal card 327 w with a 64 px green check, the points awarded, the new balance, "New sale" and "Print receipt".
- **Admin settings (per country):** program toggle; points per 1 AED online and in store (0.1); value of 100 points (5 AED); minimum redemption (500); maximum points discount per order (30%); expiry (12 months). Tiers: Silver 0 ×1.0, Gold 2,000 ×1.25, Platinum 5,000 ×1.5. In-store toggles: allow vendors to record sales, OTP above 1,000 AED, charge platform commission on in-store sales.
- **Worked example used in the frames:** 360 AED × 0.1 × 1.25 (Gold) = **45 points**. A balance of 2,450 points equals 122.50 AED and is 2,550 points short of Platinum.

---

## 6. Vendor campaigns — M2-17 popup, M2-18 proposal (page `06`)

Frames: [Desktop dashboard + popup](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=11-31) · [Mobile popup sheet](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=11-100) · [Admin targeting](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=11-144) · [Proposal desktop](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=12-44) · [Proposal mobile](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=12-212) · component `Countdown` (Large / Small)

**Popup (M2-17)**
- **Desktop:** a 560 w modal centred on a 45% `#0E0E0E` scrim, radius 16, modal shadow. Admin image slot 560×240 (**upload 1120×480, 7:3**) with a 32 px close button on the image (start/top corner). Body padding 24, gap 14, centred.
- **Mobile:** a bottom sheet 375 w with radius 20 on the top corners. Image 375×161.
- **Content:** a red pill "تبدأ الحملة خلال" (or "تنتهي خلال" when live), then the countdown. Countdown boxes are `#11535F` with radius 10: Large is 64 w with a 28 ExtraBold number, Small is 48 w with a 20 number, the unit label is 10 SemiBold, the gap is 8, and the order is days → seconds from the right. Then the description, fact pills (dates, categories, extra commission), the primary "أضف منتجاتك للحملة" (deep link to campaign join), and the ghost "تذكيري لاحقاً".
- **Behaviour:** shown every time the dashboard opens while the campaign targets the vendor and has not ended. Ticks every second using server time. It closes for the session on close or "later".
- **Admin targeting:** an enable toggle; image upload; target all / selected / all-except chips with a vendor multi-select; "only vendors with products in campaign categories"; CTA link; and the countdown target (campaign start or end).

**Proposal (M2-18)** has six numbered sections in white cards (radius 16, padding 20, 28 px number circle):
1. Type: price discount / bundles & quantities / both, plus a name and suggested discount.
2. Products: a multi-select with chips.
3. Start date and duration.
4. Platform consideration: fixed amount or % of sales, plus an optional guaranteed minimum.
5. Banner: a need-banner toggle; placement (home top / category page / app popup); pricing model (per day / CPM / per click); upload of 1440×400 desktop and 750×400 mobile, or "ask Nawy to design".
6. Notes.

Actions are "إرسال الاقتراح" and "حفظ كمسودة". On desktop, a 360 px status panel shows the timeline (submitted → under review → admin reply → accepted/rejected), the admin reply box (`#E4F1EE`), and "Accept offer" / "Reply". Mobile stacks everything in a single column with a sticky submit button.

---

## 7. Nawy AI — M2-35 assistant, M2-09 write/translate (page `07`)

Frames: [Chat](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=13-19) · [Entry points](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=13-130) · [Admin product form](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=14-97) · [AI menu state](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=14-180) · component `AI Action Button` (Idle / Loading / Done, [set](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=13-18))

**Assistant chat (mobile)**
- **Header:** 64 h with a 40 px gradient avatar and yellow sparkle, the title "مساعد ناوي", a yellow "تجريبي" pill, a subtitle, and a close button.
- **Bubbles:** maximum width 270, padding 14/10, Body 14. The assistant is on the start side (right in AR), white with a border, and has its small corner at the top-right. The user is on the end side (left in AR), teal with white text, and has its small corner at the top-left.
- **Replies can include:** suggestion chips (Chip/Default), a horizontal product rail (`Product Card / Mini`, gap 8, starting from the right), and follow-up outline pills ("عرض الكل (12)", "أرخص", "تغليف هدية").
- **Input bar:** sticky, with a 44 h pill field (camera for image search M1-09, mic), a 44 px teal send button, and a 10 px disclaimer. Prices and stock always come from the catalogue API, never from the model text.
- **Entry points:** a gradient promo card under the hero, a sparkle in the search field, and a floating "اسأل ناوي" pill 48 h above the bottom nav.

**AI write/translate pattern (admin, vendor portal and every panel form)**
- The AI button sits on the field label row at the end side: 32 h pill, gradient `#06807F→#460173`, 16 px yellow sparkle, label 12 SemiBold white. Its menu (240 w) offers: write from name and images, improve, shorten, translate to English.
- **Loading:** `#E4F1EE` pill with the label "جارٍ الكتابة…" and the field disabled.
- **Done:** `#EFFDF2` pill. A suggestion card (purple 5% fill, 25% border, radius 10) shows the text with **Replace / Insert at end / Rewrite / Discard**. Nothing is saved until the user acts.
- **English fields** get a "ترجمة من العربية" outline pill (28 h, languages icon) that fills the EN field from the AR one. The result is editable.
- **Image suggestions:** a gradient pill "اقترح صوراً بخلفية بيضاء" next to the image uploader.

---

## 8. Graphic assets — M1-10 template, M2-19 voucher/gift card (page `08`)

Frames: [Category image template](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=15-2) · [Voucher / Gift card artwork](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=15-587) · [Mobile "My vouchers"](https://www.figma.com/design/h5y36xjhChPLESjy4BI0ZN/?node-id=15-588)

- **Category template:** 1000×1000 on bg `#F3F4F8`. The layer "▶ PLACE PRODUCT HERE" is 640×640, centred. The "GUIDES" layer (circle mask, 80% safe circle, 10% square) must be hidden before export. Export presets: PNG 1000 and PNG 600 wide. A preview shows the result at 96 circle, 200 tile and 40 thumbnail.
- **Voucher / gift card:** 856×540 (ISO card 1.586:1), radius 32. Export presets: PNG @2x (1712×1080) and PDF.
  - **Gift card:** teal gradient `#11535F→#06807F`, yellow logo.
  - **Voucher:** gradient `#F36302→#F8B200`, white logo.
  - Promotional image slot 340×476 at 32,32, radius 20 (admin upload at least 800×1000, cover).
  - Text column on the right: logo 52 Black, type label 20, amount 72 Black, condition 20.
  - **Code area:** white 440×180 radius 20, bottom right 40 px inset. It holds a QR of 148 px (4-module quiet zone), the code in 22 Bold LTR, a Code128 barcode 244×56, expiry 13, and a PIN line (gift card only).
  - Amount, condition, code, expiry and PIN are data-driven; render them in the app with a QR and barcode library rather than baking them into the image.
- **My vouchers (mobile):** cards are scaled to 343 w. Tapping one opens a full-screen code view with a brightness boost, and the QR and barcode scale to 280 w.

---

## Not covered or open

- I used placeholder imagery (grey tiles with an image icon) everywhere. No real product or category photos were imported, and no Figma AI image credits were used.
- The admin and vendor panel frames reuse the storefront tokens. The Laravel admin's own component styles were not captured.
- The mobile proposal form and the English versions of the other features mirror the AR layouts. Only M1-11 got a dedicated EN frame, because there the layout differs (badge corner, grid direction).

## Resolved: category image rendering (lead decision, 2026-12-01)
The designer's board suggests `object-fit: cover` inside a circle mask; the storefront was implemented with `object-fit: contain` on a neutral square. **Keep `contain`** — the client's complaint (M1-10) was that category images are cropped, and `contain` guarantees the whole image is visible for any upload. Shared values for code and admin hint:
- Upload: 1:1, **1000×1000 recommended**, 600×600 minimum recommended; uploads under 300×300 are rejected; PNG/WebP, transparent or white/`#F3F4F8` background, subject centred inside a 10% margin.
- Display sizes from the Figma board (circle 80/96, `/category` tile 106/200, drawer 40) remain the target sizes.
- Fallback: first letter in teal on `#E4F1EE`.
- Loyalty rates shown in board 05 (0.1 pt/AED, 100 pt = 5 AED, Gold 2,000 pt ×1.25) are placeholders pending client confirmation (see plans/M1-02-in-store-loyalty.md).
