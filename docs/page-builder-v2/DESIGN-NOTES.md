# Page Builder v2: design notes for the storefront developer

Date: 2026-12-02. Source of truth: Figma `jxBNi8Fkc8AdRNRv3X0mjc`, pages `13 Section Library` (38:2), `14 Home — Default` (38:3), `15 Page Builder v2 — Admin` (38:4). Node ids: `figma-ledger.json`. PNG exports: `figma/`.
All numbers are px at desktop 1440 (content 1408) and mobile 390 (content 358). Tablet follows spec §2; it was not drawn.

## 1. Global rules

| Token | Value |
|---|---|
| Page background | `neutral/100` #F3F4F8. Sections sit on it as white panels or solid colour bands |
| Container | max 1800, gutters 16 (1440 → 1408 content; 390 → 358) |
| Section gap | 32 desktop, 20 mobile |
| Heading → body gap | 12 (rails, grids), 16 (banners, tiles) |
| Card / tile gap | 16 banners and quad cards, 12 product cards, 8–10 mobile |
| Radius | 16 banners, bands, panels · 12 cards, promo tiles · 8 images inside cards · 999 pills, circles · 6 chips, countdown digits |
| Shadow | `e1` quad cards, circle rings, deal-of-day card · `e2` arrow buttons, add-to-cart · none on bordered cards (border OR shadow) |
| Borders | 1px `border/default` #E6E8EE on product, deal, classified cards and brand chips |
| Brand colours | teal/600 #06807F primary · teal/800 #11535F, teal/900 #0D3D45 dark bands · yellow/500 #F8B200 deals, CTA on dark, badges · coral/500 #F36302 discount, urgency · teal/50 #EEF8F7, yellow/50 #FFF6DB tints |
| Text | primary neutral/900 · secondary neutral/600 · muted neutral/500 · on dark white / teal/100 |
| Fonts | Inter (EN), Cairo (AR). Cairo needs about 1.3 line-height |

Type scale (Figma style → size / weight): Hero 44/800 · Title XL 32/800 · Display 28/700 · H1 22/700 · H2 18/700 · H3 16/600 · Body 14/400 · Body Strong 14/600 · Small 13/400 · Caption 12/400 · Caption Strong 12/600 · Micro 11/600 · Price 20/700 · Caption Strike 12 line-through. `Hero`, `Title XL`, `Price`, `Caption Strike` are new styles added for the storefront (EN and AR).

Buttons on imagery: pill, radius 999. Large 12×24 padding with H3 text (hero), normal 8×16 with Body Strong. Yellow (teal/900 text) on dark or photo backgrounds, white (teal/800 text) on teal/coral tiles, teal/900 (white text) on yellow tiles.

## 2. Shared primitives

| Primitive | Spec |
|---|---|
| Section heading, plain | title H1 22 (H2 18 mobile), optional subtitle Small 13 secondary, 2 gap. "View all" pill: teal/50 bg, teal/700 Body Strong, 16 chevron, padding 8/10/8/14 |
| Section heading, ribbon | teal/800 flag, height 44, radius 10 on the start side, notched tail 22 wide on the end side, yellow bolt 18 + white H2 title. 2px teal/800 rule under the whole row, 8 padding below. "View all" pill is white with a 1px border |
| Product card | desktop 220 wide fluid (6 per row = 219), padding 10, gap 8, radius 12, 1px border. Image 200 high, radius 8, `object-fit: cover` on #F3F4F8. Badge top-start (yellow/500, Micro, radius 6, padding 3×8). Wishlist 30 circle top-end. Add-to-cart 36 circle bottom-end, 8 inset, white, e2, teal cart icon 20. Name Small 13, 2 lines, ellipsis. Rating: 14 star yellow, Caption Strong value, Caption muted count. Price row gap 6: currency Caption, price 20/700, old price 12 strike muted, "% OFF" Caption Strong coral. Footer: "express" chip (yellow/500, Micro, bolt 10, radius 4) + ETA Caption secondary |
| Product card, mobile | 164 wide, padding 8, gap 6, image 148, price H3 16, discount shown as "-37%", ETA "Tomorrow" |
| Deal card | padding 12, gap 8, image 170 high radius 8, coral discount chip top-start (Body Strong white, radius 6, 4×8), name 2 lines, price 20/700 + strike, progress bar 6 high (neutral/200 track, coral fill, radius 3), "Selling fast" coral + "62% claimed" muted |
| Quad card | white, radius 12, e1, padding 16, gap 12. Title H2, 2×2 grid gap 10, image radius 8, label Caption secondary, link Body Strong teal/700. Desktop 340×420, mobile 240×320 |
| Promo tile | tinted (teal/50, yellow/50, amber/100, teal/100), radius 12, padding 12/12/0/12, title Body Strong, sub Caption Strong coral, image fills the rest with radius 8 on top corners |
| Category circle | desktop 104 image in a 3px white ring (e1), label Caption Strong, max 2 lines, column 112. Mobile 68 image, label Micro, column 76 |
| Countdown | digit chips 34 wide, radius 6, H3 16 digits, ":" between, gap 4. Dark tone (teal/900 chips) on light, light tone (white chips) on dark. Always `dir="ltr"` |
| Arrow button | 40 circle, white, e2, 20 chevron. Sits half outside the rail's end edge, vertically centred on the images. Mirrors in RTL |
| Media caption | on the start side of the artwork, max 46% of tile width: optional eyebrow chip, title, subtitle, CTA; gap 10 |

## 3. Templates

Heights are fixed on desktop unless marked fluid. Images are `object-fit: cover`; the anchor column tells `object-position` (start/end are logical: mirror in RTL and use the `-ar` file).

### Hero
| Template | Desktop | Mobile | Image anchor |
|---|---|---|---|
| `hero_full` | 1408×440, radius 16. Caption 64 from start, width 520: eyebrow, title Hero 44, subtitle H3, large yellow CTA. Arrows 12 inset. Dots pill 26 from bottom | square slides 326, gap 8, next slide peeks 24. Caption on top 20 inset: title Display 28, CTA. No subtitle, no arrows | desktop: end centre. mobile: centre bottom |
| `hero_side_banner` | 928 + 464, height 400, gap 16. Slider caption width 330, title Title XL 32, subtitle Body, 40% black→0 gradient scrim over the start 60% (the 3:1 art is cropped, so text needs it). Side banner: caption top-start 24 inset, title H1 | slider 358×358, then banner 358×170 (title H2, caption 150 wide), gap 12 | slider: end. banner: end bottom |
| `hero_side_stack` | 928×400 slider + column of two 464×192 tiles, gap 16 | slider 358×358, then two 173×110 tiles side by side (title only) | tiles: end centre |
| `hero_cards_overlay` | hero 1408×480, a 200px fade to the page colour from y=280. Four 328×400 quad cards start at y=300, 24 side inset, 16 gap. Block height 700. Caption dark text, top-start (64, 36) | hero 358×300, then cards 240×320 in a horizontal scroll, gap 10 | hero: end, 20% from top |

### Banners and tiles
| Template | Desktop | Mobile |
|---|---|---|
| `banner_full` | 1408×240, caption 64 from start, title Title XL | 358×140, title H2 |
| `banner_split` | 835 + 557 (60/40), height 280, gap 16 | stacked 358×170, gap 12 |
| `banner_duo` | 2 × 696, height 240 | stacked 358×160 |
| `banner_trio` | 3 × 458.67, 16:9 (258 high) | horizontal snap scroll, tiles 300×169, gap 10 |
| `banner_quad` | heading + white panel (padding 16). 4 tiles: image 340×~214 radius 16, title Body Strong and subtitle Caption centred below, tile height 262 | 2×2, tile 161×170, panel padding 12, gap 12 |
| `featured_mosaic` | 928×480 + two 464×232. Big tile: title Hero 44, subtitle H3, yellow CTA | 358×268, then two 173×120 (title only, top-start) |
| `image_carousel` | heading + 8 tiles: square image radius 16 (162), title Body Strong, subtitle Caption coral, centred. Arrow at the end | tiles 104 wide, gap 10, 3.2 visible |

### Products and deals
| Template | Desktop | Mobile |
|---|---|---|
| `product_carousel` | heading (plain or ribbon) + white panel radius 16 padding 16, 6 cards gap 12, arrow at end | panel padding 12, cards 164 gap 8, 2.1 visible |
| `product_grid` | heading + panel, 2 rows × 6, gap 12 | 2 columns × 2 rows, gap 8 |
| `product_spotlight` | portrait banner 340 wide, full height of the rail (≈486), caption top 24 inset (eyebrow, Title XL, subtitle, yellow CTA) + panel (1052) with its own heading and 4 cards | banner 358×150 on top with a teal scrim under the text (title H1 + CTA), then the rail |
| `flash_sale` | teal/900 band radius 16 padding 20, gap 16. Header: 40 yellow bolt disc, title H1 yellow, subtitle Small teal/100, "Ends in" + light countdown, white "View all" pill at the end. 6 cards | padding 12; header = bolt 32 + title H2 + countdown at the end; 2.1 cards |
| `deals_cluster` | 3 panels × 458.67, equal height (≈420), radius 16, padding 16, gap 12. Left white: title H2 + 2×2 promo tiles. Centre yellow/500: title, "Ends in" + dark countdown, 2 deal cards. Right white: title + 2 horizontal tiles (text start, 170 square image end) | stacked in the same order; promo rows 150 high; right panel tiles side by side |
| `mega_deals` | yellow/50 panel with 1px yellow/500 border, header (title H1, dark countdown, "View all"), 4 deal cards gap 16 | 2×2, gap 8 |
| `deal_of_day` | card 696×348 (white, e1, padding 24): image 300 square radius 12, coral "DEAL OF THE DAY" chip, title H1 2 lines, rating, price Title XL 32 + strike + coral chip, saving line (green), "Ends in" + countdown, primary button. Two 696×166 tiles beside it | card stacked (image 334×200), then two 358×150 tiles |

### Discovery
| Template | Desktop | Mobile |
|---|---|---|
| `category_circles` | teal/50 band radius 16, padding 20×24, heading inside, 12 circles spread across | padding 16×12, 2 rows, 76 columns, gap 8, the two rows scroll together |
| `category_quad_cards` | 4 quad cards 340×420, gap 16 | scroll, 240×320, gap 10 |
| `brand_strip` | heading + 8 chips, height 76, radius 12, 1px border, gap 12; logo max 60% of chip | chips 108×56, gap 8 |
| `quick_entries` | 4 tiles height 96, radius 16, padding 20, solid colours in this order: teal/600, yellow/500, coral/500, teal/900. White 52 icon disc, title H2, subtitle Small, chevron 22 | 2×2, height 64, icon disc 36, title Body Strong, no subtitle or chevron |
| `search_trends` | heading (no "View all") + wrapping chips: white, 1px border, radius 999, padding 8×14, search icon 14, Small text, gap 8 | same, up to 9 chips |

### Engagement and content
| Template | Desktop | Mobile |
|---|---|---|
| `countdown_banner` | coral/500 band radius 16, padding 24×40: title Title XL + subtitle H3 (white), timer units 64×64 white radius 10 with Title XL digits and Caption Strong labels, large yellow CTA | stacked and centred, padding 20×16, units 52, title H1 |
| `video_spotlight` | 1408×792 (16:9), radius 16, 38% dark overlay, 96 white play disc, duration chip top-start, caption bottom-start (48 inset): title Hero, subtitle H3, white CTA | 358×201, play 56, title H2 only |
| `rich_text` | centred column max 760: Display 28 heading, Body paragraphs (secondary), links teal/700 Body Strong, 12 gap | full width, H1 heading |
| `newsletter` | teal/600 band, padding 28×40: 56 white mail disc, title H1 white, subtitle Small; field 460 wide, white pill, yellow "Subscribe" inside | stacked, padding 20×16, field full width |
| `value_props` | white panel, 4 columns: 48 teal/50 disc with 24 teal icon, title Body Strong, text Caption secondary | 2×2, disc 40, title only (Caption Strong) |
| `app_download` | teal/800 band 1408×280, copy 56 from start (chip, Title XL, H3 teal/100, two store badges), phone image 440×280 flush to the end with a 160px teal/800→0 blend on its inner edge | stacked: copy (padding 20×16), then image 358×210 |
| `divider` | 12 above and below, 1px `border/strong` line | same |

### Marketplace
| Template | Desktop | Mobile |
|---|---|---|
| `featured_marketers` | heading + white panel, 8 columns: 92 avatar in a 2px yellow ring (4 gap), name Body Strong, followers Caption muted, "Visit store" teal/50 pill | columns 104, avatar 72, 3.2 visible |
| `classifieds_showcase` | heading + 4 cards: image 190 high, condition chip (teal/900, Micro) top-start, body padding 12: title Small 2 lines, price H3, pin 14 + "area · time" Caption muted | cards 200 wide, image 130, gap 8 |
| `placement_banner` | 1408×200, caption like `banner_full`, "Sponsored" chip top-end (white 90%, Micro) | 358×120 |

## 4. RTL

- Mirror everything with logical properties. Text sides, chevrons, arrows, ribbon tail, return and truck icons flip. Countdown digits, prices and phone numbers stay LTR.
- Use the `-ar` image wherever the manifest has `locale: "ar"` and mirror `object-position` (end → the visual left).
- Price row reads currency, price, old price, discount from the right. Currency label "د.إ".
- Arabic titles run about 10% wider; keep hero titles to 2 lines at 330 caption width.

## 5. Default imagery

`backend/resources/page-builder/defaults/` (63 WebP, 1.23 MB) + `manifest.json`. Desktop banners keep the start half empty, mobile heroes and the spotlight keep the top half empty. Square tiles have no text side (`locale: null`).

| Key | Size | Used by |
|---|---|---|
| `hero-1..3` desktop / mobile | 1920×640 / 1080×1080 | hero slides (electronics, fashion, home & kitchen) |
| `side-banner` | 800×640 | hero_side_banner banner slot |
| `trio-1..3` | 960×540 | banner_trio, hero_side_stack, banner_split |
| `mosaic-1`, `mosaic-2..3` | 1280×960, 960×480 | featured_mosaic, banner_duo, deal_of_day tiles |
| `quad-1..4` | 800×800 | banner_quad |
| `cluster-1..6` | 600×600 | deals_cluster tiles, deal cards |
| `cat-<slug>-1..4` | 600×600 | category_quad_cards, category circles, demo product images |
| `spotlight` | 720×1080 | product_spotlight |
| `carousel-1..8` | 480×480 | image_carousel |
| `app-phone` | 900×1100 | app_download |

## 6. Admin builder (page 15)

1440×960. Top bar 60 (page picker, status badge, save state, device switch, Preview, Version history, Reset to default, Publish). Left pane 320: section cards (grip, 52×34 wireframe thumb, label, key or status badge, toggle; selected card shows move / duplicate / delete), dashed "Add section" rows. Canvas: white page 712 wide on `bg/subtle`, sections drawn from `layout()` with real images, selected block 2px `border/focus`, hidden sections at 60% opacity with a neutral badge, incomplete blocks dashed. Right pane 360: breadcrumb, title, Tabs (Content | Section), slide chips, EN/AR switch, fields, sticky footer with dirty state, Ctrl+S hint, Discard and Save.
Library modal 1200×800, radius 16, e3: header (title, search 340, insert position, close), categories 232, card grid 3 columns (wireframe thumb, name, 2-line description, origin badge, block count; selected = 2px focus border on brand-soft), detail pane 340 (desktop + mobile wireframes, block list, "added hidden" note, full-width "Add to page").
Wireframe role colours: slider teal/300, image teal/100, products yellow/50 with yellow/500 outline, categories violet/100, text neutral/200.
