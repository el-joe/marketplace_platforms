# Home page build guide (Page Builder v2)

Build the default home page yourself, section by section, in **Admin → Page Builder**.
Images are in the `images/` folder next to this file (63 WebP files, 1.4 MB). Folder numbers match the section numbers below.
All texts below are exactly what the built-in default home uses (same as the Figma board "14 Home — Default").

## Before you start

1. The new builder must be deployed on the server and `php artisan migrate` run. The migrations convert existing pages automatically.
2. Open **Page Builder** and pick the country's **Home** page.
3. Shortcut: **Reset to default** in the top bar builds everything in this guide in one click (your current layout stays in **Version history**). Use the manual steps if you want to build or adjust it yourself.

## How to add any section

1. Click **+ Add section** at the position you want.
2. Pick the template named in each section below, then **Add to page**.
3. Click a block in the canvas, fill the fields on the right, press **Save** (Ctrl+S).
4. Images: `-en` file in the English slot, `-ar` file in the Arabic slot. Files without `-en`/`-ar` go in both.
5. On a published page a new section starts **hidden**. Check it with **Preview**, then switch it on.

Links are storefront paths (no domain, no `/uae-en` prefix): `/deals`, `/category`, `/marketers`, `/classified`, `/category?scope=global`, or a category page such as `/electronics`. Replace `/category` with your real category paths where it fits.

Text colours used: light `#ffffff` on dark artwork, dark `#0d3d45` on the yellow/light artwork.

> The default copy contains sample offers ("AED 79", "Up to 50% off", "Delivered in 60 minutes", "Join 250,000 shoppers", "On orders over AED 100", "15 days"). Change them to your real prices and policies, and to the right currency per country.

## Section order

| # | Admin label | Template (library name) | Library category |
|---|---|---|---|
| 1 | Hero | Hero + side banner | Hero |
| 2 | Quick entries | Quick entries | Discovery |
| 3 | Category circles | Category circles | Discovery |
| 4 | Deals | Deals cluster | Products & deals |
| 5 | Flash sale | Flash sale | Products & deals |
| 6 | Featured offers | Three banners | Banners & tiles |
| 7 | Best sellers | Product carousel | Products & deals |
| 8 | Category cards | Four category cards | Discovery |
| 9 | New arrivals | Banner + products | Products & deals |
| 10 | Mid-page placement banner | Placement banner | Marketplace |
| 11 | Featured collections | Featured mosaic | Banners & tiles |
| 12 | Top rated | Product carousel | Products & deals |
| 13 | Top brands | Brand strip | Discovery |
| 14 | Celebrity stores | Featured marketers | Marketplace |
| 15 | Classifieds | Classifieds showcase | Marketplace |
| 16 | More reasons to shop | Four tiles | Banners & tiles |
| 17 | Trending now | Product grid | Products & deals |
| 18 | Value props | Value props | Engagement & content |
| 19 | App download | App download | Engagement & content |
| 20 | Newsletter | Newsletter | Engagement & content |

---

## 1. Hero — "Hero + side banner"

Two blocks: a slider (2/3 width) and one banner (1/3).

**Block "Slider"** — 3 slides. Every slide: Text colour `#ffffff`, Text position `left`, Overlay `0`.

| Field | Slide 1 | Slide 2 | Slide 3 |
|---|---|---|---|
| Desktop image EN / AR | `01-hero/hero-1-desktop-en.webp` / `-ar` | `hero-2-desktop-en.webp` / `-ar` | `hero-3-desktop-en.webp` / `-ar` |
| Mobile image EN / AR | `hero-1-mobile-en.webp` / `-ar` | `hero-2-mobile-en.webp` / `-ar` | `hero-3-mobile-en.webp` / `-ar` |
| Badge EN | MEGA ELECTRONICS SALE | — | — |
| Badge AR | تخفيضات الإلكترونيات الكبرى | — | — |
| Title EN | Up to 50% off top tech | The new season is here | Everything for your home |
| Title AR | خصم حتى 50% على أفضل الأجهزة | الموسم الجديد وصل | كل ما يحتاجه منزلك |
| Subtitle EN | Laptops, audio and wearables. Free delivery today. | Bags, sneakers and accessories you will love. | Kitchen and home essentials, delivered to your door. |
| Subtitle AR | لابتوبات وسماعات وساعات ذكية. توصيل مجاني اليوم. | حقائب وأحذية رياضية وإكسسوارات ستعجبك. | مستلزمات المطبخ والمنزل تصلك إلى باب بيتك. |
| Button EN / AR | Shop the sale / تسوّق العروض | Shop now / تسوّق الآن | Shop now / تسوّق الآن |
| Button link | `/deals` | `/category` | `/category` |

**Block "Banner"** — first create a banner in Admin → Banners: Name `Home side banner`, Placement `Page builder only (no placement)`, Image `01-hero/side-banner-en.webp` / `side-banner-ar.webp`, link `/deals`. Select it in the block's **Banner** picker, then fill the block fields:

| Field | EN | AR |
|---|---|---|
| Badge | FRAGRANCE WEEK | أسبوع العطور |
| Title | Scents from AED 79 | عطور ابتداءً من 79 د.إ |
| Subtitle | Perfumes, oud and gift sets | عطور وعود وأطقم هدايا |
| Button | Shop beauty | تسوّق الجمال |

Text colour `#0d3d45`, Text position `left`.

## 2. Quick entries — "Quick entries"

One block, four entry tiles, no images.

| # | Type | Icon | Title EN / AR | Subtitle EN / AR | Link |
|---|---|---|---|---|---|
| 1 | Celebrity stores | store | Celebrity stores / متاجر المشاهير | Shop what the stars love / تسوّق ما يحبه النجوم | automatic (`/marketers`) |
| 2 | Global | globe | Global store / المتجر العالمي | Brands from around the world / ماركات من حول العالم | automatic (`/category?scope=global`) |
| 3 | Classifieds | tag | Classifieds / الإعلانات المبوبة | Buy and sell near you / بِع واشترِ بالقرب منك | automatic (`/classified`) |
| 4 | Custom | clock | Today's deals / عروض اليوم | New offers every morning / عروض جديدة كل صباح | `/deals` |

Tiles 1–3 hide themselves when their destination is empty in that country.

## 3. Category circles — "Category circles"

- Section tab: Title `Shop by category` / `تسوّق حسب الفئة`, Button `View all` / `عرض الكل` → `/category`.
- Block "Categories": leave the list empty for automatic (featured categories), Max items `12`. Or pick 12 by hand.
- Circle images are each category's own image (Admin → Categories; mark categories **Featured** to control the automatic list).

## 4. Deals — "Deals cluster"

**Left block** — Title `In focus` / `في دائرة الضوء`. Four tiles, all link to `/deals`:

| Tile | Image | Label EN / AR | Badge (offer line) EN / AR |
|---|---|---|---|
| 1 | `04-deals/cluster-1.webp` | Headphones / سماعات | Up to 40% off / خصم حتى 40% |
| 2 | `cluster-2.webp` | Sneakers / أحذية رياضية | From AED 99 / ابتداءً من 99 د.إ |
| 3 | `cluster-3.webp` | Fragrance / عطور | Up to 50% off / خصم حتى 50% |
| 4 | `cluster-4.webp` | Blenders / خلاطات | From AED 149 / ابتداءً من 149 د.إ |

**Center block "Mega deals"** — Title `Mega deals` / `عروض ميجا`, View-all link `/deals`, End date = your campaign end (default: 7 days from today), countdown on. Add the deal products by hand (2–4 products).

**Right block** — Title `Top picks` / `اختياراتنا لك`. Two tiles, link `/deals`, Button `Shop now` / `تسوّق الآن`:

| Tile | Image | Label EN / AR | Badge EN / AR |
|---|---|---|---|
| 1 | `cluster-5.webp` | Smartwatches / ساعات ذكية | Up to 35% off / خصم حتى 35% |
| 2 | `cluster-6.webp` | Backpacks / حقائب ظهر | From AED 59 / ابتداءً من 59 د.إ |

## 5. Flash sale — "Flash sale"

- Section tab: Title `Flash Sale` / `عروض خاطفة`, Subtitle `Weekend price drops · limited stock` / `تخفيضات نهاية الأسبوع · كمية محدودة`, Button `View all` / `عرض الكل` → `/deals`.
- Block "Sale": leave **Flash sale** empty to show the current live sale, or pick one.
- Shows only while a flash sale is live (Admin → Flash sales). No images.

## 6. Featured offers — "Three banners"

All tiles: Link `/category`, Text position `left`.

| Tile | Image EN / AR | Title EN / AR | Subtitle EN / AR | Button EN / AR | Text colour |
|---|---|---|---|---|---|
| 1 | `06-featured-offers/trio-1-en.webp` / `-ar` | Latest mobiles / أحدث الجوالات | From AED 399 / ابتداءً من 399 د.إ | Shop now / تسوّق الآن | `#ffffff` |
| 2 | `trio-2-en.webp` / `-ar` | Fresh grocery / بقالة طازجة | Delivered in 60 minutes / توصيل خلال 60 دقيقة | Order now / اطلب الآن | `#0d3d45` |
| 3 | `trio-3-en.webp` / `-ar` | Sports & fitness / الرياضة واللياقة | Gear up from AED 29 / تجهّز ابتداءً من 29 د.إ | Shop sports / تسوّق الرياضة | `#ffffff` |

## 7. Best sellers — "Product carousel"

- Section tab: Title `Best sellers` / `الأكثر مبيعاً`, Subtitle `Picked for you from top-rated stores` / `مختارة لك من أفضل المتاجر`, Button `View all` / `عرض الكل` → `/category`.
- Block "Products": Source `Best sellers`, Max products `12`.

## 8. Category cards — "Four category cards"

Every card: Button `See more` / `شاهد المزيد` → `/category`; tile links `/category` (or the matching category). Image number = tile number.

| Card | Images | Title EN / AR | Tile 1 | Tile 2 | Tile 3 | Tile 4 |
|---|---|---|---|---|---|---|
| 1 | `08-category-cards/cat-electronics-1..4.webp` | Top electronics / أفضل الإلكترونيات | Mobiles / الجوالات | Laptops / لابتوبات | Audio / سماعات | Speakers / مكبرات صوت |
| 2 | `cat-fashion-1..4.webp` | Fashion picks / مختارات الأزياء | Sneakers / أحذية رياضية | Handbags / حقائب يد | Shirts / قمصان | Sunglasses / نظارات شمسية |
| 3 | `cat-home-1..4.webp` | Home refresh / تجديد المنزل | Armchairs / كراسي | Lighting / إضاءة | Cookware / أواني الطهي | Cushions / وسائد |
| 4 | `cat-beauty-1..4.webp` | Beauty edit / مختارات الجمال | Fragrance / عطور | Makeup / مكياج | Skincare / العناية بالبشرة | Hair care / العناية بالشعر |

## 9. New arrivals — "Banner + products"

- Section tab: Title `New arrivals` / `وصل حديثاً`, Subtitle `Added in the last 7 days` / `أضيفت خلال آخر 7 أيام`, Button `View all` / `عرض الكل` → `/category`.
- Block "Banner": Image `09-new-arrivals/spotlight-en.webp` / `spotlight-ar.webp`, Badge `JUST IN` / `وصل للتو`, Title `New arrivals` / `وصل حديثاً`, Subtitle `Fresh drops added every day` / `منتجات جديدة تضاف كل يوم`, Button `Explore new` / `اكتشف الجديد` → `/category`, Text colour `#ffffff`, position `left`.
- Block "Products": Source `New arrivals`, Max products `10`.

## 10. Mid-page placement banner — "Placement banner"

- Block "Placement": choose the home mid-page placement.
- Shows the banner booked on that placement (Admin → Banners / Ad slots); empty when nothing is booked.

## 11. Featured collections — "Featured mosaic"

Tile 1 is the large one (2/3); tiles 2–3 are stacked beside it. All: Link `/category`, Text position `left`.

| Tile | Image EN / AR | Badge EN / AR | Title EN / AR | Subtitle EN / AR | Button EN / AR | Text colour |
|---|---|---|---|---|---|---|
| 1 (large) | `11-featured-collections/mosaic-1-en.webp` / `-ar` | HOME MAKEOVER / جدّد منزلك | Furniture & decor / الأثاث والديكور | Sofas, lighting and rugs up to 35% off / كنب وإضاءة وسجاد بخصم حتى 35% | Shop home / تسوّق المنزل | `#ffffff` |
| 2 | `mosaic-2-en.webp` / `-ar` | — | Toys & kids / الألعاب والأطفال | Play more for less / متعة أكثر بسعر أقل | Shop toys / تسوّق الألعاب | `#0d3d45` |
| 3 | `mosaic-3-en.webp` / `-ar` | — | Watches & accessories / الساعات والإكسسوارات | Up to 60% off / خصم حتى 60% | Shop now / تسوّق الآن | `#ffffff` |

## 12. Top rated — "Product carousel"

- Section tab: Title `Top rated` / `الأعلى تقييماً`, Heading style **Ribbon**, Button `View all` / `عرض الكل` → `/category`.
- Block "Products": Source `Top rated`, Max products `12`.

## 13. Top brands — "Brand strip"

- Section tab: Title `Top brands` / `أشهر الماركات`, Button `View all` / `عرض الكل` → `/category`.
- Block "Brands": add 8 brands that have a logo, Max items `8`. Logos come from Admin → Brands.

## 14. Celebrity stores — "Featured marketers"

- Section tab: Title `Celebrity stores` / `متاجر المشاهير`, Subtitle `Shop the picks of creators you follow` / `تسوّق اختيارات صنّاع المحتوى الذين تتابعهم`, Button `View all` / `عرض الكل` → `/marketers`.
- Stores come from the featured marketers list. No images here.

## 15. Classifieds — "Classifieds showcase"

- Section tab: Title `Classifieds` / `الإعلانات المبوبة`, Subtitle `Fresh listings near you` / `إعلانات جديدة بالقرب منك`, Button `View all` / `عرض الكل` → `/classified`.
- Listings come from classified sections set to show on home. No images here.

## 16. More reasons to shop — "Four tiles"

Section tab: Title `More reasons to shop` / `أسباب أكثر للتسوّق`. The caption sits under each image (no text colour needed).

| Tile | Image | Title EN / AR | Subtitle EN / AR | Link |
|---|---|---|---|---|
| 1 | `16-more-reasons/quad-1.webp` | Free delivery / توصيل مجاني | On orders over AED 100 / للطلبات فوق 100 د.إ | — |
| 2 | `quad-2.webp` | Cash on delivery / الدفع عند الاستلام | Pay when it arrives / ادفع عند وصول طلبك | — |
| 3 | `quad-3.webp` | Easy returns / إرجاع سهل | 15 days, no questions / خلال 15 يوماً بلا أسئلة | — |
| 4 | `quad-4.webp` | Global store / المتجر العالمي | Shop the world, delivered / تسوّق من العالم ويصلك | `/category?scope=global` |

## 17. Trending now — "Product grid"

- Section tab: Title `Trending now` / `الرائج الآن`, Subtitle `What shoppers are adding to cart this week` / `ما يضيفه المتسوقون إلى السلة هذا الأسبوع`, Button `View all` / `عرض الكل` → `/category`.
- Block "Products": Source `Trending`, Max products `12`.

## 18. Value props — "Value props"

| # | Icon | Title EN / AR | Text EN / AR |
|---|---|---|---|
| 1 | truck | Fast delivery / توصيل سريع | Same and next day in major cities / في نفس اليوم أو اليوم التالي بالمدن الرئيسية |
| 2 | shield-check | Secure payment / دفع آمن | Cards, wallets and cash on delivery / بطاقات ومحافظ ودفع عند الاستلام |
| 3 | arrow-path | Easy returns / إرجاع سهل | 15-day hassle-free returns / إرجاع خلال 15 يوماً بلا تعقيد |
| 4 | check-badge | Genuine products / منتجات أصلية | 100% authentic from verified sellers / أصلية 100% من بائعين موثّقين |

## 19. App download — "App download"

| Field | Value |
|---|---|
| Badge | NAWY APP / تطبيق ناوي |
| Title | Shop faster on the app / تسوّق أسرع عبر التطبيق |
| Subtitle | App-only deals, live order tracking and one-tap reorder. / عروض حصرية للتطبيق وتتبّع مباشر للطلبات وإعادة الطلب بضغطة. |
| Background colour | `#11535F` |
| Phone image | `19-app/app-phone.webp` |
| App Store URL / Google Play URL | Your real store links. Set them here, or once for all pages in Admin → Settings (`app_store_url`, `play_store_url`). Store badges show only when a link exists. |

## 20. Newsletter — "Newsletter"

| Field | EN | AR |
|---|---|---|
| Title | Get the best deals first | كن أول من يعرف أفضل العروض |
| Subtitle | Join 250,000 shoppers. One email a week, no spam. | انضم إلى 250,000 متسوق. رسالة واحدة أسبوعياً بلا إزعاج. |

---

## Image list

| Folder | Files | Size (px) | Used in |
|---|---|---|---|
| `01-hero` | `hero-1..3-desktop-{en,ar}` | 1920×640 | Section 1 slides, desktop |
| `01-hero` | `hero-1..3-mobile-{en,ar}` | 1080×1080 | Section 1 slides, mobile |
| `01-hero` | `side-banner-{en,ar}` | 800×640 | Section 1 side banner |
| `04-deals` | `cluster-1..6` | 600×600 | Section 4 tiles |
| `06-featured-offers` | `trio-1..3-{en,ar}` | 960×540 | Section 6 |
| `08-category-cards` | `cat-{electronics,fashion,home,beauty}-1..4` | 600×600 | Section 8 |
| `09-new-arrivals` | `spotlight-{en,ar}` | 720×1080 | Section 9 banner |
| `11-featured-collections` | `mosaic-1-{en,ar}` | 1280×960 | Section 11 large tile |
| `11-featured-collections` | `mosaic-2..3-{en,ar}` | 960×480 | Section 11 small tiles |
| `16-more-reasons` | `quad-1..4` | 800×800 | Section 16 |
| `19-app` | `app-phone` | 900×1100 | Section 19 |
| `extra-image-carousel` | `carousel-1..8` | 480×480 | Spare tiles for an "Image carousel" section |

The `-ar` files are mirrored so the empty text area is on the right for Arabic. When you replace an image with your own artwork, keep the same size and leave the text side empty: the title is added by the page, not baked into the image.

## Sections that fill themselves

Flash sale (5), product rails (7, 9, 12, 17), category circles (3), brands (13), celebrity stores (14), classifieds (15) and the placement banner (10) read live store data. If one looks empty, the data is missing for that country: no live flash sale, too few products, no featured categories, no featured marketers, no booked banner.

## Other templates in the library

Hero slider · Hero + two stacked tiles · Hero with overlapping cards · Full-width banner · Split banners 60/40 · Two banners · Image carousel · Mega deals · Deal of the day · Search trends · Countdown banner · Video spotlight · Rich text · Divider.
