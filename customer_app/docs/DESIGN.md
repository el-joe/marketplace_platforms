# Nawy Customer App — Design spec (P2)

Owner: Senior UI/UX Designer (P2). Date: 2026-11-26. Status: v1.0, ready for P3/P4.

**Figma file:** https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App

| Page | Node | What's on it |
|---|---|---|
| Cover | [0:1](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=0-1) | Title, header decision |
| Foundations | [2:2](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=2-2) | Colour swatches, type ramp, spacing, radius, elevation specimens (all bound to variables/styles) |
| Components | [2:3](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=2-3) | 70 icons, 31 components / component sets, image library |
| Screens — EN | [2:4](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=2-4) | 45 screens, 390×844, LTR, grouped in 8 labelled rows |
| Screens — AR (RTL) | [2:5](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=2-5) | 6 mirrored Arabic screens |

Reference: the noon UAE app captures in `.playwright-mcp/noonapp/` (layout, spacing, hierarchy, flows only). No noon logo, name, copy, mascots or imagery is used anywhere in the file.

---

## 1. Header treatment: teal header, yellow accents

**Decision:** the sticky home header is **teal `#06807F` (`bg/header`)** with a **white search field**. **Yellow `#F8B200` (`brand/accent`)** is used only for accents: the selected vertical tile, the campaign strip title, the NOW LIVE pill, the raised Deals tab button, the Nawy Now delivery tag, and promo CTAs on teal.

Why:
1. **Brand recognition.** Teal is Nawy's main colour (web header, logo). A yellow header would make the app look like the reference app instead of Nawy.
2. **Contrast (WCAG):** white on `#06807F` = **4.8:1**, which passes AA for body text, so status-bar icons, address and campaign text can be white. White on `#F8B200` is only **1.9:1** (fails). Yellow therefore always carries `#0E0E0E` text (**10.4:1**).
3. **Hierarchy.** The reference app uses yellow for the whole header and red for urgency. We use teal for the base and keep yellow as the single loud accent. Yellow therefore keeps the "deal" meaning. Red (`status/error`) appears only on countdown timers, errors, LIVE and the cart count.
4. **Consistency.** The same teal band with 24px bottom radius is reused on the vertical landing pages (Classifieds, Travel, Marketers, Live), the Deals tab, the signed-in Account header, the guest Account hero and the Splash.

The status bar uses light icons on teal (`SystemUiOverlayStyle.light`) and dark icons everywhere else.

---

## 2. Tokens (copy into the Flutter theme)

All values are exact. Variable collections in Figma: **Primitives** (hidden), **Color** (semantic, mode `Light`), **Spacing**, **Radius**, **Size**. Each variable has WEB code syntax (`var(--color-brand-primary)`) and ANDROID code syntax set to the suggested Dart name (`NawyColors.brandPrimary`, `NawySpace.s16`, `NawyRadius.lg` ...).

### 2.1 Primitive colours

| Primitive | Hex |
|---|---|
| teal/50 | `#E6F3F3` |
| teal/100 | `#C2E3E2` |
| teal/200 | `#8CCAC9` |
| teal/500 | `#06807F` |
| teal/600 | `#056E6D` |
| teal/700 | `#045A59` |
| teal/900 | `#023534` |
| yellow/50 | `#FFF8E6` |
| yellow/100 | `#FEECB8` |
| yellow/500 | `#F8B200` |
| yellow/600 | `#D69A00` |
| neutral/0 | `#FFFFFF` |
| neutral/25 | `#F7F7FA` |
| neutral/50 | `#F0F2F5` |
| neutral/100 | `#E2E5EB` |
| neutral/200 | `#C9CDD6` |
| neutral/400 | `#9BA0AB` |
| neutral/500 | `#6B7080` |
| neutral/600 | `#404553` |
| neutral/900 | `#0E0E0E` |
| blue/50 | `#EBF0FC` |
| blue/500 | `#3866DF` |
| green/50 | `#E6F0E6` |
| green/600 | `#006300` |
| red/50 | `#FDECEC` |
| red/500 | `#D92D20` |
| orange/50 | `#FFF3E6` |
| orange/600 | `#B54708` |
| alpha/scrim | `#000000` @ 50% (`0x80000000`) |

### 2.2 Semantic colours (use these in widgets, never primitives)

| Token | → Primitive | Hex | Dart name |
|---|---|---|---|
| brand/primary | teal/500 | `#06807F` | `brandPrimary` |
| brand/primary-pressed | teal/700 | `#045A59` | `brandPrimaryPressed` |
| brand/primary-subtle | teal/50 | `#E6F3F3` | `brandPrimarySubtle` |
| brand/primary-muted | teal/100 | `#C2E3E2` | `brandPrimaryMuted` |
| brand/accent | yellow/500 | `#F8B200` | `brandAccent` |
| brand/accent-pressed | yellow/600 | `#D69A00` | `brandAccentPressed` |
| brand/accent-subtle | yellow/50 | `#FFF8E6` | `brandAccentSubtle` |
| bg/canvas | neutral/50 | `#F0F2F5` | `bgCanvas` (scaffold background) |
| bg/surface | neutral/0 | `#FFFFFF` | `bgSurface` (cards, sheets, bars) |
| bg/surface-alt | neutral/25 | `#F7F7FA` | `bgSurfaceAlt` (image wells, chips) |
| bg/header | teal/500 | `#06807F` | `bgHeader` |
| bg/header-deep | teal/700 | `#045A59` | `bgHeaderDeep` (pills on header) |
| bg/inverse | neutral/900 | `#0E0E0E` | `bgInverse` (toast, sold-out, timer boxes) |
| bg/skeleton | neutral/100 | `#E2E5EB` | `bgSkeleton` |
| bg/disabled | neutral/50 | `#F0F2F5` | `bgDisabled` |
| bg/scrim | alpha/scrim | `#000000` 50% | `bgScrim` |
| text/primary | neutral/900 | `#0E0E0E` | `textPrimary` |
| text/secondary | neutral/600 | `#404553` | `textSecondary` |
| text/tertiary | neutral/500 | `#6B7080` | `textTertiary` |
| text/disabled | neutral/400 | `#9BA0AB` | `textDisabled` |
| text/on-brand | neutral/0 | `#FFFFFF` | `textOnBrand` |
| text/on-accent | neutral/900 | `#0E0E0E` | `textOnAccent` |
| text/link | blue/500 | `#3866DF` | `textLink` |
| text/brand | teal/500 | `#06807F` | `textBrand` |
| text/positive | green/600 | `#006300` | `textPositive` (discount %, savings, FREE) |
| text/negative | red/500 | `#D92D20` | `textNegative` |
| border/default | neutral/100 | `#E2E5EB` | `borderDefault` (dividers, card strokes) |
| border/strong | neutral/200 | `#C9CDD6` | `borderStrong` (inputs, chips) |
| border/selected | teal/500 | `#06807F` | `borderSelected` (selected chip/option, focus) |
| border/focus | blue/500 | `#3866DF` | `borderFocus` (keyboard focus ring) |
| icon/primary | neutral/900 | `#0E0E0E` | `iconPrimary` |
| icon/secondary | neutral/500 | `#6B7080` | `iconSecondary` |
| icon/on-brand | neutral/0 | `#FFFFFF` | `iconOnBrand` |
| icon/brand | teal/500 | `#06807F` | `iconBrand` |
| status/success | green/600 | `#006300` | `statusSuccess` |
| status/success-subtle | green/50 | `#E6F0E6` | `statusSuccessSubtle` |
| status/error | red/500 | `#D92D20` | `statusError` |
| status/error-subtle | red/50 | `#FDECEC` | `statusErrorSubtle` |
| status/warning | orange/600 | `#B54708` | `statusWarning` |
| status/warning-subtle | orange/50 | `#FFF3E6` | `statusWarningSubtle` |
| status/info | blue/500 | `#3866DF` | `statusInfo` |
| status/info-subtle | blue/50 | `#EBF0FC` | `statusInfoSubtle` |
| badge/bestseller | teal/700 | `#045A59` | `badgeBestseller` |
| badge/express | yellow/500 | `#F8B200` | `badgeExpress` |
| badge/ad | neutral/50 | `#F0F2F5` | `badgeAd` |
| badge/countdown | red/500 | `#D92D20` | `badgeCountdown` |
| badge/countdown-subtle | red/50 | `#FDECEC` | `badgeCountdownSubtle` |

Only Light mode exists in v1. Material mapping: `colorScheme.primary = brandPrimary`, `onPrimary = textOnBrand`, `secondary = brandAccent`, `onSecondary = textOnAccent`, `surface = bgSurface`, `error = statusError`, `outline = borderStrong`, `outlineVariant = borderDefault`; `scaffoldBackgroundColor = bgCanvas`.

### 2.3 Typography: Cairo

**Font family: `Cairo`** (Google Fonts; Arabic + Latin, RTL-ready; weights 400/500/600/700/800). "IBM Plex Sans Arabic" is not installed in the Figma workspace, so Cairo is the single family for both languages. Use `google_fonts` or bundle the TTFs in P4. Letter-spacing is 0 everywhere. Line height is absolute px. In Flutter, `height = lineHeight / fontSize`.

| Style | Size | Line height | Weight | Flutter `height` | Use |
|---|---|---|---|---|---|
| display | 28 | 36 | ExtraBold 800 | 1.286 | big numbers (wallet balance, rating 4.8), splash |
| title/lg | 22 | 30 | Bold 700 | 1.364 | screen titles, hero copy |
| title/md | 18 | 26 | Bold 700 | 1.444 | section headers ("Bestsellers for you"), sheet titles |
| title/sm | 16 | 24 | SemiBold 600 | 1.5 | card titles, app-bar title |
| body/lg | 16 | 24 | Regular 400 | 1.5 | list rows, inputs, PDP title |
| body/md | 14 | 20 | Regular 400 | 1.429 | default body, product name on cards |
| body/md-strong | 14 | 20 | SemiBold 600 | 1.429 | emphasised body, chip labels |
| body/sm | 12 | 16 | Regular 400 | 1.333 | meta, captions, tab label (inactive) |
| body/sm-strong | 12 | 16 | SemiBold 600 | 1.333 | small emphasis, category tile label |
| label/lg | 16 | 24 | Bold 700 | 1.5 | Large button |
| label/md | 14 | 20 | SemiBold 600 | 1.429 | Medium button, links |
| label/sm | 12 | 16 | SemiBold 600 | 1.333 | Small button, active tab label |
| caption | 11 | 14 | Medium 500 | 1.273 | badges |
| micro | 10 | 12 | Bold 700 | 1.2 | delivery tag, QTY caption, eyebrows |
| price/lg | 22 | 28 | ExtraBold 800 | 1.273 | PDP price, totals in sticky bars |
| price/md | 16 | 22 | Bold 700 | 1.375 | grid card price, summary total |
| price/sm | 14 | 20 | Bold 700 | 1.429 | rail card price, list prices |
| deal-title | 18 | 22 | ExtraBold 800 | 1.222 | deal-section header (uppercase EN) |

Rules: the minimum size is 10 (micro, only uppercase and very short). Body copy is never below 12. Product names are 2 lines max (`maxLines: 2, overflow: ellipsis`). Prices use tabular figures if available. Digits stay Western (0–9) in Arabic too, as on the web. The currency is shown as `AED 2,799` in EN and `2,799 د.إ` in AR. When `/currencies` returns `symbol_type: image` (AED dirham sign), render the symbol image at the text cap-height instead of the text code.

### 2.4 Spacing (4-pt grid)

| Token | px | | Token | px |
|---|---|---|---|---|
| space/0 | 0 | | space/24 | 24 |
| space/2 | 2 | | space/32 | 32 |
| space/4 | 4 | | space/40 | 40 |
| space/6 | 6 | | space/48 | 48 |
| space/8 | 8 | | space/64 | 64 |
| space/12 | 12 | | **layout/gutter** | **16** (screen side padding) |
| space/16 | 16 | | **layout/grid-gap** | **8** (gap between cards, both axes) |
| space/20 | 20 | | **layout/section-gap** | **24** (between home blocks; home uses 16) |

(`space/2` and `space/6` are the only non-4 steps, for hairline badge padding and icon/label gaps.)

### 2.5 Radius

| Token | px | Used on |
|---|---|---|
| radius/none | 0 | full-bleed banners, gallery |
| radius/xs | 4 | badges, tags, checkbox |
| radius/sm | 6 | variant pill in cart, small thumbs |
| radius/md | 8 | inputs, choice chips, image wells, quick-add button |
| radius/lg | 12 | product card, L/M buttons, list groups, toast |
| radius/xl | 16 | cards / panels, service tiles, banners, category tiles |
| radius/2xl | 24 | bottom sheets (top corners), header bottom corners |
| radius/full | 999 | pills: filter chips, S button, stepper, avatars, badges count |

### 2.6 Sizes

| Token | px | | Token | px |
|---|---|---|---|---|
| size/icon-sm | 16 | | size/button-md | 44 |
| size/icon-md | 20 | | size/button-lg | 52 |
| size/icon-lg | 24 | | size/input | 48 |
| size/touch | 44 (min tap target) | | size/app-bar | 56 |
| size/button-sm | 32 | | size/tab-bar | 64 (60 items + 4; plus safe area) |
| size/search | 44 | | | |

Icons use a 24px grid with a 2px stroke, round caps and joins (Lucide-style); 70 icons are in the Figma `Icons` frame. Map each to `lucide_icons` (or Material Symbols Rounded) in Flutter. Filled variants exist for the active tab (home, user), star, heart, play and zap.

### 2.7 Elevation (effect styles → `BoxShadow`)

| Style | offset (x,y) | blur | spread | colour | Use |
|---|---|---|---|---|---|
| elevation/1 | 0, 1 | 3 | 0 | `#000000` 8% | selected segment, subtle lift |
| elevation/2 | 0, 2 | 8 | 0 | `#000000` 10% | quick-add button, sticky action bars |
| elevation/3 | 0, -4 | 16 | 0 | `#000000` 12% | bottom sheets |
| elevation/4 | 0, 6 | 20 | 0 | `#000000` 18% | toast / snackbar |

Cards on the grey canvas have **no shadow**. White on `#F0F2F5` gives enough separation, as in the reference app.

---

## 3. Components (Figma Components page)

Every component binds fills, strokes, padding, gap and radius to the variables above, and text to the text styles.

| Component | Node | Variants / properties | Notes |
|---|---|---|---|
| Icons (70) | [3:2](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=3-2) | one component per icon (`icon/<name>`) | swap via instance; recolour with icon/* tokens |
| Button | [5:50](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=5-50) | Style = Primary · Secondary · Ghost · Accent; State = Default · Disabled; Size = Large 52 · Medium 44 · Small 32; text `Label` | Primary teal = all main CTAs (Add to cart, Checkout, Continue). Secondary = 1.5px teal outline. Accent = yellow promo CTA. Pressed = `*-pressed` token. Loading = spinner replaces label, same width |
| Chip | [5:96](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=5-96) | Type = Filter · Choice · Trending · Dropdown; State = Default · Selected · Disabled | Selected = teal 1.5 border + primary-subtle bg + teal text; Disabled = dashed (out-of-stock size) |
| Badge | [5:129](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=5-129) | Type = Best seller · Ad · Delivery · Discount · Countdown · Low stock · Sold out · Free delivery · Count · Live | Delivery = **Nawy Now** tag (yellow + black day segment). If `shipping_badge.color_hex/text_color_hex` are sent, they override the token colours |
| Rating | [5:140](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=5-140) | Size = Small · Medium; text Value, Count | yellow star; hide when rating_count = 0 |
| Price | [5:165](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=5-165) | Size = Small · Medium · Large; Discount = On · Off | was-price strikethrough tertiary + discount % green |
| Quantity stepper | [5:185](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=5-185) | Style = Cart (Qty=1 → trash, Qty>1 → minus) · PDP; text `Count` | plus disabled at max_order_quantity |
| Text field | [5:210](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=5-210) | State = Default · Focused · Filled · Error · Disabled | 48px, radius 8, label above, helper/error below |
| Segmented control | [5:221](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=5-221) | Selected = First · Second | Log in / Sign up, English / العربية |
| Selection control | [5:238](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=5-238) | Type = Radio · Checkbox · Switch; State = Off · On | teal when on |
| Status bar | [5:251](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=5-251) | Tone = Dark · Light | mock only |
| Media | [6:64](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=6-64) | Ratio = Square · Portrait · Banner · Wide · Circle · Tile | image well + placeholder icon (loading/error state) |
| Promo banner | [6:92](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=6-92) | Style = Teal · Yellow · Dark | art-direction stand-in only; the app renders server images |
| **Product card** | [6:181](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=6-181) | Layout = Grid (175w) · Rail (150w); booleans Best seller · Ad · Countdown · Delivery tag · Rating · Quick add · Wishlist; text Name | image well 200h (grid) / 150h (rail); heart 32 circle top-end; quick-add 36 square bottom-end; Ad bottom-start; countdown strip under image |
| Service tile | [6:260](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=6-260) | Service = Shop · Classifieds · Travel · Marketers · Live; State = Default · Selected · Compact | 84×76 tile with 40px 3D illustration; Selected = yellow; Compact = 32h pill for collapsed header |
| Search bar | [6:285](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=6-285) | Type = Home · Back · Typing | camera = visual search (hide; no API) |
| **App header** | [7:302](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=7-302) | State = Expanded · Collapsed | Expanded: status bar, service tiles, deliver-to, search, campaign strip. Collapsed (scroll > ~120px): service pills + search. Bottom radius 24 |
| **Tab bar** | [7:510](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=7-510) | Active = Home · Categories · Deals · Account · Cart; boolean Cart badge | Deals = raised 52px yellow circle (overlaps bar top by 22px); active = teal + filled icon |
| Deal section header | [7:541](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=7-541) | Style = Brand (teal tag) · Accent (yellow tag) · Countdown (red tag + HH MM SS boxes) | right "Shop deals" Small Primary pill → view_all_url |
| Section header | [7:542](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=7-542) | text Title; boolean Show action | "View all" link (text/link + chevron) |
| Top app bar | [9:338](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=9-338) | Type = Title · PDP | PDP: round surface-alt back / search pill / heart / share |
| List row | [9:380](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=9-380) | Type = Navigation · Value · Toggle · Destructive · Radio; boolean Divider | 52h, 22px leading icon, divider inset 16 |
| Category tile | [9:408](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=9-408) | State = Default · Expanded | 110w, 3 per row, gap 14 |
| Subcategory row | [9:409](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=9-409) | text Title | inline under an expanded tile; last row "View all" |
| Bottom sheet | [9:422](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=9-422) | text Title; boolean Footer | handle 40×4, top radius 24, scrim 50%, max 85% height |
| Empty state | [9:460](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=9-460) | text Title, Body; boolean Show CTA | 160px illustration + title/md + body + CTA |
| Skeleton | [9:496](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=9-496) | Type = Product card · List row · Banner · Tiles row | shimmer 1.2s bg/skeleton → bg/surface-alt |
| Toast | [9:517](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=9-517) | Type = Success · Error · Info | inverse bg, yellow action, 3s (errors 5s) |
| Sticky action bar | [9:541](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=9-541) | Type = PDP · Cart · Single | top radius 20, elevation/2, 12/16 padding + safe area |
| Timeline step | [9:567](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=9-567) | State = Done · Current · Upcoming | order tracking |
| Quick tile | [9:568](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=9-568) | text Label | account quick actions, 4 across |
| Image library | [17:373](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=17-373) | 44 images | generated with local ComfyUI (see §6) |

Interaction states that are not drawn as variants: **Pressed** = `*-pressed` token for filled buttons; ink ripple on surfaces at `text/primary` 8%. **Focus** = 2px `border/focus` ring with 2px offset. **Loading** = skeletons on first load, spinner in buttons, pull-to-refresh in teal.

---

## 4. Screens (Screens — EN, 390×844)

"Full scroll" frames show the whole scroll height. Sticky bars are pinned at the bottom of the frame.

| # | Screen | Node | API |
|---|---|---|---|
| 01 | Splash | [11:3](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=11-3) | — (logo lockup placeholder; P3 delivers logo) |
| 02 | First run — country & language | [11:27](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=11-27) | `/v1/countries` |
| 03 | Home — full scroll (every block type) | [11:86](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=11-86) | `/{site}/home` + classified sections |
| 03b | Home — scrolled, collapsed header | [11:1540](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=11-1540) | |
| 04 | Categories — grid | [14:1175](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=14-1175) | `/categories/browse` |
| 04b | Categories — expanded | [14:1380](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=14-1380) | `children[]` |
| 05 | Search — idle (recent + trending) | [14:1604](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=14-1604) | `/search/popular` |
| 05b | Search — suggestions | [14:1751](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=14-1751) | `/search/suggestions` |
| 06 | Listing / results (filter bar, sponsored row, 2-col grid) | [14:1869](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=14-1869) | `/search`, `/products` |
| 06b | Listing — Filter sheet | [14:2208](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=14-2208) | `facets` |
| 06c | Listing — Sort sheet | [14:2718](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=14-2718) | `sort` enum |
| 07 | PDP — full scroll | [16:2321](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=16-2321) | `/l/{url_param}` |
| 07b | PDP — Added-to-cart sheet | [16:3224](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=16-3224) | `POST cart/items` |
| 07c | PDP — More offers sheet | [16:3515](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=16-3515) | `other_sellers` |
| 08 | Cart — filled (grouped by fulfilment) | [19:2549](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=19-2549) | `/cart` `shipping_groups` |
| 08b | Cart — empty | [19:3086](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=19-3086) | `suggested_products` |
| 09 | Checkout — address | [19:3438](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=19-3438) | `/addresses`, `/receivers` |
| 09b | Address — add/edit (also Account › Addresses) | [19:3520](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=19-3520) | `POST/PUT /addresses` |
| 09c | Checkout — shipping | [19:3614](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=19-3614) | `/checkout/shipping-methods` |
| 09d | Checkout — payment | [19:3733](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=19-3733) | `/payment-gateways`, `cart/wallet` |
| 09e | Checkout — review & place order | [19:3838](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=19-3838) | `checkout/prepare` → `place-order` |
| 09f | Order placed — success | [19:3956](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=19-3956) | `checkout/{n}/confirmation` |
| 10 | Login | [20:3112](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=20-3112) | `auth/login` |
| 10b | Sign up | [20:3162](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=20-3162) | `auth/register` (email required, G6) |
| 10c | Verify phone (OTP) | [20:3242](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=20-3242) | `security/verify-phone` |
| 10d | Forgot password — reset with OTP | [20:3287](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=20-3287) | `/v1/otp/send` + `/verify` |
| 11 | Account — guest | [20:3351](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=20-3351) | client-side |
| 11b | Account — signed in (full hub) | [20:3554](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=20-3554) | `auth/me`, `account/dashboard` |
| 12 | Orders — list | [21:3536](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=21-3536) | `/orders` |
| 12b | Order detail | [21:3759](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=21-3759) | `/orders/{n}` |
| 12c | Order tracking | [21:3896](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=21-3896) | `/api-orders/{n}/tracking` |
| 13 | Wishlist | [21:3995](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=21-3995) | `/wishlist/groups` |
| 14 | Addresses | [21:4272](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=21-4272) | `/addresses` |
| 15 | Wallet & credits | [21:4348](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=21-4348) | `/wallet`, `/wallet/transactions` |
| 16 | Gift cards (buy + redeem) | [21:4418](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=21-4418) | `gift-card-store`, `gift-card-wallet` |
| 17 | Classifieds — sections | [22:3951](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=22-3951) | `/classified/sections` |
| 17b | Classifieds — list | [22:4160](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=22-4160) | `/browse/classified/*` |
| 17c | Classified — detail | [22:4268](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=22-4268) | `/listings/classified/{n}` |
| 18 | Travel — list | [22:4353](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=22-4353) | `/travel` |
| 18b | Travel — package detail | [22:4522](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=22-4522) | `/listings/travel/{slug}`, units |
| 19 | Marketers — directory | [23:4208](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=23-4208) | `public/v1/{site}/marketers` |
| 19b | Marketer — profile | [23:4414](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=23-4414) | `marketers/{slug}` |
| 20 | Live — streams | [23:4705](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=23-4705) | `public/v1/streams` |
| 20b | Live — player | [23:4830](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=23-4830) | `streams/{id}` (no shop-the-stream, G7) |
| 21 | Deals tab | [23:4904](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=23-4904) | mega_deals + `products?category=deals` (G5) |

**AR / RTL (Screens — AR page):** Home [24:4722](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=24-4722) · PDP [25:4722](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=25-4722) · Cart filled [25:6013](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=25-6013) · Cart empty [25:6768](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=25-6768) · Account guest [25:7281](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=25-7281) · Account signed in [25:7542](https://www.figma.com/design/gFUb7BmuOFNiHNwzoMJRQj/Nawy-Customer-App?node-id=25-7542). These are **detached, mirrored references**. In Flutter do not build separate RTL widgets: use `Directionality` and `EdgeInsetsDirectional`, `AlignmentDirectional` and `start`/`end` everywhere. The AR frames show the expected result.

Home block mapping (frame 03, top to bottom): App header → `hero_slider` (carousel with peek, dots) → `image_slider` (rounded category icons, 4 per row, optional badge) → `mega_deals` (Countdown deal header + rail with countdown strips) → `product_row` best_sellers (Section header + rail) → `promo_tiles` (2×2 tiles: badge text + label + image) → `category_pills` (image pill rail) → `full_banner` (2:1 mobile) → `ad_images_2col` (Ad badge) → `product_row` category in deal style (Brand deal header on accent-subtle band) → classified sections (rail) → `product_row` grid. Unknown blocks are skipped. A block's `background_color` (if set) replaces the band colour.

---

## 5. Layout, spacing and type rules

- **Frame:** 390pt wide reference. Side gutter is 16 (`layout/gutter`) everywhere, except full-bleed banners/gallery and horizontal rails (rails start at 16 and bleed off the far edge; in RTL they start at the right).
- **Canvas** is `bg/canvas` grey. Content sits on white `bg/surface` cards with radius 16 and padding 16 (12 inside dense groups). Lists use grouped white cards with radius 16 and 52px rows.
- **Vertical rhythm:** 16 between home blocks, 12 between cards on secondary screens, 8 between items inside a card, 4 between a title and its meta.
- **Grids:** 2-col product grid = 2 × 175 + 8 gap. Rails: card 150w, gap 8, show about 2.4 cards to signal scroll. Category grid: 3 × 110, gap 14. Classified/travel cards: full width or 200–220w in rails.
- **Product card anatomy:** image well (radius 12, top-start Best seller badge with top-start radius matching the card, top-end heart, bottom-end quick-add, bottom-start Ad) → optional countdown strip → 8px padded body: name (body/md, 2 lines) → rating (S) → price (M grid / S rail) → delivery tag.
- **Sticky elements:** tab bar (Home, Categories, Account, Cart roots), sticky action bar (PDP, checkout steps, cart above the tab bar), collapsing header on Home. Content gets bottom padding equal to the bar height + 16 so the last item is reachable.
- **Sheets:** always over a 50% scrim, handle + title/md + close (32 circle), content padding 16, footer CTA full width Large.
- **Touch targets:** at least 44×44 (icons inside 32–40 circles get the larger hit area).
- **Type pairing:** one family (Cairo) for EN and AR. Do not scale Arabic separately; Cairo's Arabic metrics match its Latin. Use `title/*` for headings, `body/*` for copy, `label/*` for anything tappable, `price/*` only for money.
- **Colour use:** teal = brand, primary action, selection. Yellow = promotion, active vertical, Deals tab, Nawy Now tag. It always carries dark text. Green = savings / positive only. Red = urgency (timers), errors, LIVE, counts. Blue (`text/link`) = text links only, never buttons.
- **Copy:** never show server `site_name`, tagline or footer (G9: they still say "Noon"). Hard-code Nawy brand strings.
- **RTL:** mirror layout, padding and alignment, and mirror the directional icons (chevrons, back arrow, "arrow-up-left" suggestion fill). Do not mirror the logo, product images, media play icons or digits.

---

## 6. Imagery

All raster art in the Figma file was generated with the local ComfyUI (PLAN §6) and saved in `customer_app/assets/design_src/`. Prompts and seeds are in `customer_app/assets/design_src/PROMPTS.md`. The `*_cut.png` files have transparent backgrounds.

- **Product photos (`product_*`), hero banners, classifieds/travel/marketer/live photos** are **sample content for the mockups only**. The app always shows server images, so these files must not ship in the app bundle.
- **3D clay illustrations** (`tile_*_cut` for the 5 service tiles, `empty_*_cut` for empty states: cart, wishlist, orders, search, offline; `onboard_welcome_cut`; `splash_art`; `giftcard_art`) are candidates for the shipped assets. P3 should review, upscale/clean and move the chosen ones to `assets/`.
- The logo mark on the Splash is a placeholder. The logo, icons and badges stay vector (P3).

---

## 7. Behaviour notes for P4–P8

- Home header collapses at scroll offset about 120: Expanded → Collapsed. Animate height 200ms with ease-out; tiles fade out and pills fade in.
- Quick-add (+) on a card: with a single variant, add 1 and show the Added-to-cart sheet. With variants, open the PDP.
- Countdowns run client-side from `seconds_remaining`. Hide at 0.
- Hide these blocks when their data is empty: installments (`payment_options`), coupons, warranty plans, bought-together, reviews, more offers.
- Wishlist heart is hidden on `listing_type = admin` cards (G16).
- Camera button in the search bar: hidden in v1 (no visual-search API).
- `egy` empty home: show the Empty state component (offline/empty illustration) with "Explore categories".
