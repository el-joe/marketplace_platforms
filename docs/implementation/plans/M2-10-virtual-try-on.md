# M2-10 — Virtual Try-On (clothes, abayas, shoes, watches, glasses)

Status: **Plan** · Depends on: [AI-00](AI-00-platform.md) · Date: 2026-12-01

## 1. Goal & client wording

A customer uploads a photo of themselves and sees the product (abaya, clothes, shoes, watch, glasses) on their own body before buying.

> «العميل يشوف المنتج المعروض على جسمه قبل لا يشتري الملابس او العباية»

## 2. Current state (verified in code)

| Piece | Where | Finding |
|---|---|---|
| Category flag | `categories.supports_virtual_tryon` (migration `2026_06_18_000009`) | Exists. Admin can enable it per category. |
| Session table | `virtual_tryon_sessions` (customer, vendor/admin listing XOR, photo path, result path, status, provider, error) | Exists. No retention/expiry, consent or cost columns. |
| Storefront flow | `routes/web.php:187` → `Storefront\TryOnController` + `resources/views/storefront/tryon/create.blade.php` | It's a **Blade page on the backend**, **not in the Next.js storefront** (`frontend/` has no try-on code), so customers can't reach it from nawyweb.com. |
| Job | `ProcessVirtualTryOnJob` → `AiProviderFactory` → Mock (placeholder image) | Dispatched to queue `ai`, which **no worker listens to** (see AI-00). |
| Security gaps | `TryOnController::status` | **Unauthenticated, lookup by session UUID only**, and returns `asset('storage/'.result_image_path)`, i.e. a public URL, while uploads go to the `private` disk. A real result would either 404 or have to be made public. Credits aren't checked for customers. Upload limit is 10 MB with no moderation. No purge of photos. |
| Admin | `admin/ai` shows try-on counts + credit pool (`virtual_tryon` feature) | "Credits 0" as the tester noted. Credits are vendor-owned only. |

These gaps are fixed as part of this plan, with additive migrations only.

## 3. Feasibility: honest assessment

### 3.1 With OpenAI image editing

The OpenAI Image API **edits** endpoint (and the Responses `image_generation` tool) accepts **multiple input images** (person photo + product image) plus a prompt ("dress the person in image 1 with the garment in image 2, keep face, pose, body and background unchanged"). Current models are `gpt-image-2.6-flare` (fast) and `gpt-image-2.6-sunburst` (detailed). The docs state edits process reference images at high fidelity.

| Product type | Expected realism with general image editing | Notes |
|---|---|---|
| Glasses | **Good** | Small region, face-centric. Risk: altering facial features. |
| Watches | **Good–fair** | Needs a visible wrist. Dial details/logos may be re-drawn inaccurately. |
| Shoes | **Fair** | Needs visible feet. Sole/shape details drift. |
| Tops / dresses / clothes | **Fair** | Colour and silhouette OK. Prints, embroidery and logos often re-imagined. Fit isn't real (no size awareness). |
| **Abayas** (long, flowing, embroidery) | **Fair–weak** | Length and drape plausible. Fine embroidery/trims (the selling point) not reliably preserved. |

General limits from the OpenAI docs: latency "up to 2 minutes" for complex prompts, imprecise masking, and consistency of details not guaranteed. The model **re-generates** the garment rather than warping the actual product pixels, so it can show a product that differs from what's sold. That's a misrepresentation and returns risk for a marketplace.

### 3.2 Specialised try-on providers

Dedicated virtual-try-on models (e.g. FASHN, Google Vertex AI "Virtual Try-On", Perfect Corp, Photoroom) are trained to transfer the *actual garment image* onto the person while preserving identity. Third-party pricing sources put them around **$0.02–0.10 per image** (e.g. FASHN v1.6 on fal ≈ $0.075). These figures come from vendor and aggregator pages and are **not verified** against official price lists.

### 3.3 Recommendation

1. **Build provider-agnostic** (`TryOnProvider` interface: `submit(person, garment, category_type) → job`, `poll`). Ship **OpenAI (`gpt-image-2.6-flare`, medium) as the first adapter**, in line with the owner's decision, for **glasses and watches** (where it does well) behind a beta label.
2. Run a **3-day bake-off before enabling apparel/abayas/shoes**: 30 real Nawy products × 10 consenting test people (diverse body types, hijab/non-hijab), OpenAI vs one specialised provider. Blind-rate garment fidelity, identity preservation and realism.
3. If the specialist wins on garment fidelity (likely, based on its training objective), use it **for apparel/abaya/shoes only**, keeping OpenAI for the rest. That's a deviation from "OpenAI only" and **needs owner approval** (see Open questions). If the owner insists on OpenAI only, launch apparel with a prominent "AI illustration, the actual product may differ" disclaimer and a "View real product photos" link.

## 4. User stories

1. As a **customer** on a product page in a try-on-enabled category, I tap "Try it on 👗", read a short consent note, upload or take a full-body (or face/wrist/feet) photo, and within ~30–60s see myself wearing the product. I can then save, share or add to cart.
2. I can **reuse my last photo** for 24h across products without re-uploading (opt-in), and delete it at any time.
3. I see how many free try-ons I have left today (e.g. 3/day for logged-in users).
4. As an **admin**, I enable try-on per category and country, set daily limits, see cost and conversion (try-on → add-to-cart), and review flagged results.
5. As a **vendor**, I can mark specific listings "not suitable for try-on" (e.g. bad product photo) and upload a clean flat-lay/ghost-mannequin image used as the garment input.

## 5. Architecture

```
Next.js PDP ─► POST /api/v1/try-on (JWT optional)
   1. flag(country, category) + daily limit + budget (AI-00)
   2. moderation(image) → reject nudity/minors; face-detect: exactly one person
   3. store photo: private disk, encrypted path, expires_at = now+24h
   4. pick garment image: listing.tryon_image ?? primary image (background removed if needed)
   5. dispatch ProcessVirtualTryOnJob (queue ai, timeout 180s)
        → TryOnProviderFactory(category.tryon_type) → OpenAiTryOn | SpecialistTryOn
        → moderation(result) → store result (private) → status=completed
   6. client polls GET /api/v1/try-on/{id} (owner-scoped) or Reverb private channel
   7. result served via signed temporary URL (5 min), never public storage
Scheduled ai:purge-media (hourly): delete photos/results past expires_at; null paths; keep metadata
```

OpenAI call (adapter): Image API edits with `model=gpt-image-2.6-flare`, `quality=medium`, `size=1024x1536`, `output_format=webp`, inputs `[person, garment]`, a category-specific prompt template (AR/EN irrelevant: it's an internal English prompt), and `safety_identifier`. Moderation stays `auto` (never `low`).

## 6. Data model (additive migrations)

```
ALTER virtual_tryon_sessions ADD
  tryon_type enum(apparel,abaya,shoes,watch,glasses) null,
  provider_model varchar(60) null,
  consent_at timestamp null, consent_version varchar(20) null,
  expires_at timestamp null, purged_at timestamp null,
  guest_token_hash char(64) null,           -- owner check for guests
  country_id char(36) null, ai_usage_event_id char(36) null,
  rating tinyint null,                      -- 👍/👎 feedback
  added_to_cart_at timestamp null,
  idx(expires_at), idx(customer_id, created_at)

ALTER categories ADD tryon_type enum(apparel,abaya,shoes,watch,glasses) null   -- complements supports_virtual_tryon
ALTER vendor_listings / admin_listings ADD tryon_disabled bool default 0, tryon_image_path varchar(255) null
ALTER ai_feature_credits owner_type += 'customer'  (see AI-00) — daily free quota implemented as ai_budgets(scope=owner, period=day)
```

## 7. APIs

| Method | Path | Auth | Notes |
|---|---|---|---|
| POST | `/api/v1/try-on` | customer JWT (guest allowed only if the flag `tryon_guest` is on, 1/day per device) | multipart `photo`, `listing_type`, `listing_id`, `consent=true`, `reuse_last_photo` |
| GET | `/api/v1/try-on/{id}` | owner only (customer id or guest token) | status + signed result URL |
| DELETE | `/api/v1/try-on/photos` | owner | delete my stored photo(s) now |
| POST | `/api/v1/try-on/{id}/feedback` | owner | rating |
| admin | `/ai/try-on` | `ai.view/manage` | stats, limits, flagged results |

The legacy Blade routes `/{country}/try-on/*` get the same auth and signed-URL fixes, or are retired once the Next.js flow ships. They stay live until then, to avoid breaking anything.

## 8. UI

- **Storefront PDP** (`frontend/src/features/noon/productView`): a "Try it on" button under the gallery (only when the flag + category allow it), then a bottom sheet:
  1. Consent + tips with an illustration ("full body, good light, plain background"; for glasses, a face photo; for watches, a wrist; for shoes, feet).
  2. Upload/camera.
  3. Progress (honest ~30–60s, with "we'll notify you").
  4. Result with a before/after slider, "AI preview, actual product may differ", Add to cart, Try another size/colour, Delete photo.
- **Profile → "My try-ons"** (last 24h) with delete.
- **Admin**: an AI control centre tab "Try-on". Category form: `tryon_type` select next to the existing `supports_virtual_tryon` toggle.
- **Partner**: on the listing edit form, "Try-on image (flat-lay)" upload + "disable try-on" checkbox.
- Figma **"Nawy — Client Notes Dec 2026"**. New frames: "PDP Try-on button", "Try-on sheet: consent/upload/progress/result", "My try-ons". Modest-fashion-appropriate imagery in examples.

## 9. Safety, privacy & retention

- **Consent** before upload (versioned text, AR/EN, client legal to approve). It states that the photo is sent to an AI processor (OpenAI and/or specialist), kept max 24h, never used for training (OpenAI API default) and deletable at any time.
- Reject photos of minors (moderation `sexual/minors` is text-only per docs, so add an age-guard step through the vision model: "is the person clearly under 18? → reject"). Reject nudity, more than one person, or no person.
- **Retention**: customer photo + result are deleted after **24h** (configurable 1–72h). Metadata stays for analytics. Apply to OpenAI for **ZDR / Modified Abuse Monitoring**. The docs list image generations/edits as ZDR-eligible with approval; otherwise OpenAI keeps abuse logs up to 30 days.
- Results are never public, always behind signed URLs. No result is used in marketing without explicit separate consent.
- Cultural sensitivity: the prompt forbids changing body shape, skin tone, face or hijab. It's applied only to the product region. For abaya try-on on a non-veiled photo, nothing about the person's head covering is altered.
- Abuse: forbid uploading photos of other people (ToS line). Rate-limit, and log `safety_identifier`.

## 10. Cost estimate

| Path | Per try-on | **Per 1,000** | Basis |
|---|---|---|---|
| OpenAI `gpt-image-2.6-flare`, medium, 1024×1536 | ≈ $0.07–0.11 | **≈ $70–110** | Output ≈ $0.04–0.06 (extrapolated from the docs' gpt-image-2 medium $0.041 + 2.6 output $30/M tokens) + 2 high-fidelity input images at $8/M image-input tokens (≈ $0.02–0.05). **Unconfirmed**: use the OpenAI cost calculator in the spike. |
| OpenAI, high quality | ≈ $0.20–0.30 | ≈ $200–300 | historical high ≈ $0.165 + inputs |
| Specialist (third-party quotes) | ≈ $0.02–0.10 | ≈ $20–100 | unverified vendor pages |
| Regeneration factor | ×1.3 | | users retry |

| Monthly scenario (OpenAI medium, ×1.3) | Try-ons | ≈ $/month |
|---|---|---|
| Pilot (UAE, logged-in, 3/day cap) | 2,000 | ~$180–290 |
| Growth (3 countries) | 15,000 | ~$1,400–2,100 |
| Scale | 60,000 | ~$5,500–8,600 |

Try-on is the **largest single AI cost driver**. Recommendation: free 3/day for logged-in customers, and admin-configurable caps per country.

## 11. Acceptance criteria

1. On a product in a try-on-enabled category and country, a logged-in customer completes a try-on in ≤ 90s p95 and sees the result. Unsupported categories show no button.
2. On the bake-off set, ≥ 80% of results are rated "acceptable or better" for realism and **garment fidelity** (colour, pattern, length) for each enabled type. Types below the bar stay disabled.
3. Customer photos and results are physically deleted ≤ 24h after creation (or immediately via "Delete photo"). Verified on disk, and the DB shows `purged_at`.
4. A result can't be fetched by anyone except its owner (no public URL, signed URL expires in 5 min).
5. Unsafe/minor/multi-person photos are rejected with a clear message, and no credit is consumed.
6. Daily limit is enforced. A failed generation doesn't count.
7. Admin sees try-ons, cost, failure rate and try-on→add-to-cart conversion per category/country.
8. The existing `ai` queue is actually processed in production (AI-00).

## 12. QA cases

- Each type: glasses (face photo), watch (wrist), shoes (feet), dress, abaya on a full-body photo. Check identity preserved and colour preserved.
- Low light, mirror selfie, sitting pose, two people, child photo, nudity, a non-person image.
- Guest vs logged-in, limit 3/day → 4th blocked. Midnight reset by the country timezone.
- Polling another user's session id → 403/404.
- Purge job: create a session, advance time 25h → files gone.
- OpenAI timeout/429 → retries → a final failure message, no credit used.
- RTL sheet, iOS Safari camera, Android Chrome, HEIC input.
- Listing with `tryon_disabled` → no button. Listing with a `tryon_image_path` → that image is used.

## 13. Risks

| Risk | Mitigation |
|---|---|
| Result doesn't match the real product → returns/complaints | Bake-off gate, disclaimer, "view real photos" link, per-type enablement. Track return rate of try-on users. |
| Privacy/regulatory (biometric-like data in KSA/UAE/EG) | 24h retention, consent, ZDR application, client legal review. |
| Cost blow-up | Daily caps, login wall, budgets, medium quality default. |
| Latency (up to 2 min per docs) | Async + notification. Pre-warm by resizing on the client. |
| Specialist vendor lock-in | `TryOnProvider` interface, stored provider per session. |

## 14. Estimate

| BE | FE (Next.js PDP + profile + admin/partner Blade) | QA | Design | Total |
|---|---|---|---|---|
| 6 d | 6 d | 4 d | 2 d | **18 dev-days** (+3 d bake-off, + 2 d per extra provider adapter) |

## 15. Open questions

1. **Is a specialised try-on provider allowed for apparel/abaya/shoes** if it clearly beats OpenAI in the bake-off, or is it OpenAI only?
2. Free try-ons per customer per day, and whether guests can try.
3. Retention period for customer photos (recommended 24h). Does the client's legal counsel require a longer/shorter period or explicit biometric consent wording?

## Sources

- Image generation & editing (multi-image edits, masks, `input_fidelity`, quality levels, latency up to 2 min, historical per-image costs, moderation `auto|low`, `safety_identifier`): https://developers.openai.com/api/docs/guides/image-generation
- Image model IDs: https://developers.openai.com/api/docs/models
- Image token pricing (gpt-image-2.6: image in $8/M, out $30/M): https://developers.openai.com/api/docs/pricing
- Data retention / ZDR eligibility of image endpoints: https://developers.openai.com/api/docs/guides/your-data
- Moderation (image categories; `sexual/minors` text-only): https://developers.openai.com/api/docs/guides/moderation
- Specialist pricing (third-party, unverified): https://fal.ai/models/fal-ai/fashn/tryon/v1.5 , https://help.fashn.ai/plans-and-pricing/api-pricing , https://docs.cloud.google.com/vertex-ai/generative-ai/docs/models/imagen/virtual-try-on-001

**Not confirmed:** exact per-image price for gpt-image-2.6 (no table published); whether OpenAI's usage policies add specific limits on editing images of real people beyond moderation (not reviewed); specialist provider prices.
