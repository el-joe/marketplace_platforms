# 06 — Visual Assets ("Nawy soft 3D")

All 33 final illustrations were made on the **local ComfyUI only** (Z-Image Turbo, 127.0.0.1:8188, RTX 5060 8 GB, `--lowvram`). No external image service was used. They are original renders and contain no text, logos, UI screenshots, charts or human faces.

Contact sheet: `docs/design-refactor/assets/contact-sheet.png`

## 1. Art direction

| Aspect | Rule |
|---|---|
| Material | Soft matte clay, like toys. Rounded and friendly, with no hard edges. |
| Light | Gentle studio light from the top left, a soft contact shadow, no harsh speculars. |
| Palette | Teal `#06807F` / deep teal `#11535F` as the main colours. Warm yellow `#F8B200` accents, a little coral `#F36302`. Neutrals are white and `#F3F4F8`. The celebrity hero only may use purple `#460173`. |
| Background | Plain, very light `#F7F8FA`. After render, every final has its background colour-matched to `#F7F8FA`: a per-channel gain is taken from the border median and clamped to 0.9–1.15. A soft vignette stays, so the extreme corners can sit about 4 levels darker. |
| Composition | One object (empty states). Vertical stack (sign-in). Heroes keep the **left third empty** for copy, with an RTL mirror. Mobile heroes keep the **top half empty**. |
| Exclusions | No text, letters, numbers, currency symbols, logos, screens with data, people's faces. Characters are allowed only as abstract tokens, and objects may have cute closed-eye faces. Content is culturally neutral for the Gulf and Egypt. |

## 2. Prompt recipe

`<subject>, <STYLE>, <BACKGROUND>, <COMPOSITION>`

- **STYLE**: `soft matte clay 3D illustration, rounded friendly toy-like shapes, gentle soft studio lighting, subtle soft contact shadow, limited color palette of teal (#06807F) and deep teal (#11535F) with warm yellow (#F8B200) accents and small coral orange (#F36302) details, white and pale grey neutrals, high quality 3D render, minimalist, clean, no text, no letters`
- **BACKGROUND**: `plain solid very light grey background (#F7F8FA)`
- **COMPOSITION** (pick one):
  - empty state: `centered single object scene, generous empty margin around the subject`
  - sign-in: `tall portrait composition, objects stacked vertically in the center, generous empty margin`
  - hero: `wide banner composition, all objects grouped in the right two thirds of the image, the left third is completely empty plain background`
  - mobile hero: `square composition, all objects in the bottom half of the image, the top half is completely empty plain background`
- **Negative** (default in `comfy_gen_v2.py`): `text, letters, words, numbers, typography, watermark, logo, signature, ui screenshot, chart, blurry, low quality, distorted, photo realistic human face`. The redo pass also adds `alphabet, Z letter, zzz, currency symbol, dollar sign, bitcoin symbol, engraving`.
- Sampler settings: 9 steps, cfg 1.0, euler / simple, AuraFlow shift 3.0. At cfg 1.0 the negative prompt has only a weak effect, so remove unwanted things by rewording the positive prompt.

Exact prompts are in `tools/visual-assets/make_jobs.py` (it generates `jobs-v1.json`) and in `tools/visual-assets/jobs-v1-redo.json`.

## 3. Tooling and workflow

| File | Purpose |
|---|---|
| `tools/comfy_gen_v2.py` | A copy of `comfy_gen.py`. Adds a configurable `negative` (per job or per file), `seeds: [...]` batches written as `<name>__s<seed>.png`, an optional global `style` suffix, automatic subfolder creation, and skipping of files that already exist (so runs can resume). |
| `tools/workflows/z-image-turbo-illustration.api.json` | The ComfyUI API graph with the placeholders `%PROMPT%`, `%WIDTH%`, `%HEIGHT%`, `%SEED%`. Replace them (numbers as ints) and POST `{"prompt": <graph>}` to `/prompt`, or load it in ComfyUI. |
| `tools/visual-assets/make_jobs.py` | Builds `jobs-v1.json`: 33 assets × 3 seeds (101, 202, 303). |
| `tools/visual-assets/jobs-v1-redo.json` | Rerun of three empty states with seeds 11, 22, 33. |
| `tools/visual-assets/seed_grid.py` | Thumbnail grid used to compare seeds (`TH=500 COLS=3 python3 seed_grid.py 'gen/x/*.png' out.png`). |
| `tools/visual-assets/picks-v1.json` | The chosen seed for each final. |
| `tools/visual-assets/export_assets.py` | Matches backgrounds, then writes the source PNG, AVIF (ImageMagick `convert -quality 55`, libheif) and WebP (Pillow q80, method 6), at the resize and mirror sizes below. |

### Regenerate

```bash
cd docs/design-refactor/tools
python3 visual-assets/make_jobs.py            # writes jobs_all.json in the cwd; edit prompts there
python3 -I comfy_gen_v2.py jobs_all.json /path/to/gen            # ~8–14 s per image
python3 visual-assets/seed_grid.py 'gen/empty-states/*.png' grid.png  # inspect and pick
# edit picks-v1.json (paths relative to the gen dir's parent), then from that dir:
python3 /var/www/marketplace/docs/design-refactor/tools/visual-assets/export_assets.py picks-v1.json
```

The seed and prompt for each final are recorded in `picks-v1.json` (the filename carries the seed) and in the jobs files. Z-Image Turbo is deterministic for a given seed, prompt and size on the same build.

Tools available on this machine: ImageMagick 6.9 with AVIF and WebP, and Pillow 10.2 (WebP only, no AVIF). `avifenc` and `cwebp` are absent, and **`rembg` is not installed**, so no transparent versions were made. All exports keep the `#F7F8FA` background, which is designed to match the UI surface.

## 4. Output sizes and locations

| Group | Source (PNG) | Exports | Location |
|---|---|---|---|
| empty-states (13) | 1024² | 480×480 `.avif` + `.webp` | `backend/public/images/redesign/empty-states/` **and** `frontend/public/images/redesign/empty-states/` |
| signin (8) | 768×1024 | 600×800 | `backend/public/images/redesign/signin/` |
| templates desktop (5) | 1536×512 | `<name>-ltr` (left third empty) and `<name>-rtl` (mirrored, right third empty), each at 1536×512 plus a `-768` variant (768×256) | `frontend/public/images/redesign/templates/` |
| templates mobile (5) | 1024² | `<name>-mobile` 768×768 (top half empty; not mirrored because the copy is centred above) | same |
| storefront (2) | 1536×512 | as for desktop templates (`-ltr`, `-rtl`, `-768`) | `frontend/public/images/redesign/storefront/` |

Source PNGs: `docs/design-refactor/assets/source/<group>/<name>.png` (~20 MB in total). Rejected seeds were kept as 512 px WebP previews in `assets/source/_rejects/<group>/` to keep the repo small.

**Total optimised payload: 134 files, ≈ 837 KB** (backend 204 KB, frontend 633 KB; the empty states are duplicated in both apps). AVIF is roughly half the size of WebP.

## 5. Asset catalogue

Sizes are AVIF / WebP.

### Empty states (480², used in panel and storefront empty or feedback states)
| Name | Subject | Use | AVIF / WebP |
|---|---|---|---|
| no-orders | Empty open parcel box | Orders lists (admin, vendor, customer) | 2K / 4K |
| no-products | Empty shelf with a blank tag | Product lists, vendor catalogue | 2K / 5K |
| no-results | Magnifier over an empty tray | Search and filter with no results | 2K / 4K |
| no-notifications | Sleeping bell, crescent moon, stars | Notification centre | 2K / 4K |
| finance-empty | Open empty wallet, blank gold coin | Wallet, payouts, ledger | 2K / 4K |
| no-deliveries | Parked scooter with a box | Delivery and agent assignments | 4K / 6K |
| no-bookings | Suitcase with a blank ticket card | Travel and bookable units | 2K / 4K |
| no-campaigns | Megaphone with sparkles | Ad, marketer and flash-sale campaigns | 2K / 3K |
| no-customers | Two faceless pawn tokens | Customers and affiliates | 1K / 3K |
| error-generic | Plug pulled from a socket | 500 / network error pages | 2K / 3K |
| no-access | Padlock on a shield | 403 / permission denied | 2K / 4K |
| upload | Cloud with an up arrow | Dropzones and import screens | 1K / 3K |
| success | Check badge with confetti | Success and completion screens | 2K / 5K |

### Sign-in art (600×800, panel login side panel)
| Name | Subject | Panel | AVIF / WebP |
|---|---|---|---|
| admin | Abstract control tower of stacked blocks and dials | Admin | 4K / 8K |
| vendor | Market stall with striped awning and parcels | Vendor | 4K / 8K |
| marketer | Megaphone, heart, sparkles | Marketer | 3K / 7K |
| delivery | Scooter on a winding route with map pins | Delivery agent | 6K / 10K |
| carrier | Three small vans and a checklist clipboard | Carrier / supervisor | 5K / 10K |
| travel | Suitcase, plane, palm tree, clouds | Travel agency | 5K / 9K |
| pos | Card terminal (blank screen) and shopping bag | POS | 3K / 7K |
| portal | Storefront awning with a rising arrow | Portal / seller signup | 3K / 7K |

### Page-builder template heroes (`frontend/.../templates/`)
| Name | Subject | Desktop 1536 / 768 (AVIF / WebP) | Mobile 768² |
|---|---|---|---|
| campaign-sale | Gift boxes with blank hanging tags | 9K/16K · 4K/7K | 6K / 12K |
| new-arrivals | Product boxes with leaves and sprouts | 6K/13K · 3K/5K | 4K / 8K |
| ramadan-eid | Crescent, lanterns, bowl of dates | 7K/14K · 3K/5K | 6K / 11K |
| back-to-school | Backpack, pencil cup, notebooks | 8K/15K · 4K/6K | 6K / 13K |
| category-landing | Abstract pedestals with geometric products | 6K/11K · 3K/5K | 3K / 6K |

### Storefront heroes (`frontend/.../storefront/`)
| Name | Subject | 1536 / 768 (AVIF / WebP) |
|---|---|---|
| celebrity-stores | Spotlit stage with shopping bags, purple and gold accents | 7K/14K · 3K/5K |
| classifieds | House model, small car, keys, map pins | 7K/14K · 4K/6K |

Usage hint: `<picture><source srcset="….avif" type="image/avif"><source srcset="….webp" type="image/webp"><img …></picture>`. For RTL locales use the `-rtl` file so the empty third sits on the side where the text starts.

## 6. Rejected outputs and limitations

- **First no-notifications pass** showed a sleeping bell with "Z" letters (counts as text). The redo replaced them with a crescent moon and stars, which also suits the region better.
- **First finance-empty pass** put `$` and `₿` on the coins. The redo uses a plain blank coin.
- **First error-generic pass** made abstract "blob" sockets that read poorly. The redo has a clear plug and wall socket (a European-style outlet, which is neutral enough).
- The model ignored "no clock" in back-to-school: small analog clocks appear (tick marks only, no numerals). Accepted.
- The Ramadan heroes lean teal more than "warm gold". The lantern glow and dates give the warmth. If a more golden version is needed, regenerate with `golden` emphasised in the subject.
- The sign-in art objects are fairly small within the 3:4 frame (the carrier vans especially), so there is plenty of room to crop or scale with `object-fit: contain`.
- Some objects have cute closed-eye or headlight "faces" (bell, scooter, vans). These are not human faces and fit the friendly tone.
- Mobile Ramadan: the crescent tip rises slightly above the half-way line (to about 40 %).
- No transparent PNG or WebP: `rembg` is not installed, and per the brief nothing was installed globally.
- The background is close to `#F7F8FA` but carries a soft studio vignette. On pure white surfaces the edge of the image may be faintly visible; place the art on `#F7F8FA` or `bg-gray-50`-like surfaces.
