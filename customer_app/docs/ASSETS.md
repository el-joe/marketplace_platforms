# Nawy Customer App — Asset catalogue (P3)

Owner: Senior Graphic Designer (P3). Date: 2026-11-26.

Everything below ships in the app bundle unless marked **source only**. Asset folders are registered in `pubspec.yaml` (`assets/brand/`, `assets/icons/`, `assets/images/illustrations/`). `assets/design_src/` is design source only. It is **not** registered and must never be bundled. It holds P2 mockup photos and the raw ComfyUI outputs.

Bundled size: **~637 KB** (44 files). The launcher/splash sources in `assets/brand/icon/` (~73 KB) are not bundled.

---

## 1. Brand logo

The logo is the **existing Nawy logo**, recreated as vector. No shape or colour was changed.

- **Mark** (`logo_mark*.svg`): traced from `frontend/public/images/logos/logo.webp`. It is 2 polygons: the 9-point chevron body and the diamond dot. Each edge was line-fitted to the raster and the corners are the line intersections. Overlap with the original (IoU) is **0.998**, and the mean error is under 1 px at 1719 px wide.
- **Lockup** (`logo_lockup*.svg`): mark + "ناوي" + "NAWY", traced from `frontend/public/images/logos/logo-text.webp`. The polygonal parts (chevron, diamonds, two-dot glyph, Y) are line-fitted polygons. The letter curves are potrace outlines. IoU with the original is **0.997**. The soft glow in the source webp was a raster artefact and was not traced.
- **Colour:** `#FAB82F`. This is the colour sampled from the logo source (median of opaque pixels). It differs slightly from the UI accent token `brand/accent #F8B200`. Keep `#FAB82F` for the logo and use `#F8B200` for UI. On teal, the yellow logo matches the existing brand avatar `backend/public/images/nawi-logo.png`.
- Never mirror the logo in RTL. Never recolour it except with the white variant.

| Path | Size | Use | Load in Flutter |
|---|---|---|---|
| `assets/brand/logo_mark.svg` | viewBox 1701×893, 290 B | Yellow mark: app bar on white, about/empty headers, in-app splash | `SvgPicture.asset('assets/brand/logo_mark.svg', height: 28)` |
| `assets/brand/logo_mark_white.svg` | same | Mark on teal (`bg/header`), e.g. collapsed header, account hero | `SvgPicture.asset('assets/brand/logo_mark_white.svg', height: 24)` |
| `assets/brand/logo_lockup.svg` | viewBox 1243×1168, 10.7 KB | Yellow lockup: in-app splash, login/sign-up header, first-run country picker | `SvgPicture.asset('assets/brand/logo_lockup.svg', width: 140)` |
| `assets/brand/logo_lockup_white.svg` | same | Lockup on photos/teal where yellow lacks contrast | as above |
| `assets/brand/logo_mark.png` (+`2.0x/`, `3.0x/`) | 120 / 240 / 360 px wide | Raster fallback (notifications, share sheets, `Image` contexts) | `Image.asset('assets/brand/logo_mark.png', width: 120)` (Flutter picks the density variant) |
| `assets/brand/logo_mark_white.png` (+2x/3x) | 120 / 240 / 360 | as above, white | `Image.asset(...)` |
| `assets/brand/logo_lockup.png` (+2x/3x) | 160 / 320 / 480 | Raster lockup fallback | `Image.asset('assets/brand/logo_lockup.png', width: 160)` |
| `assets/brand/logo_lockup_white.png` (+2x/3x) | 160 / 320 / 480 | as above, white | `Image.asset(...)` |

Prefer the SVGs. `flutter_svg` is already a dependency. Use `SvgPicture.asset(..., colorFilter: ColorFilter.mode(c, BlendMode.srcIn))` only for single-colour recolouring, for example a disabled grey.

---

## 2. App icon (generated; source only in `assets/brand/icon/`)

**Background choice: teal `#06807F`.** Reasons:
1. At 48 dp, yellow on white has a contrast of only about 1.9:1. The mark melts into white launcher backgrounds and white app tiles. On teal, the yellow mark reads as a solid, recognisable tile (about 2.7:1 for the shape, with strong hue contrast).
2. The brand already pairs a yellow mark with teal (`nawi-logo.png` avatar, the web header).
3. The app's first screen (native splash) is the same teal, so launch looks seamless.

The icon uses the mark only. The wordmark is unreadable at launcher sizes.

| Source | Size | Use |
|---|---|---|
| `assets/brand/icon/app_icon_1024.png` | 1024², RGB (no alpha) | iOS icon, legacy Android icon, web favicon + PWA icons |
| `assets/brand/icon/adaptive_foreground.png` | 1024², transparent | Android adaptive foreground. The mark is 550/1024 wide, so all its corners stay inside the 66/108 dp safe circle. Inset is set to 0 in the config. |
| `assets/brand/icon/adaptive_monochrome.png` | 1024², white on transparent | Android 13+ themed icon |

Config: `customer_app/flutter_launcher_icons.yaml` (adaptive background `#06807F`, `remove_alpha_ios: true`, web theme/background `#06807F`). To regenerate, run `dart run flutter_launcher_icons`. Generated outputs: `android/app/src/main/res/mipmap-*/ic_launcher.png`, `mipmap-anydpi-v26/ic_launcher.xml`, `drawable-*/ic_launcher_foreground.png` + `ic_launcher_monochrome.png`, `values/colors.xml`; `ios/Runner/Assets.xcassets/AppIcon.appiconset/*`; `web/favicon.png`, `web/icons/*`, `web/manifest.json` colours.

---

## 3. Splash

### 3.1 Native splash (generated)
Teal `#06807F` background with the yellow mark centred, on every platform.

| Source | Size | Use |
|---|---|---|
| `assets/brand/icon/splash_logo.png` | 448 px wide (= 112 dp at xxxhdpi) | Android < 12, iOS launch image, web splash |
| `assets/brand/icon/splash_android12.png` | 1152² canvas, mark 440 px wide | Android 12+ splash icon. The mark fits inside the visible 768 px circle, so the system mask never clips it. |

Config: `customer_app/flutter_native_splash.yaml`. To regenerate, run `dart run flutter_native_splash:create`. It writes the Android `launch_background.xml`, `values*/styles.xml` (including `values-v31` and `values-night-v31`), `drawable*/splash.png`/`background.png`, the iOS `LaunchImage` + `LaunchScreen.storyboard` + `Info.plist`, and `web/index.html` + `web/splash/`. P4 should call `FlutterNativeSplash.preserve()` and `remove()` around bootstrap if it needs to hold the splash while loading config.

### 3.2 In-app splash (Flutter, P4 builds it)
DESIGN.md does not require a Lottie or video, so none is shipped. Build the handoff in Flutter from the existing assets so that it continues the native splash without a visible jump:

1. Frame 0: `bgHeader` teal, with `logo_mark.svg` at the same size and position as the native splash (112 dp wide, centred).
2. 0–350 ms (`Curves.easeOutCubic`): the mark scales to 140 dp width and moves up about 20 dp. `logo_lockup.svg` (140 dp wide) cross-fades in over it. The wordmark appears below the mark.
3. Then 3 loader dots, 8 dp, 16 dp apart, 76 dp above the bottom safe area. Colours: active `brandAccent`, others white at 50%. They animate while bootstrap runs.

The Figma Splash frame (`11:3`) shows the end state. The P2 `splash_art` pattern background was dropped. It clashed with the plain native splash and added visual noise behind the logo.

---

## 4. Illustrations — `assets/images/illustrations/` (WebP, transparent)

3D clay style, Nawy palette, no text or brand cues. Each image is exported square at **3× its display size**. Flutter's `Image.asset` with an explicit `width`/`height` downsamples cleanly at 1×/2×, so there are no density folders. Load with:

```dart
Image.asset('assets/images/illustrations/empty_cart.webp', width: 160, height: 160)
```

| File | Px (3×) | Display (dp) | KB | Screen / usage |
|---|---|---|---|---|
| `empty_cart.webp` | 480 | 160 | 46 | Cart empty (08b) |
| `empty_wishlist.webp` | 480 | 160 | 19 | Wishlist empty |
| `empty_orders.webp` | 480 | 160 | 23 | Orders list empty |
| `empty_search.webp` | 480 | 160 | 24 | Search / listing no results |
| `empty_offline.webp` | 480 | 160 | 18 | **No connection** (network error, offline), also the `egy` empty home |
| `empty_notifications.webp` | 480 | 160 | 23 | Notifications empty |
| `empty_addresses.webp` | 480 | 160 | 23 | Addresses empty (account + checkout) |
| `empty_returns.webp` | 480 | 160 | 21 | Returns empty |
| `empty_classifieds.webp` | 480 | 160 | 23 | Classifieds list / my ads empty |
| `empty_bookings.webp` | 480 | 160 | 21 | Travel bookings empty |
| `error_generic.webp` | 480 | 160 | 24 | Generic error (5xx, unknown failure, "something went wrong" + Retry) |
| `success_order.webp` | 600 | 200 | 28 | Order placed — success (09f) |
| `onboard_welcome.webp` | 840 | 280 | 51 | Onboarding slide 1 (welcome) |
| `onboard_delivery.webp` | 840 | 280 | 60 | Onboarding slide 2 (fast delivery) |
| `onboard_deals.webp` | 840 | 280 | 48 | Onboarding slide 3 (deals and offers) |
| `tile_shop.webp` | 144 | 40–48 | 6 | Home service tile: Shop |
| `tile_classifieds.webp` | 144 | 40–48 | 7 | Service tile: Classifieds |
| `tile_travel.webp` | 144 | 40–48 | 5 | Service tile: Travel |
| `tile_marketers.webp` | 144 | 40–48 | 6 | Service tile: Marketers |
| `tile_live.webp` | 144 | 40–48 | 5 | Service tile: Live |
| `giftcard_default.webp` | 1024×640 (opaque) | 343×214 | 20 | Gift-card fallback cover when the API sends no image |

Empty-state composition (DESIGN component `Empty state`): 160 dp illustration → 16 → `title/md` → 8 → `body/md` `textSecondary` → 24 → CTA. The illustrations work on both `bgCanvas` and `bgSurface`. Edges were decontaminated, so they also sit cleanly on teal or dark backgrounds.

Prompts and seeds: `assets/design_src/PROMPTS.md` (single log, "P3 additions" section).

---

## 5. Badges and icons

| Item | Ship as | How Flutter builds it |
|---|---|---|
| **Flash / countdown / delivery bolt** | `assets/icons/bolt.svg` (24×24, fill `#0E0E0E`) | `SvgPicture.asset('assets/icons/bolt.svg', width: 12, colorFilter: ColorFilter.mode(color, BlendMode.srcIn))`. Use dark on the yellow delivery tag, `badgeCountdown` red in the "Ends in" pill, and white on red. The Lucide `zap` (filled) is an acceptable substitute if P4 adopts `lucide_icons`. |
| **Fast-delivery tag** (fallback when `shipping_badge` is absent) | **draw in code** | `Container` with `badgeExpress` `#F8B200`, radius 4, padding 2/6, `Row[bolt 10 dp, gap 2, Text('Fast delivery' / 'توصيل سريع', micro, textOnAccent)]`. Optional trailing day segment: `bgInverse` box with white `micro` text ("Tomorrow"). When the API sends `shipping_badge`, use its `label`, `color_hex` and `text_color_hex` exactly (PLAN §7). Never write "Nawy Now". |
| **Best seller** | **draw in code** | `badgeBestseller` `#045A59` box, white `caption` text, radius: top-start 12 (matches the card image well), bottom-end 4, others 0. Use `BorderRadiusDirectional` so it mirrors in RTL. |
| **Ad** | **draw in code** | `badgeAd` `#F0F2F5` box, `textTertiary` `caption` "Ad" / "إعلان", radius 4. |
| Discount, countdown pill, low stock, sold out, free delivery, count, LIVE | **draw in code** | Rounded `Container` + text/icon with the badge tokens in DESIGN.md §2.2 and Figma Badge `5:129`. |

All tag text is localised, so none of the tags is an image. The bolt is the only badge glyph that needs a vector file.

---

## 6. Not shipped

- `assets/design_src/*` (P2 mockup photos `product_*`, `hero_*`, `cls_*`, `trv_*`, `mkt_*`, `live_*`, raw generations): source only. The app shows server images.
- `splash_art.png`: not used (see §3.2).
- `assets/brand/icon/*`: generator sources, not listed in `pubspec.yaml`.
