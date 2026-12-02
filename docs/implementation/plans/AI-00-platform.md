# AI-00 — OpenAI Platform Layer (foundation for M1-09, M2-09, M2-10, M2-35)

Status: **Plan** · Date: 2026-12-01 · Owner decision: provider = **OpenAI** ([CLIENT-DECISIONS-2026-12-01.md](../CLIENT-DECISIONS-2026-12-01.md))

## 1. Goal

Replace `MockAiProvider` with a real, governed OpenAI integration that every AI feature shares. "Governed" means the platform enforces budgets, tracks cost per feature, panel and user, supports a kill switch and per-country flags, keeps an audit trail, and follows PII rules. No feature plan (M1-09, M2-09, M2-10, M2-35) ships before this layer.

Client wording (M2-35, closing line): «واي شي اخر تقترحه ممكن يفيدنا في تفعيل الذكاء الاصطناعي داخل الموقع»

## 2. What exists today (verified in code, 2026-12-01)

| Item | Location | Finding |
|---|---|---|
| Provider interface | `backend/app/Services/AiProviderInterface.php` | Has 3 image/video methods: `enhanceImage`, `generateTryOn`, `generateVideo`. No text, vision, embeddings or moderation. |
| Factory | `backend/app/Services/AiProviderFactory.php` | `config('services.ai_provider','mock')`, and only the mock case is wired. `config/services.php:109` reads `AI_PROVIDER`. |
| Mock | `backend/app/Services/Ai/MockAiProvider.php` | Returns placeholder paths. |
| Credits | `ai_feature_credits` table + `App\Models\AiFeatureCredit` | Integer credits per `(owner_type, owner_id, feature)`. `owner_type` is the enum `('vendor')` only. The admin form (`admin/ai-dashboard/index.blade.php:84`) offers "marketer", which fails `Rule::enum` validation. **Bug.** |
| Jobs | `ProcessImageEnhancementJob`, `ProcessVirtualTryOnJob`, `ProcessVideoGenerationJob` | Dispatched `->onQueue('ai')`. The PM2 worker (`ecosystem.config.cjs`) runs `queue:work` **without `--queue=ai`**, so these jobs are never picked up in production. **Bug.** |
| Admin dashboard | `GET admin/ai` (`AiDashboardController`, permissions `ai.view` / `ai.manage`) | Job status counts, credit pool, allocate credits, recent failures. No money, tokens or budgets. |
| Partner AI tools | `routes/partner.php:403` (`AiToolsController`) | Image enhancement + video, credit-gated. |
| Quality score | `products.ai_quality_score`, `ReviewProductJob` | Rule-based, not AI. Can be reused as an input signal. |
| SDK | `composer.json` | No OpenAI/AI SDK installed. No HTTP client beyond Laravel's `Http` facade (Guzzle). |
| Infra | `.env` | `QUEUE_CONNECTION=database`, `CACHE_STORE=database`. Redis is installed and answers PING but isn't used for cache. MySQL **8.0.46** (no native VECTOR type). `SCOUT_DRIVER=meilisearch` is set, but Scout isn't installed and Meilisearch isn't running. |

## 3. SDK choice (no dependency added yet; this is the plan)

| Option | Pros | Cons | Verdict |
|---|---|---|---|
| **`laravel/ai` (official Laravel AI SDK, v1.x)** | First-party for Laravel 13. Includes agents + tools, structured output (`HasStructuredOutput`), image generation with reference-image attachments, embeddings (`Embeddings::for()->dimensions()`), queueing, fakes for tests, conversation tables, usage objects, and failover. | Abstracts away some OpenAI-specific params (e.g. image `input_fidelity`, `safety_identifier`). Raw access through `withProviderOptions()` / `raw`. | **Recommended** |
| `openai-php/laravel` | Thin 1:1 OpenAI client, mature. | We'd build agent/tool loop, fakes and usage plumbing ourselves. | Fallback |
| Raw `Http::` calls | Zero deps. | Most code to write and maintain. | Only for edge endpoints the SDK lacks |

Decision: add `laravel/ai` in AI-00 sprint 1, after a 0.5-day spike that confirms the SDK passes `safety_identifier`, `store:false`, image-edit params and per-call usage on OpenAI. If any of these can't be passed, call that endpoint through `Http::` inside the same provider class.

## 4. Architecture

```
Controllers / Livewire-less Blade JS / Next.js API
        │  (FormRequest + Policy + throttle)
        ▼
AiGateway (App\Services\Ai\AiGateway)        ← single entry point for ALL AI calls
  1. FeatureFlag check (feature × country × panel) + global kill switch
  2. Budget check (AiBudgetService: org monthly cap, feature cap, owner credits)
  3. PII scrub + prompt build (PromptTemplateRepository, ar/en)
  4. Cache lookup (AiResponseCache, hash of template+version+input)
  5. Moderation of user-supplied input (omni-moderation-latest, free)
  6. Provider call  ──► AiProviderInterface (OpenAiProvider | MockAiProvider)
  7. Output validation (JSON schema) + output moderation where user-visible
  8. Usage metering → ai_usage_events (tokens, $ cost, latency, status)
  9. Credits debit (only on success) + audit
```

### 4.1 Interface evolution (additive, nothing removed)

Keep `AiProviderInterface` (image/video) for backward compatibility. Add focused contracts in `App\Services\Ai\Contracts\`:

- `TextGenerator::generate(PromptRequest): AiResult`. Structured output goes through the Responses API `text.format = {type: json_schema, strict: true}`.
- `VisionAnalyzer::describe(ImageRef[], PromptRequest): AiResult` for image → attributes/caption.
- `Embedder::embed(string[] $texts, int $dimensions): array`
- `ImageEditor::edit(ImageRef[] $inputs, PromptRequest): ImageResult` for try-on and image suggestions.
- `Moderator::check(text|ImageRef): ModerationResult`
- `AgentRunner` for the M2-35 assistant (tools over the catalog).

`OpenAiProvider` implements all of them. `MockAiProvider` implements all of them deterministically for tests and local dev. `AiProviderFactory::make()` gets an `'openai'` case. `AI_PROVIDER=mock` stays the default in `.env.example` and CI.

### 4.2 Models per feature (config, not code)

`config/ai.php` (new):

| Key | Default (Dec 2026 docs) | Use |
|---|---|---|
| `models.writing` | `gpt-6.1-terra` | Descriptions, names, SEO (quality AR copy) |
| `models.translate` | `gpt-6-luna` | AR↔EN translation, short fields |
| `models.vision` | `gpt-6.1-terra` | Image → attributes (search by image, auto-categorise) |
| `models.assistant` | `gpt-6.2-sol` | Nawy AI shopping assistant (tool use) |
| `models.classify` | `gpt-6-luna` | Auto-categorisation, tagging |
| `models.insights` | `gpt-6.2-sol` (Batch) | Weekly sales-insight summaries |
| `models.embedding` | `text-embedding-3-small`, `dimensions=512` | Search by image, semantic catalog search |
| `models.image_edit` | `gpt-image-2.6-flare` | Try-on (if OpenAI path chosen) and image suggestions |
| `models.moderation` | `omni-moderation-latest` | Input/output moderation |

Each key reads from env (`OPENAI_MODEL_WRITING`, …), so the team can swap a model without a deploy. Model IDs come from developers.openai.com/api/docs/models as read on 2026-12-01. Re-check them before go-live, because OpenAI renames models often.

### 4.3 Env / config

```
AI_PROVIDER=openai            # mock | openai
OPENAI_API_KEY=               # secret, server only, never exposed to Next.js
OPENAI_ORGANIZATION=          # optional
OPENAI_PROJECT=               # one OpenAI project per environment (prod / staging) → separate keys & limits
OPENAI_BASE_URL=https://api.openai.com/v1
OPENAI_TIMEOUT=60             # text; image edit uses 150
OPENAI_MODEL_*=               # see table
AI_KILL_SWITCH=false          # global off
AI_MONTHLY_BUDGET_USD=        # org hard cap (OPEN QUESTION)
```

### 4.4 Queues, retries, timeouts, rate limits

- **Queue**: a dedicated `ai` queue. Add a second PM2 process `mp-queue-ai`: `queue:work --queue=ai --timeout=180 --tries=3 --backoff=10,30,90 --max-time=3600`. The existing `mp-queue` timeout of 90s is too short for image edits. This also fixes the current dead `ai` queue.
- **Sync vs async**: short text (translate, ≤ 1 field) runs sync with a 20s timeout. Long text, vision, image and batch work go through the queue, and the UI polls `GET /ai/jobs/{id}` (or Reverb broadcast `private-ai-job.{id}`; Reverb already runs).
- **Retries**: retry only on 429/5xx/timeouts, with exponential backoff + jitter, honouring `retry-after`. Never retry 400 (validation) or moderation blocks.
- **Rate limits**: Laravel `RateLimiter` per actor and feature, e.g. vendor writing 60/hour, customer image search 20/hour, try-on 5/day, assistant 30 messages/hour. A global token bucket (Redis) is set below the OpenAI project TPM/RPM tier.
- **Batch API** (50% cheaper on listed models): used for backfills (embeddings, captions, auto-categorise of existing catalog) and nightly insights.

### 4.5 Cost tracking & budgets (additive migrations)

```
ai_usage_events            -- one row per provider call
  id uuid, feature varchar(40), operation varchar(40), model varchar(60),
  panel enum(admin,partner,marketer,travel,storefront,system),
  actor_type varchar(30), actor_id char(36) null, country_id char(36) null,
  input_tokens int, cached_tokens int, output_tokens int, image_count smallint,
  cost_usd_micros bigint,           -- computed from ai_model_prices
  latency_ms int, status enum(ok,error,blocked,cached),
  error_code varchar(60) null, request_hash char(64), job_id char(36) null,
  created_at; idx(feature,created_at), idx(actor_type,actor_id,created_at), idx(country_id,created_at)

ai_model_prices            -- editable price list (USD per 1M tokens) so cost survives price changes
  model, input_per_m, cached_input_per_m, output_per_m, image_input_per_m, image_output_per_m, effective_from

ai_budgets                 -- caps
  scope enum(global,feature,country,owner), feature null, country_id null,
  owner_type null, owner_id null, period enum(day,month),
  limit_usd_micros bigint, soft_alert_pct tinyint default 80, hard_stop bool default true

ai_feature_flags
  feature, country_id null (null = all), panel null, enabled bool, rollout_pct tinyint default 100

ai_prompt_templates        -- versioned prompts, ar/en
  key, version, locale enum(ar,en,bi), system_prompt text, user_template text,
  json_schema json null, model_override null, is_active, created_by_admin_id
```

Change to the existing table (additive): a new migration widens `ai_feature_credits.owner_type` to `enum('vendor','marketer','travel_agency','customer')`. This fixes the marketer bug. It doesn't edit the old migration.

**Credits vs money**: credits stay the user-facing unit (vendors and customers understand "5 try-ons left"). `ai_usage_events` carries the real dollar cost. The admin dashboard shows both. Credit cost per feature is configurable (e.g. writing = 1, try-on = 5).

### 4.6 Caching

- Deterministic tasks (translation, captions, embeddings, categorise) use a cache key of `sha256(template_key, version, model, normalized_input)`. Translations and captions persist in DB tables; other results go to the cache store for 30 days. Move `CACHE_STORE` to Redis for AI keys (`Cache::store('redis')`), since Redis is already running.
- Product image embeddings live in DB (see M1-09) and are recomputed only when the image changes.
- OpenAI prompt caching: keep the system prompt + schema as a stable prefix so the cached-input price applies. Cached input on `gpt-6.2-sol` is $0.10/M vs $2.00/M.

### 4.7 Prompt templates (Arabic + English)

- Templates are stored in `ai_prompt_templates`, edited in admin (super/marketing roles), and versioned. Each `ai_usage_events` row records the template version.
- Gulf-Arabic marketing tone for AR, and Modern Standard Arabic for legal/SEO fields. A glossary table (`ai_glossary`: brand names, "Nawy", "FBN", size terms like "عباية") is injected into translation prompts so brands are never translated.
- Output always comes back as JSON with explicit fields (`name_ar`, `name_en`, `description_ar`, …). The model never writes HTML. The backend sanitises and allows only a markdown subset for descriptions.

### 4.8 PII & data rules

- Never send customer names, phones, emails, addresses, order IDs or payment data. The assistant receives only the query text plus country/currency/locale. Analytics insights receive aggregates only, never customer rows.
- Customer photos (try-on, search-by-image) are stored on the `private` disk. They're deleted after 24h by default (`ai:purge-media` scheduled), and we never log the image bytes.
- Every request sends `safety_identifier = sha256(actor_type:actor_id)`, as recommended by OpenAI for per-end-user requests. Responses API calls use `store: false`.
- Data policy per OpenAI: "data sent to the OpenAI API is not used to train or improve OpenAI models" by default. Abuse-monitoring logs are kept up to 30 days. Image endpoints are listed as Zero-Data-Retention eligible, which needs OpenAI approval. **Apply for ZDR/Modified Abuse Monitoring before launching try-on.**
- Privacy policy and consent copy are updated (AR/EN) before launch. The legal text belongs to the client.

### 4.9 Logging & observability

- Log metadata only: feature, model, tokens, cost, latency, status, hash. No prompt or response bodies in logs. The full prompt/response is kept 14 days in `ai_usage_events_payloads`, admin-only, for debugging, and auto-purged.
- Every AI write to catalog data (apply suggestion) goes through the existing activity log with `causer` + `ai_usage_event_id`.
- Alerts (mail/Slack via existing notifications) go out at 80% and 100% of any budget, on error rate > 5% for 10 min, and on p95 latency over threshold.

### 4.10 Kill switch & feature flags

- Global: `AI_KILL_SWITCH` env, or `settings.ai.enabled` toggled from admin with no deploy. When off, every AI button is hidden or disabled with the tooltip "temporarily unavailable" (AR/EN).
- Per feature × country × panel: `ai_feature_flags` controls this. Example: try-on enabled only in UAE storefront at 20% rollout.
- The storefront reads flags via `GET /api/v1/ai/features?country=uae`, cached for 5 min, so the Next.js UI hides entry points.

## 5. Admin UI (extends existing `admin/ai`)

Tabs on the existing dashboard (designer reference: Figma "Nawy — Client Notes Dec 2026", a new page "AI / Admin control centre"; frame names to be confirmed by the designer):

1. **Overview**: spend this month vs budget (by feature, country, panel), calls, error rate, cache-hit rate.
2. **Budgets & credits**: CRUD `ai_budgets`, allocate credits (fixing the marketer owner type), plus a bulk "monthly credits per vendor plan".
3. **Feature flags**: a matrix of features × countries × panels, the kill switch and the rollout %.
4. **Prompt templates**: list, edit and version; "test prompt" runs against the mock/real provider.
5. **Usage log**: DataTable of `ai_usage_events`, filters, export (uses existing `HasExport`).
6. **Moderation queue**: blocked inputs/outputs for review.

Permissions: reuse `ai.view` / `ai.manage`, and add `ai.prompts.manage` and `ai.budgets.manage` (seeded through a new seeder entry, not by editing existing migrations).

## 6. APIs (internal)

| Method | Path | Guard | Purpose |
|---|---|---|---|
| GET | `/api/v1/ai/features` | public | Enabled AI features for country + locale |
| GET | `admin|partner|marketer|travel-agency: /ai/jobs/{id}` | panel guard | Poll async job |
| GET | `admin: /ai/usage`, `/ai/budgets`, `/ai/flags`, `/ai/prompts` | admin | Control centre |

Feature-specific endpoints are defined in each plan.

## 7. Safety & moderation

- Every **user-supplied** text or image (customer search photo, try-on photo, assistant message, vendor free-text prompt) runs through `omni-moderation-latest` first. It's free; text + image are supported for the sexual/violence/self-harm categories.
- Generated **public** text (descriptions) is moderated before it's shown to the editor. Generated images (try-on) are moderated before they're shown.
- Prompt-injection defence: catalog and customer content goes into delimited data blocks. Tools in the assistant are read-only. The model can never write to the DB. Humans apply suggestions.

## 8. Cost of the platform itself

Moderation is free. Platform overhead (usage rows, Redis) is negligible. The real cost sits in the feature plans (see [README-ai.md](README-ai.md)).

## 9. Acceptance criteria

1. `AI_PROVIDER=openai` with a valid key makes every feature call OpenAI. `AI_PROVIDER=mock` gives deterministic results, so all tests pass without network.
2. Every provider call writes exactly one `ai_usage_events` row with tokens and cost. The admin overview totals match the OpenAI usage dashboard within ±5% over a week.
3. Exceeding a hard budget blocks new calls with a localized message within one request. A soft alert fires at 80%.
4. The kill switch disables all AI UI and endpoints within 60s, with no deploy.
5. A feature disabled for a country is invisible on that country's storefront/panel and returns 403 from its API.
6. Jobs on the `ai` queue are processed in production (the PM2 process exists). Try-on/enhance jobs no longer stay queued forever.
7. Admin can allocate credits to a marketer without a validation error.
8. No customer PII appears in any OpenAI request payload (verified by a test that inspects the mock-recorded payload).

## 10. QA cases

- Mock vs real switch; missing key results in a graceful "AI unavailable" message, not a 500.
- 429 from OpenAI triggers a retry with backoff, and a final failure is shown nicely. 400 isn't retried.
- Budget at 79%/80%/100%/101% triggers alerts and blocks as specified. Concurrent requests near the cap shouldn't overshoot by more than one call (atomic Redis counter).
- Kill switch on mid-job: the job finishes or fails cleanly, and no credit is debited on failure.
- Feature flag per country (UAE on, EGY off) on storefront and API.
- Prompt template version change shows up in usage rows. Rollback works.
- Arabic/RTL rendering of all admin AI screens.
- Purge job deletes customer media older than 24h, including the `tryon/uploads` folder.

## 11. Risks

| Risk | Mitigation |
|---|---|
| Model renames/deprecations | Model IDs in config/env plus a monthly check. Smoke test per model in CI against the real API (nightly, low cost). |
| Runaway spend (bots on storefront features) | Auth required for try-on and assistant beyond N free uses. Per-IP + per-user throttles, hard budgets, captcha on abuse (client decision). |
| Price changes | `ai_model_prices` table is editable. Cost is computed at call time. |
| SDK gaps | Fall back to `Http::` within `OpenAiProvider`. |
| Data residency (KSA/UAE/EG regulation) | Data-residency regions couldn't be confirmed from the docs (see §13). Legal review by the client. |

## 12. Estimate

| BE | FE (Blade admin) | QA | Design | Total |
|---|---|---|---|---|
| 8 d | 3 d | 3 d | 1 d | **15 dev-days** |

## 13. Open questions

1. **Monthly AI budget cap (USD)** overall, and per country.
2. Who pays: does the platform absorb AI costs, or are credits part of vendor subscription plans (and how many per plan)?
3. Will the client apply for OpenAI Zero-Data-Retention / Modified Abuse Monitoring (needed for customer photos)? Which legal entity owns the OpenAI account?

## Sources (read 2026-12-01)

- Models: https://developers.openai.com/api/docs/models
- Pricing: https://developers.openai.com/api/docs/pricing
- Structured outputs: https://developers.openai.com/api/docs/guides/structured-outputs
- Moderation: https://developers.openai.com/api/docs/guides/moderation
- Data controls: https://developers.openai.com/api/docs/guides/your-data
- Image generation (`safety_identifier`, edits): https://developers.openai.com/api/docs/guides/image-generation
- Laravel AI SDK: https://laravel.com/docs/13.x/ai-sdk , https://packagist.org/packages/laravel/ai

**Not confirmed:** data-residency regions (the page refers to a separate guide I didn't read); exact rate-limit tiers for a new OpenAI project; whether `laravel/ai` exposes `safety_identifier` and `store:false` natively (covered by the spike).
