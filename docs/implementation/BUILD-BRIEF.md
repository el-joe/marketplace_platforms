# Build Brief — Wave 2 (all remaining client requirements)

Owner instruction (2026-12-01): build every remaining client requirement now, without asking back. Where the client has not answered, use the **suggested default** written next to the question in `CLIENT-QUESTIONS-ar.md` and record it in `IMPLEMENTATION-DECISIONS.md` (section "Wave 2 assumptions", one line each, add only your own lines).

## Read first
- `PROJECT_OVERVIEW.md`, `backend/CLAUDE.md`, `frontend/CLAUDE.md` + `frontend/AGENTS.md`
- `docs/implementation/CLIENT-DECISIONS-2026-12-01.md` (settled rules: Nawy Options = platform/admin listings; cart upsell shows always; category scope Global / Nawy Options / both; AI = OpenAI; flash prices charged)
- Your plan files in `docs/implementation/plans/` and the designs in `docs/implementation/DESIGN-SPECS.md` (Figma "Nawy — Client Notes Dec 2026")
- Client wording: `docs/implementation/SOURCE-REQUIREMENTS-ar.txt`

## Hard rules
1. **No new .env variables.** Every configurable value (keys, rates, fees, toggles, limits) is an Admin → Settings row (live-safe migration with `Setting::firstOrCreate`, category = existing tab, read with `setting('key', default)`; secrets `is_encrypted`), or a proper admin CRUD screen when it is per-country/per-category data. Third-party credentials follow `App\Support\ServiceSettings` (add your keys there; they appear in Settings → Integrations automatically).
2. Database: additive migrations only; never edit/delete existing migrations; never migrate:fresh/reset/wipe. `php artisan migrate --force` is allowed.
3. No commits, no pushes, no deploys.
4. **No Pest/PHPUnit runs** (owner rule). You may add test files for regression value. Verify in the BUILT-IN browser (`mcp__Claude_Browser__*`, load with ToolSearch "mcp__Claude_Browser__" max_results 64; open your own tab; reset viewport to desktop when done). Claude in Chrome is reserved for QA.
5. Running servers (never start/stop them): storefront `http://localhost:3000` (local API), panels `http://{admin,partner,portal,marketer}.noon.localhost:8099`. Test logins: `backend/tests/admin/.auth/e2e-credentials.env` (type only into these local hosts, never paste in reports). You may create local test data; clean it up or mark it "QA/E2E".
6. Style: follow sibling files; pint **only on files you changed** (`vendor/bin/pint <files> --format agent`, never `--dirty`); `npx tsc --noEmit` + eslint for frontend; `npm run build` in backend/ if you change resources/js or css (it is shared — run it at the end of your work).
7. Money: existing Money/DecimalMoney helpers, per-currency only, ledger entries for every money movement, idempotent jobs.
8. Permissions: every new admin route uses the `admin.permission:` middleware pattern of its siblings and appears in the roles UI (see how existing permissions are registered/seeded); partner routes use vendor permissions.
9. Translations: every new UI string in AR + EN (backend lang files / frontend locale JSON). Shared lang files: small targeted edits; if an Edit says the file changed, re-read and retry.
10. Shared hot files (edit minimally, re-read before editing): `routes/admin.php`, `routes/partner.php`, `routes/api_customer_v1.php`, admin/partner sidebar navigation, `AppServiceProvider.php`, `lang/*/admin.php`, `frontend/locale/*.json`. **Only the Promotions stream edits `CheckoutPricingEngine.php` / `CheckoutController.php` / `CartService.php`**; other streams that need a pricing hook ask the lead (SendMessage to "main") instead.

## Final report (to the lead, < 400 words)
Per requirement: status (DONE / PARTIAL + what is missing), files/migrations, browser evidence, assumptions taken, anything the owner must provide (keys, content, decisions).
