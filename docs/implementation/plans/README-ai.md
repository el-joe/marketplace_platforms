# Nawy AI: Plan Index (OpenAI)

Date: 2026-12-01 · Provider decision: **OpenAI** ([CLIENT-DECISIONS-2026-12-01.md](../CLIENT-DECISIONS-2026-12-01.md)) · Client notes: M1-09, M2-09, M2-10, M2-35 in [SOURCE-REQUIREMENTS-ar.txt](../SOURCE-REQUIREMENTS-ar.txt)

## Summary

| Plan | Scope | Main models (Dec 2026) | Est. dev-days (BE/FE/QA/Design) | ≈ $ per 1,000 uses | Monthly (pilot → growth) |
|---|---|---|---|---|---|
| [AI-00](AI-00-platform.md) | OpenAI provider behind `AiProviderInterface`, AiGateway, usage/cost metering, budgets, credits, flags per country, kill switch, prompt templates AR/EN, PII rules, `ai` queue worker | all | 8 / 3 / 3 / 1 = **15** | — (moderation free) | — |
| [M2-09](M2-09-ai-writing-translation.md) | AI writing (names, descriptions, SEO), AR↔EN translate, image review/suggestions, editable, all panels in 3 waves | gpt-6.1-terra, gpt-6-luna, gpt-image-2.6-flare | 5 / 6 / 4 / 1.5 = **16.5** | write ≈ $7 · translate ≈ $0.4 · category image ≈ $40–60 | ~$15 → ~$110 |
| [M1-09](M1-09-search-by-image.md) | Search by photo → similar products (vision → text embedding → MySQL vectors, swappable index) | gpt-6.1-terra + text-embedding-3-small | 7 / 4 / 3 / 1.5 = **15.5** (+2 CLIP spike) | ≈ $2.3 per 1,000 searches; indexing ≈ $1.5 per 1,000 products | ~$12 → ~$115 |
| [M2-10](M2-10-virtual-try-on.md) | Virtual try-on (glasses, watches first; apparel/abaya/shoes after bake-off), privacy, 24h retention, credits | gpt-image-2.6-flare (or specialist) | 6 / 6 / 4 / 2 = **18** (+3 bake-off) | ≈ $70–110 (OpenAI medium) | ~$180–290 → ~$1,400–2,100 |
| [M2-35](M2-35-nawy-ai-assistant-and-insights.md) | Shopping assistant, auto-categorisation, smart pricing, sales insights, ranked extra ideas | gpt-6.2-sol, gpt-6-luna, Batch | 16.5 / 13 / 8 / 4 = **41.5** | assistant ≈ $40–70 per 1,000 sessions · categorise ≈ $0.2–0.5 · insights ≈ $7 per 1,000 reports | ~$125–215 → ~$1,050–1,800 |
| **Total** | | | **≈ 106.5 dev-days** (+5 optional) | | |

### Combined monthly cost scenarios (OpenAI list prices, 2026-12-01; estimates)

| Scenario | Assumptions | ≈ $/month |
|---|---|---|
| **Pilot** (UAE only) | 1.5k writes, 5k translations, 5k image searches, 2k try-ons, 3k assistant sessions, weekly insights for ~200 owners | **≈ $350–550** |
| **Growth** (3 countries) | 10k writes, 30k translations, 50k image searches, 15k try-ons, 25k sessions, 1k owners | **≈ $2,700–4,100** |
| **Scale** | 300k image searches, 60k try-ons, 100k sessions | **≈ $10,500–16,500** |
| Without try-on | Same as Growth minus M2-10 | ≈ $1,300–2,000 |

**Try-on and the assistant make up over 85% of the spend.** Daily caps, login walls and model tiering (sol → terra) are the main cost levers. Hard budget caps in AI-00 stop overspend whatever the traffic.

## Recommended rollout order

1. **AI-00 platform** (incl. fixing two existing bugs: the `ai` queue isn't processed by the PM2 worker, and admin credit allocation to marketers fails validation). Nothing else ships before budgets, flags and the kill switch exist.
2. **M2-09 wave 1**: admin product + category writing/translation. Lowest risk, internal users only, immediate catalog/SEO value, tiny cost. Lets us tune AR prompts.
3. **M1-09 embeddings pipeline + search by image**: the backfill builds product vectors that steps 4–5 reuse.
4. **M2-35 B + C**: auto-categorisation and smart pricing, which are cheap and reuse the embeddings. In parallel, **M2-09 waves 2–3** (partner, marketer, travel, content forms).
5. **M2-35 A: Nawy AI assistant**: UAE pilot, then other countries by flag.
6. **M2-35 D: sales insights** (Batch, weekly) for vendors, marketers and admin.
7. **M2-10 virtual try-on**, last: it needs a bake-off, client legal sign-off on photo consent/retention, and the OpenAI ZDR application. Glasses/watches beta first; apparel/abaya/shoes only after passing the fidelity gate.

Rough calendar with 1 BE + 1 FE + 0.5 QA in parallel: steps 1–3 ≈ 5–6 weeks; steps 4–6 ≈ 5–6 weeks; step 7 ≈ 3–4 weeks.

## Verified codebase facts these plans rely on

- Only `MockAiProvider` exists. `AiProviderInterface` covers image enhance / try-on / video only. `config/services.php` reads `AI_PROVIDER` (default `mock`).
- `ai_feature_credits` (owner_type enum `vendor` only), `virtual_tryon_sessions`, `ai_image_enhancement_jobs`, `ai_video_generation_jobs` and `categories.supports_virtual_tryon` exist. The admin dashboard is at `admin/ai` (perms `ai.view` / `ai.manage`).
- The try-on storefront page is a backend Blade route (`routes/web.php:187`), **not** in the Next.js storefront. Its status endpoint is unauthenticated and returns a public-storage URL for a private upload. Those are security fixes covered in M2-10.
- **No embedding columns, tables or jobs exist.** MySQL 8.0.46 (no VECTOR type). Redis is running. Meilisearch is configured in `.env` but not installed/running, and Scout isn't in composer.
- No AI SDK in `composer.json`. The plan is to add **`laravel/ai`** (official Laravel AI SDK), with a fallback to raw `Http::` for any OpenAI parameter it doesn't expose. No dependency was added in this planning step.

## Open questions (truly undecided)

1. **Monthly AI budget cap** (USD) overall and per country, and whether AI costs are absorbed by the platform or charged via vendor credits/subscription plans.
2. **Try-on provider**: may a specialised try-on provider be used for apparel/abaya/shoes if it clearly beats OpenAI in the bake-off?
3. **Customer-photo retention & consent wording** (recommend 24h), plus whether the client will apply for OpenAI Zero-Data-Retention / Modified Abuse Monitoring.
4. Guest access to costly storefront features (image search, assistant, try-on), or logged-in only.
5. Free AI credits per vendor/marketer per month.
6. Production catalog size per country (it drives the vector storage choice).

## Design reference

All new screens should be added to the designer's Figma file **"Nawy — Client Notes Dec 2026"** under an "AI" page. The frame names proposed in each plan need the designer's confirmation, and they should align with the separately priced panel/website redesign phase.

## OpenAI documentation used (read 2026-12-01)

- Models: https://developers.openai.com/api/docs/models
- Pricing (incl. Batch, embeddings, image tokens): https://developers.openai.com/api/docs/pricing
- Image generation & editing: https://developers.openai.com/api/docs/guides/image-generation
- Embeddings: https://developers.openai.com/api/docs/guides/embeddings
- Structured outputs: https://developers.openai.com/api/docs/guides/structured-outputs
- Moderation: https://developers.openai.com/api/docs/guides/moderation
- Data controls / retention / ZDR: https://developers.openai.com/api/docs/guides/your-data
- Laravel AI SDK: https://laravel.com/docs/13.x/ai-sdk

**Could not confirm:** a per-image price table for gpt-image-2.6 (only token prices are published; per-image figures here are extrapolated from the historical gpt-image-2 table); vision image-token counts for gpt-6.x; data-residency regions; OpenAI usage-policy specifics on editing photos of real people; specialised try-on vendor prices (third-party sources only); OpenAI speech-to-text pricing. Model IDs change often: re-check the models page before go-live.
