# M2-29 — Enable the Influencer job + section scoping (all / all except / selected)

Task T-0806. Written 2026-12-01.

## 1. Goal and client wording

Add (enable) the **Influencer** job for marketers, and let the admin choose the product sections of each marketer job as **all**, **all except** or **selected**, default **all**. The client also asked how this differs from the sections in the influencer fixed commissions.

> «اقسام الوظائف في ماركترز (للمؤثر) في اقسام المنتجات اضافة كل الاقسام باستثناء او جميعها او اختيار الفئة والافتراضي هو جميعها»

**Client question — already answered** in [IMPLEMENTATION-DECISIONS.md](../IMPLEMENTATION-DECISIONS.md) (M2-29): job sections decide **what a marketer with that job may promote**; the fixed-commission section exceptions on Marketer Settings decide **how much they earn** for a section. A section must be allowed by the job to be promotable; the commission exception only changes the payout inside allowed sections. No further client input needed.

## 2. Current state (verified)

- `marketer_jobs` seeded with `influencer`, `affiliate`, `broker` (`MarketerJob`: `key`, names, `is_active`, `sort_order`). Tester: influencer is **inactive** with 5 marketers attached. `Admin\MarketerJobController::toggleActive()` exists.
- `MarketerType::heldBy()` reads the marketer's job keys **without** checking `is_active`, so the 5 existing influencers already act as influencers in the v3 engine; `MarketerOnboardingService` only offers **active** jobs at sign-up, so new influencers cannot register.
- Job sections: `marketer_job_categories` (`marketer_job_id`, `category_type` product|classified|travel, `category_id` null = whole type). `syncCategoryTypes()` supports "whole type" or "selected ids" only — **no "all except"**.
- Per-marketer sections: `marketer_marketer_job_categories` written by `Admin\MarketerController`.
- **Enforcement gap:** no code outside the admin controllers reads either table. Job sections are stored but do not limit invitations, open-campaign joins, campaign requests, peer promotion or marketer listings.

## 3. Decisions

| # | Decision |
|---|---|
| D1 | "Enable influencer" = set the job active **and** verify every influencer path (sign-up, admin create, campaign wizard picker, invitation acceptance with fixed amount, settlement). Done by data change through the existing toggle (owner action) plus a regression test; no code change expected beyond fixes found. |
| D2 | Scope per job and per category type: new `mode` (`all`, `selected`, `all_except`, `none`), default `all` for product (client default) and for classified/travel (keeps today's behaviour). `marketer_job_categories` keeps the id list for `selected` / `all_except`. Matching uses the category ancestor chain (a selected parent covers its children) via the shared `ScopeMatcher`. |
| D3 | Per-marketer sections (`marketer_marketer_job_categories`), when present, **narrow** the job scope (intersection). Absent = job scope only. |
| D4 | A marketer holding several jobs may promote the **union** of the scopes of his active jobs; the commission type used is still decided by the v3 engine (`effectiveType()`). |
| D5 | Enforcement points: vendor/admin marketer search & invitations (`searchMarketers`, `inviteMarketers`, `dispatchInvitation`), replacement picking (`replaceMarketer`), `joinOpenCampaign()` / pool claim (M2-01), classified opportunities (M2-05), `requestCampaign()`, peer promotion (`assertPeerPromotionAllowed`), marketer listing creation (products and classifieds), challenge eligibility (M2-02). Existing accepted invitations are **not** cancelled when scope shrinks; only new actions are blocked. |

## 4. User stories

- **Admin**: activate the influencer job; on the job edit page pick for Products: All / Selected / All except + tree; same for Classifieds and Travel; see how many marketers and live invitations each change affects (preview).
- **Vendor**: marketer picker in the campaign wizard only lists marketers allowed for the listing's category.
- **Marketer**: sees and can act only on items in his scope; out-of-scope actions return a clear message.
- **Customer**: none.

## 5. Data model (additive)

- New `marketer_job_scopes` (`id`, `marketer_job_id`, `category_type` product|classified|travel, `mode` enum `all, selected, all_except, none`, timestamps; unique `marketer_job_id + category_type`).
- Backfill command `marketers:backfill-job-scopes` (idempotent, owner runs it). Per job and type: a NULL-category row → `all`; id rows → `selected`; no row for that type while the job has rows for other types → `none` (the admin unticked that type in today's form); a job with no rows at all → `all` for every type (client default, and today nothing is enforced).
- `marketer_marketer_job_categories` unchanged.

## 6. Backend

- `Marketer\MarketerScopeService` (new): `allows(Marketer, categoryType, categoryId): bool`, `scopeQuery(Builder, Marketer, categoryType)` for list filtering; caches per marketer per request.
- Hook it into the D5 points; return `422` with `marketer_jobs.errors.out_of_scope`.
- `MarketerJobController::syncCategoryTypes()` → accepts `modes[type]` + ids; writes scope + list in one transaction.
- Permissions: existing `marketers.view` / `marketers.manage`.

## 7. Money flow & ledger

None. Scoping only decides eligibility; commissions follow the existing engine.

## 8. APIs

Admin web: `PUT /marketer-jobs/{job}/category-types` (extended payload), `GET /marketer-jobs/{job}/scope-preview`. Marketer API: list endpoints return only in-scope items; error code `out_of_scope` on actions.

## 9. UI

Figma "Nawy — Client Notes Dec 2026", page *Marketers*: `Admin / Marketer job — sections`. Per category type: segmented control All / Selected / All except / None + category tree with search; helper text with the answer to the client's question (job sections = what can be promoted; fixed-commission exceptions on Marketer Settings = how much is earned), linking to Marketer Settings.

## 10. Edge cases

- Category moved under an excluded parent: becomes out of scope for new actions.
- Marketer with influencer + affiliate jobs: union of scopes.
- Job deactivated: its scope no longer contributes; existing campaigns continue.
- Classified tree vs product tree: separate types, never mixed.

## 11. Acceptance criteria

1. Influencer job active; a new sign-up can choose Influencer; an influencer invitation pays the fixed amount as before.
2. Job "Products: all except Grocery": a vendor cannot invite that job's marketers to a Grocery listing; a marketer cannot join an open Grocery campaign; other sections work.
3. Default (no configuration) = all sections allowed — no behaviour change for existing data after backfill.
4. Per-marketer selection narrows the job scope.

## 12. Browser QA

Admin toggles job, edits scopes (AR/EN); partner campaign wizard marketer picker; marketer panel join attempts in/out of scope; marketer sign-up page shows Influencer.

## 13. Dependencies

`ScopeMatcher` (shared with PROMO-ENGINE / M2-06). Should ship **before** M2-01, M2-05, M2-02, which rely on it.

## 14. Risks

Turning on enforcement where none existed may hide marketers vendors used before — the backfill maps today's rows to equivalent modes, and the scope preview shows impact before saving.

## 15. Estimate

BE 2.5 · FE 1.5 · QA 1 · Design 0.25 → **5.25 dev-days**.

## 16. Open questions for the client

None (the client's question is answered in IMPLEMENTATION-DECISIONS).
