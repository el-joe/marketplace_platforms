# M1-09 — Search by Image → Similar Products

Status: **Plan** · Depends on: [AI-00](AI-00-platform.md) · Date: 2026-12-01

## 1. Goal & client wording

A customer takes or uploads a photo, and the storefront shows similar products available in their country.

> «اضافة البحث عن المنتج عن طريق الصورة وتظهر المنتجات الشبيهة»

## 2. Current state (verified)

- **No embedding columns, tables, jobs or vector code exist** in `backend/` or `frontend/`. `grep -ri embedding` finds only an unrelated comment in `CodeBarcodeService`. The "image-search embeddings" tooling seen in the marketing MCP belongs to a different store's tooling, not this codebase. Nothing here can be reused.
- Text search: `GET /api/v1/search` (`Customer\SearchController`) uses a MySQL `FULLTEXT ... WITH PARSER ngram` on `products(name_en,name_ar,short_desc_en,short_desc_ar)`.
- Images: `product_images (product_id | product_variant_id, path, disk, is_primary, position, alt_text_ar/en)`. Sellable entities are `vendor_listings` / `admin_listings`, scoped by country.
- DB: **MySQL 8.0.46**, which has no native `VECTOR` type or vector index. Redis is available. Meilisearch is configured in `.env` but **not installed/running**, and `laravel/scout` isn't in composer.

## 3. Key technical fact: OpenAI has no image-embedding model

The OpenAI embeddings guide lists only text models (`text-embedding-3-small` 1536-d, `text-embedding-3-large` 3072-d, both supporting a `dimensions` parameter). None accepts images. So with OpenAI as the provider, image search runs as **"vision → text → embedding"**:

```
photo ──► vision model (gpt-6.1-terra) ──► structured description
          {category_guess, product_type, colours[], material, pattern, style, gender, brand_text_visible?, keywords_ar[], keywords_en[]}
      ──► text-embedding-3-small (dimensions=512) ──► query vector
      ──► nearest neighbours among product vectors (built the same way from product images + catalog text)
      ──► re-rank with filters (country availability, in stock, category guess boost) ──► results
```

This works well for "find me this kind of item" (a black abaya with gold embroidery, a white sneaker, a round gold watch). It's weaker than true visual embeddings for fine-grained "same exact item" matching.

Alternative (outside the OpenAI decision, listed for completeness): a multimodal image embedding. One option is self-hosted CLIP/SigLIP in a small Python service; another is Gemini/Voyage multimodal embeddings, which the Laravel AI SDK supports. That would add visual similarity. Recommendation: start with the OpenAI pipeline and measure relevance. If "exact look-alike" recall falls short of target, add a CLIP sidecar as phase 2 behind the same `VectorIndex` interface.

## 4. User stories

1. As a **customer** on mobile web, I tap the camera icon in the search bar, take or choose a photo, and see similar products in ≤ 5s.
2. I can crop or select the object if the photo has several items (phase 1.5: the client crops; the vision model is told "focus on the main product").
3. Results show "Similar to your photo" with filters (category, price, brand) and a "Search by text: *black abaya embroidered*" chip generated from the description, so I can refine.
4. As an **admin**, I see the embedding coverage (% of active products indexed), can trigger a backfill, and see the top image-search queries with zero results.
5. As a **vendor**, nothing changes. My products get indexed automatically when images or text change.

## 5. Architecture

### 5.1 Indexing (products)

- `ProductEmbeddingObserver` on `Product` (name/desc/category changes) and `ProductImage` (created/updated/deleted, primary changed) dispatches `IndexProductEmbeddingJob` (queue `ai`, debounced 10 min per product via a unique job).
- The job:
  1. Takes the primary image (plus up to 2 more) and calls the vision model with the same schema used for queries. The `image_caption` is cached by image hash.
  2. Builds the document text: `caption + name_en + name_ar + category path + brand + key attributes`.
  3. Embeds with `text-embedding-3-small`, `dimensions=512`, and stores the vector.
- **Backfill**: `php artisan ai:embeddings:backfill --country= --chunk=500` uses the **Batch API** (50% cheaper) for captions + embeddings, and is resumable.

### 5.2 Vector storage: options compared

| Option | How | Pros | Cons | Fit |
|---|---|---|---|---|
| **A. MySQL + precomputed vectors + app-side cosine** | `product_embeddings.vector` as packed float32 `BLOB` (512×4 B = 2 KB). Candidate set is pre-filtered by country + in-stock (+ category guess) in SQL. Cosine runs in PHP over ≤ 20k candidates, with the result set cached in Redis per (country, category) shard. | No new infra. Transactional with the catalog. Simple. | O(n) scan. Practical to ~50k vectors per country shard (~100 MB raw; needs chunked streaming, not one array). | **Phase 1 (recommended now)**. The catalog is small (dev DB: 20 products; production size unknown). |
| B. Meilisearch (already in `.env`) | Self-hosted. Supports user-provided embeddings + hybrid keyword/vector search with filters. | Also upgrades text search (typos, AR). Filters by country/stock. | New service to run and back up. Scout needs installing. Version capabilities need confirming at install time. | **Phase 2**, if text search is upgraded too |
| C. Qdrant (Docker) | Dedicated vector DB, HNSW, payload filters. | Fast to millions. Good filtering. | New infra for one feature. PHP client is community-maintained. | If the catalog exceeds ~200k listings |
| D. Upgrade to MySQL 9.x VECTOR | Native `VECTOR` type. | Same DB. | Community MySQL 9 has the type but, as far as I know, no ANN index (HeatWave-only). Major DB upgrade on a live system. | Not recommended now |
| E. OpenAI Vector Stores (file_search) | Hosted retrieval over files. | No infra. | Built for document RAG, not filtered product similarity. Can't filter by country/stock well. Data duplication. | Not suitable |

Decision: implement `App\Services\Ai\Vector\VectorIndex` (interface: `upsert`, `delete`, `search(vector, filters, k)`) with `MysqlBruteForceIndex` now. Switching to Meilisearch/Qdrant later means swapping the class, not rewriting the feature.

### 5.3 Query flow

`POST /api/v1/search/image` (multipart, ≤ 8 MB, jpg/png/webp/heic) does the following:

1. Strips EXIF (GPS) and resizes to max 1024px on the server.
2. Runs moderation on the image (free) and rejects unsafe images.
3. Gets the vision description, embeds it, and runs `VectorIndex::search(k=60, filters: country, active, in stock)`.
4. Re-ranks: `0.75·cosine + 0.15·category-match + 0.10·popularity`. Groups by product, showing the best listing per country (existing listing resolution rules).
5. Returns listings in the same shape as `/api/v1/search` so the Next.js result grid is reused, plus `{query_text_ar, query_text_en, detected_category}`.
6. Deletes the uploaded photo immediately after processing (never stored beyond the request, unless the user opts in to "save search", which isn't in scope).

## 6. Data model (additive migrations)

```
product_embeddings
  id uuid, product_id char(36) FK products cascade, product_image_id char(36) null FK cascade,
  kind enum(image_caption, text) default image_caption,
  model varchar(60), dimensions smallint, vector blob,          -- float32 LE packed
  caption_json json, source_hash char(64),                       -- image+text hash; skip if unchanged
  indexed_at timestamp, created_at, updated_at
  unique(product_id, product_image_id, kind, model); idx(product_id)

image_search_queries        -- analytics, no image stored
  id, customer_id null, country_id, session_hash char(64), detected_category_id null,
  query_text_en varchar(500), result_count smallint, clicked_listing_id null,
  latency_ms, ai_usage_event_id, created_at
```

## 7. APIs

| Method | Path | Auth | Notes |
|---|---|---|---|
| POST | `/api/v1/search/image` | public (guest), throttle 10/min & 30/day per IP+device, 100/day per customer | multipart `image`, `country`, `locale` |
| POST | `/api/v1/search/image/{queryId}/click` | public | CTR analytics |
| GET | admin `/ai/image-search` | `ai.view` | coverage %, backfill button, zero-result queries |
| POST | admin `/ai/image-search/backfill` | `ai.manage` | dispatch batch |

## 8. UI

- **Storefront (Next.js, `frontend/src/features/noon/shop`, search header)**: a camera icon in the search input (mobile + desktop). It opens a bottom sheet with "Take photo / Choose from gallery" (`<input type="file" accept="image/*" capture="environment">`), a privacy line ("Your photo is used only for this search and deleted immediately"), a loading skeleton, then the results grid with "Similar to your photo" and refine chips. Hidden when the `image_search` flag is off for the country (`GET /api/v1/ai/features`).
- **Admin**: an "Image search" tab in the AI control centre.
- Figma: **"Nawy — Client Notes Dec 2026"**. New frames: "Search bar with camera", "Image search sheet", "Image results header". Follow the noon-style UX reference already used for the customer app.

## 9. Safety & privacy

- Image moderation before processing. No faces needed. If a person is in the photo, the vision prompt describes only the clothing/product and never the person (no age/ethnicity/identity).
- EXIF stripped, the photo isn't persisted, and the logs hold no image.
- Results come only from active, country-available listings (existing scopes). Age-restricted products follow the existing rules.

## 10. Cost estimate

| Item | Calc | $ |
|---|---|---|
| Query: vision (gpt-6.1-terra ~1,300 in / ~200 out) + embedding (~150 tokens) | 0.0013 + 0.001 + ~0 | **≈ $0.0023 / search → ≈ $2.3 per 1,000** |
| Cheaper variant: vision on gpt-6-luna | ~0.00023 | ≈ $0.25 per 1,000 (quality to be A/B tested) |
| Product indexing, primary image (Batch, −50%; ~1,500 in / ~300 out) | ~$0.0015 per product | **≈ $1.5 per 1,000 products**; 100k products ≈ $150 one-off |
| Re-index on change | ~5% of catalog/month | small |

The vision image-token count for terra is assumed at ~1,000 tokens per 1024px image. **Unconfirmed**: verify in the vision guide/cost calculator during the spike.

| Monthly scenario | Searches | ≈ $/month |
|---|---|---|
| Pilot (UAE) | 5,000 | ~$12 |
| Growth (3 countries) | 50,000 | ~$115 |
| Scale | 300,000 | ~$700 (≈ $75 with luna, if quality OK) |

## 11. Acceptance criteria

1. On mobile and desktop storefront, a customer can search by camera/gallery photo and gets results in ≤ 5s p95 (excluding upload).
2. On a curated test set of 50 photos (abayas, shoes, watches, glasses, electronics, home), **≥ 70%** have at least one relevant product in the top 8 (precision@8 judged by QA). Target ≥ 80% after prompt tuning.
3. Only products available in the customer's country and in stock appear.
4. Uploaded photos aren't stored after the request completes (verified on disk + logs).
5. New/edited products are indexed within 15 minutes. Admin coverage shows ≥ 98% of active products indexed after backfill.
6. Unsafe images are rejected with a localized message. Rate limits return 429 with a friendly AR/EN message.
7. Feature flag off for a country → no camera icon, and the API returns 403.

## 12. QA cases

- Photo of a product that exists in the catalog → it appears in the top 3.
- Photo of a category we don't sell (e.g. a car) → a "no similar products" state with a text-search fallback.
- Photo with a person wearing an abaya → abayas returned; the response contains no person attributes.
- HEIC from iPhone, 8 MB PNG, a 50×50 image, a corrupted file.
- Arabic and English locales → refine chip text in the right language.
- Product deactivated → removed from results within 15 min. Image replaced → re-indexed.
- Throttle: 11th request in a minute → 429.
- Backfill interrupted and resumed → no duplicates (unique key).

## 13. Risks

| Risk | Mitigation |
|---|---|
| Caption-based similarity misses visual nuance | Measure on the test set. Phase 2 CLIP sidecar behind `VectorIndex`. |
| Brute-force scan grows slow | Country/category sharding + Redis. Switch to Meilisearch/Qdrant above ~50k vectors per shard. |
| Few product images or poor quality | Combine text + caption. The M2-09 image review raises image quality. |
| Cost spike from bots | Throttles, budget caps (AI-00), optional login after N searches. |

## 14. Estimate

| BE | FE (Next.js + admin tab) | QA | Design | Total |
|---|---|---|---|---|
| 7 d | 4 d | 3 d | 1.5 d | **15.5 dev-days** (+2 d optional CLIP spike) |

## 15. Open questions

1. Production catalog size per country (it drives the vector storage choice; the dev DB isn't representative).
2. Should guests be able to search by image, or only logged-in customers (cost vs conversion)?

## Sources

- Embeddings (text-only models, `dimensions` param): https://developers.openai.com/api/docs/guides/embeddings
- Pricing (`text-embedding-3-small` $0.02/M; gpt-6.1-terra; Batch rates): https://developers.openai.com/api/docs/pricing
- Moderation (image input): https://developers.openai.com/api/docs/guides/moderation
- Laravel AI SDK embeddings (`Embeddings::for()->dimensions()`; multimodal embeddings only via Gemini/VoyageAI): https://laravel.com/docs/13.x/ai-sdk

**Not confirmed:** image-token count for vision on gpt-6.x models; current Meilisearch vector-search feature status; MySQL 9 community ANN support (stated from prior knowledge).
