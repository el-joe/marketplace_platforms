# Implementation stream rules (read fully before editing anything)

You are one developer stream in the Nawy UI/UX redesign. The lead owns architecture; you own only the files listed in your brief.

## Non-negotiable (owner brief §4 "Strict Preservation Mode")
- Change how it LOOKS and how users NAVIGATE, never what it DOES.
- Never delete/hide/disable a feature, page, menu destination, form field, table column, button, filter, permission check or workflow. Never change controllers, routes files, requests/validation, models, migrations, services, API resources, permissions, seeders, jobs, business JS logic, form field `name`s, `id`s/classes/`data-*` that JS or tests use, query-string keys, or POST targets.
- Never change WHICH items a menu shows to WHICH user (e.g. hiding unauthorised links, un-hiding hidden links). Document such ideas under "Needs owner approval" instead.
- Reordering/regrouping menu items, relabelling group headers, icons, layout, spacing, colour, typography, empty/loading states, responsive behaviour and adding non-functional wrappers/classes are allowed.
- When unsure whether a change preserves behaviour: don't do it; list it under "Stopped for preservation" in your report.
- The working tree has a lot of UNCOMMITTED work from Dec 1–2 by other sessions. Never revert, reformat or "clean up" anything you didn't write. Re-read a file right before editing it. Never run git commands that change state (no commit, stash, checkout, reset, restore). No new .env variables. No migrations. No Pest/PHPUnit runs.
- Run `vendor/bin/pint` only on PHP files you changed (pass the paths; never `--dirty`). Blade files don't need pint.

## Design source of truth
- `docs/design-refactor/04-design-direction.md` (tokens, panel identities, component rules).
- Tokens are already live in `backend/resources/css/app.css` `@theme`: `primary-*` = brand teal (600 = #06807F, 800 = #11535F), `gray-*` = brand-tinted neutral, radius-lg 10px, radius-xl 14px, softer shadows. Use Tailwind utilities (`bg-primary-600`, `text-gray-500`, `rounded-xl`, `ps-4`, `ms-auto`, `start-0`…) — logical properties for RTL.
- Shared classes in `backend/resources/css/components.css` (`.btn-*`, `.form-*`, `.table-base`, `.badge`, `.modal-*`, `.nav-*`) and `backend/resources/css/redesign/shell.css` are owned by the LEAD — use them, don't edit them. Put your panel CSS only in your own file `backend/resources/css/redesign/<panel>.css` (already imported by app.css).
- Shared Blade components in `backend/resources/views/components/*` are owned by the lead: you may USE them; if one needs a change, describe it in your report instead.
- Panel identity: admin deep-teal rail; vendor white rail + teal; marketer white rail + violet #6D28D9 accent; travel white rail + ocean #0369A1; supervisor (carrier) slate-800 rail + amber #D97706; delivery green #16A34A, phone-first bottom bar; POS full-screen teal; portal = onboarding funnel. Primary buttons are ALWAYS teal (`.btn-primary`/`bg-primary-600`).
- Fonts: Cairo for Arabic, Inter for English (already wired via `[dir]` rules in app.css). Make sure your layout loads both from Google Fonts like `layouts/admin.blade.php` does.
- Illustrations from local ComfyUI are being generated into `backend/public/images/redesign/{empty-states,signin}/*.{avif,webp}` (may appear while you work). Use `<picture>` with avif+webp if you use them; never block on them.

## Build & verify
- Backend assets: run builds through a lock so streams don't collide:
  `flock /tmp/claude-1000/-var-www-marketplace/e0690b7d-7e94-4010-a9f7-e2daa627e96b/scratchpad/vite.lock npm run build` (in `backend/`).
- Servers are already running: panels at `http://{admin,partner,portal,marketer,pos,carrier,delivery,travel-agency}.noon.localhost:8099`, storefront `http://localhost:3000`. Don't kill or restart servers you didn't start.
- Verify in a browser: headless Chrome via `@playwright/test` (installed in `backend/node_modules`, use `channel: 'chrome'`). Put scripts and screenshots in the scratchpad `/tmp/claude-1000/-var-www-marketplace/e0690b7d-7e94-4010-a9f7-e2daa627e96b/scratchpad/<stream>/` — never in the repo. Logins: `backend/tests/admin/.auth/e2e-credentials.env` (git-ignored; read values with a script, never print them). If your panel has no test login (carrier, delivery, travel agency, POS — see `database/seeders/QaInStoreLoyaltySeeder.php` for POS), you may create ONE local test account with the existing models/factories through `php artisan tinker` on this local DB, and append its credentials to that same git-ignored file under a `# Added by redesign <stream>` comment. Never touch real users.
- For every screen you change: load it in AR (rtl) and EN (ltr) at 1440 and 390 widths, check console errors, click the primary interactions you touched (menus, drawers, tabs, modals open/close), and confirm every original nav link still resolves (HTTP < 400). Save before/after screenshots in your scratchpad folder.

## Report
Write `docs/design-refactor/impl/<stream>.md` with: files changed (+ why), nav mapping table for any menu regrouping (original item → route name → original group → new group → visible to same users? yes), preservation checklist results, screenshots list (scratchpad paths), "Stopped for preservation", "Needs owner approval", known issues. Keep your final chat reply under 15 lines.
