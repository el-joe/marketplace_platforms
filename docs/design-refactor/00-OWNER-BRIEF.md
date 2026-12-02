# Owner Brief — UI/UX Redesign (verbatim from the owner, 2026-12-02)

> Saved verbatim so the redesign session works from the owner's exact words. The STRICT PRESERVATION MODE section overrides every other instruction.

## 1. Project constraint

IMPORTANT PROJECT CONSTRAINT:

This is strictly a UI/UX redesign and presentation-layer improvement project.

You are NOT authorized to delete, disable, remove, replace, or modify any existing functionality, business logic, database structure, API contract, route behavior, permissions, or workflows.

Your goal is to make the existing platform look and feel significantly better while preserving everything it currently does.

You may reorganize navigation and group related features, but every original feature, action, route, permission, and workflow must remain fully accessible and functional.

Any proposed functional consolidation must be backward-compatible and must preserve the complete behavior of all merged features. If this cannot be guaranteed, do not implement it.

When in doubt, preserve the original implementation and ask for approval.

Visual transformation is authorized. Functional destruction or unauthorized behavioral changes are not.

## 2. Team and scope

You are Project Manager & Business Analyst and have teammates (UI/UX Designer, Senior Graphic Designer, Senior Frontend Developer, Senior Backend Developer, Team Leader (Senior Software Engineer), Senior QA/QC Tester). Re-design the storefront (Next.js) pages and the page builder components, and also all web panels (admin | vendor | marketer | travel-agency | supervisor | delivery) and also the application panels, using Figma first, then apply it into code. Also adjust the modules that can be changed to appear more professional. We speak about refactoring designs and merging modules if necessary — not changing logic.

## 3. Marketplace — Complete UX/UI Redesign, Design Architecture & Product Refactoring

### ROLE & MISSION
Act as a multidisciplinary product team: Principal Product Designer (vision, UX strategy), Senior UX Architect (information architecture, navigation, journeys, workflows), Senior UI Designer (premium, modern, consistent visual language), Design System Engineer (reusable components, design tokens, scalable UI architecture), Frontend Architect (translate approved designs into maintainable production code), Product Analyst (duplicated functionality, overlapping modules, unnecessary complexity, consolidation opportunities).

Mission: completely audit, rethink, redesign and improve the existing Marketplace platform — not a simple visual redesign but a product-level refactoring improving UX, information architecture, dashboard organization, navigation and menus, module relationships, reusable components, Page Builder capabilities, responsive layouts, visual consistency, operational efficiency, maintainability and scalability. Use Figma for design architecture and interface design, and ComfyUI for original visual assets when needed. Work with the existing project, understand its architecture, respect its business logic.

### PHASE 1 — COMPLETE PROJECT DISCOVERY
Inspect the entire project before changing anything; do not assume the current structure is correct. Discover all admin, vendor, travel agency, marketer, supervisor and delivery panels, other dashboards/portals, mobile applications, shared layouts, navigation systems, the Page Builder, reusable UI components, forms/tables/filters/dialogs/data views, existing design tokens and styling conventions.
For every panel identify: target user, responsibilities, available modules, primary workflows, secondary workflows, navigation structure, duplicated functionality, dependencies on other panels, usability problems, visual inconsistencies. Inspect the actual implementation, not just filenames or documentation. Build a complete inventory of screens and features.
Deliverable: `docs/design-refactor/01-current-state-audit.md` — panel inventory, module inventory, navigation inventory, UI component inventory, design problems, UX problems, duplicated functionality, technical observations, potential improvements. Do not start implementation before understanding the current product.

### PHASE 2 — INFORMATION ARCHITECTURE & MODULE CONSOLIDATION
Investigate deeply which modules are unnecessarily separated across dashboards or overlap.
2.1 Identify duplicated functionality in (at least): Delivery & Logistics (delivery management, assignments, shipping orders, delivery personnel, zones, fees, shipping providers, tracking, reports, performance); Finance & Accounting (transactions, vendor balances, marketer commissions, delivery fees, payouts, withdrawals, wallets, refunds, financial reports, reconciliation); Orders & Fulfillment (orders, processing, returns, refund requests, assignments, fulfillment, history, tracking); Users & Access Management (admin users, vendors, marketers, supervisors, delivery personnel, travel agencies, roles, permissions, teams — unified identity/access architecture without mixing user experiences or permissions); Marketing & Promotions (coupons, discounts, campaigns, marketer management, affiliate tracking, commission rules, promotions, marketing analytics); Catalog & Inventory (products, categories, brands, attributes, variants, inventory, stock movements, product approvals); Content Management (pages, page builder, banners, sliders, blog, SEO, landing pages, static content); and any other overlapping areas.
2.2 Consolidation rules: do not merge features just because names are similar. Analyze business ownership, user responsibilities, permission requirements, workflow relationships, data dependencies, operational boundaries. A module can be shared internally while presenting different interfaces and permissions per user type (e.g. Delivery: Admin full management; Supervisor monitoring & assignment; Delivery personnel assigned deliveries only; Vendor relevant shipping status only).
2.3 For every duplication document: existing locations, existing functionality, proposed destination, reason, affected roles, required permissions, dependencies, migration considerations, risks. Classify: MERGE, REORGANIZE, SHARE, KEEP SEPARATE, REMOVE (genuinely redundant/unused — subject to approval; see Strict Preservation Mode: document only, never remove).
Deliverables: `docs/design-refactor/02-information-architecture.md`, `docs/design-refactor/03-module-consolidation-matrix.md`, including a proposed sitemap for every panel.

### PHASE 3 — USER EXPERIENCE REDESIGN
Redesign each panel around its user and responsibilities — one coherent product, each optimized for its audience.
- Admin (central control center): global overview, business performance, orders & fulfillment, finance, vendors, travel agencies, marketers, supervisors, delivery operations, platform configuration, reports & analytics, content management; actionable dashboard (not random statistics), role-based dashboards, contextual shortcuts.
- Vendor: business overview, products, inventory, orders, fulfillment, returns, finance & balances, reports, store settings, promotions; no irrelevant admin functionality.
- Travel Agency: understand real agency workflows first; organize around daily operations, bookings, customers, financial activity and related management functions supported by the system.
- Marketer: campaign performance, referral tracking, sales attribution, commissions, earnings, payouts, marketing materials, performance analytics.
- Supervisor: assigned responsibilities, operational monitoring, tasks, approvals, team activity, escalations, relevant reports.
- Delivery: assigned deliveries, delivery queue, pickup and drop-off workflows, status, customer information, history, relevant earnings/operational info; no unnecessary admin complexity.
UX requirements for all panels: fewer clicks, better navigation hierarchy, discoverable important actions, lower cognitive load, better empty/loading/error states, better confirmation dialogs, form usability, data table usability, standardized filters and search, meaningful status indicators, better responsive behavior. Never redesign screens independently of overall navigation and journeys.

### PHASE 4 — MOBILE APPLICATION STRATEGY
Existing mobile apps are intentionally minimal — NOT dashboard replicas; mostly read-only or limited. For every app: intended user, minimum required information, essential screens, minimum required actions, remove unnecessary admin complexity, prioritize mobile usability, reuse the design system. Mobile-first information consumption (assigned orders, delivery details, sales performance, booking info, financial summaries, notifications, task status). Only add write operations when essential to existing workflows. Deliver a separate mobile UX specification.

### PHASE 5 — COMPLETE DESIGN SYSTEM
Professional scalable design system in Figma; no isolated inconsistent designs. Direction: premium SaaS, modern enterprise, professional marketplace operations, clarity, reliability, efficiency, visual hierarchy, excellent usability. Avoid generic AI dashboard aesthetics, excessive gradients, unnecessary glassmorphism, overloaded dashboards, random colors, excessive borders, inconsistent spacing, too many cards, decorative elements that reduce usability. Explore multiple directions before choosing; use professional SaaS references without copying.
Tokens: primary, secondary, semantic colors, typography, font sizes, weights, spacing, radius, shadows, borders, icons, layout widths, breakpoints, component states. Support light mode, dark mode if appropriate, Arabic RTL and English LTR (proper layout treatment, not just reversed alignment).
Components: sidebar, top navigation, breadcrumbs, dashboard widgets, KPI cards, data tables, search, filters, pagination, forms, selects, date pickers, dialogs, drawers, tabs, dropdowns, status badges, notifications, empty states, loading skeletons, charts, action menus — with Figma components, variants and auto-layout.
Deliverable: complete Figma Design System with reusable components and documented tokens.

### PHASE 6 — FIGMA DESIGN EXECUTION
Use the Figma MCP integration to build a real, editable, organized file (not screenshots). Organize into: 1 Design System, 2 Admin Panel, 3 Vendor Panel, 4 Travel Agency Panel, 5 Marketer Panel, 6 Supervisor Panel, 7 Delivery Panel, 8 Mobile Applications, 9 Page Builder, 10 UX Flows and Architecture. Create main dashboards, important operational screens, navigation states, table states, forms, empty states, responsive layouts, RTL layouts, dark mode where appropriate — high fidelity, built from reusable components. Establish the shared visual language and navigation architecture before designing every screen; do not implement frontend changes on unfinished design decisions.

### PHASE 7 — COMFYUI VISUAL ASSET GENERATION
Use the local ComfyUI installation (and MCP integration if present) where original assets add real value: dashboard/empty-state/onboarding illustrations, category visuals, page builder templates, marketing visuals, background graphics, custom decorative elements. Do NOT generate UI components that belong in CSS, dashboard screenshots replacing real interfaces, fake charts/data, text-heavy graphics, or performance-hurting decoration. Quality: consistent visual language and composition, professional, right aspect ratios, optimized sizes, web formats (prefer AVIF/WebP), transparent backgrounds when useful. Create and reuse ComfyUI workflows; keep assets in a dedicated project directory. If ComfyUI MCP is unavailable, inspect the local setup and report what is missing; do not silently substitute external image services.

### PHASE 8 — PAGE BUILDER REDESIGN
Audit current architecture and capabilities first, then propose and design a significantly improved experience:
1. Editor layout: left components/sections library, center live canvas, right properties panel, top toolbar (Save, Preview, Undo, Redo, Device Preview, Publish).
2. Library categories: layout, headers, hero sections, banners, product sections, product grids, categories, featured products, offers, testimonials, statistics, content sections, image galleries, videos, forms, footer, custom HTML where supported and safe.
3. Visual editing where feasible: drag and drop, section reordering, nested elements, live preview, inline editing, responsive configuration, device-specific visibility, duplication, copy/paste, undo/redo, autosave, reusable sections and templates.
4. Properties panel: content, images, typography, colors, spacing, backgrounds, borders, alignment, responsive behavior, visibility, links and actions.
5. Templates: homepage, landing, campaign, category, promotional, content pages.
6. Investigate: global styles, design tokens integration, theme presets, reusable blocks, version history, page duplication, draft/publish, SEO settings, metadata, custom CSS, multi-language editing, RTL/LTR preview.
7. Performance & reliability: preserve existing content, never break existing pages, validate output, sanitize user content, no unsafe arbitrary scripts, compatible with the current storefront rendering. Do not implement a different engine without evaluating the existing one; document what is supported, what needs improvement, what needs new architecture.

### PHASE 9 — TECHNICAL IMPLEMENTATION
After architecture and design direction are established, implement approved improvements. Admin: Blade + Tailwind + jQuery where used; storefront: Next.js; other portals keep their architecture unless a migration is approved. Support Arabic and English. Preserve business logic, DB relationships, API contracts, role/permission behavior. No unnecessary frameworks or dependencies; do not rewrite working functionality to ease the redesign. Reuse components, create shared components where duplication exists, keep panel-specific functionality isolated, follow conventions, no breaking changes, accessibility, rendering performance. Separate UI refactoring from business logic; document any backend/DB/permission implications and risks before implementation; never silently change business rules.

### PHASE 10 — TESTING & QA
Test all panels, navigation links, important journeys, forms, tables, filters, search, dialogs, permissions, responsive behavior, Arabic RTL, English LTR, mobile apps, Page Builder, existing functionality. Check broken layouts, missing translations, spacing, inconsistent components, console errors, broken interactions, accessibility, performance regressions. (Project owner rule: verify in the browser — Claude in Chrome — rather than running Pest/PHPUnit; never modify tests to hide failures.) Document all failures and causes.

### PHASE 11 — EXECUTION STRATEGY
Incremental, controlled: 1 discovery → 2 current-state audit → 3 duplicate analysis → 4 information architecture → 5 consolidation proposal → 6 navigation redesign → 7 design direction exploration → 8 design system → 9 Figma high-fidelity designs → 10 ComfyUI assets → 11 Page Builder redesign → 12 frontend implementation → 13 mobile app improvements → 14 testing → 15 final documentation. At each stage save findings, document decisions, dependencies, risks, keep a progress checklist. Use separate agents for independent audits (Admin; Vendor + Travel Agency; Marketer + Supervisor + Delivery; Mobile apps; Page Builder; Design System + Figma) with one lead owning architecture and final decisions; never allow conflicting design systems.

### NON-NEGOTIABLE RULES
1 Never delete existing functionality without justification and approval. 2 Never merge modules without understanding business responsibilities. 3 Never assume all dashboards should look identical. 4 Unified design language with role-specific experiences. 5 Mobile apps remain minimal and purpose-driven. 6 No business-logic changes as part of visual refactoring without approval. 7 Do not overwrite or destroy existing Figma work. 8 No unnecessary visual assets. 9 Do not replace real UI with static images. 10 Do not sacrifice usability for aesthetics. 11 Do not sacrifice performance for effects. 12 Preserve Arabic RTL and English LTR. 13 Keep the system operational throughout. 14 Do not deploy, push or commit unless explicitly authorized. 15 Never perform destructive database operations. 16 Never assume a feature is unused because it is not immediately visible.

### FINAL DELIVERABLES
1 Current-state audit. 2 Module inventory. 3 Duplicate functionality analysis. 4 Proposed information architecture. 5 Consolidated navigation structure. 6 Panel-specific UX specs. 7 Mobile UX specs. 8 Complete Figma design system. 9 High-fidelity Figma designs for all panels. 10 Generated and optimized ComfyUI assets. 11 Improved Page Builder design and implementation. 12 Reusable frontend components. 13 Implemented UI improvements. 14 Testing report. 15 Technical implementation documentation. 16 Remaining issues and recommendations.
Master document: `docs/design-refactor/MASTER-PLAN.md`; progress tracker: `docs/design-refactor/PROGRESS.md`.
FIRST ACTION: start with discovery, not code — inspect the whole project, build the panel and module inventory, identify duplication and architectural problems, inspect the Page Builder, understand the Figma integration and ComfyUI availability, produce the initial audit and execution plan, then proceed in controlled phases.
Ultimate objective: transform Marketplace from a collection of separate dashboards into a cohesive, intelligent, modern, scalable enterprise marketplace ecosystem — consistent design language, simplified workflows, well-organized modules, excellent UX. Think like a principal product architect, not someone hired to change CSS.

## 4. CRITICAL: STRICT PRESERVATION MODE — overrides every other instruction

Primary responsibility: improve UI/UX and visual design while preserving 100% of existing functionality.

1. ABSOLUTELY NO DELETION of any feature, page/screen, module, menu item or navigation destination, form field, table column or action, button or interaction, permission, workflow, or functional component — even if it looks unnecessary, duplicated, outdated or poorly designed. Every feature must remain available and functional. Redundant/unused functionality: document it, do not remove it.
2. NO BUSINESS LOGIC MODIFICATIONS: do not modify business rules, calculations, pricing, commission or financial calculations, order processing, delivery workflows, booking workflows, vendor or marketer operations, user roles, permissions, authentication, authorization, database schemas or relationships, API contracts, backend services, integrations, validation rules, or data structures. Do not change the meaning or behavior of any feature; the backend must keep working exactly as before.
3. SAFE FEATURE CONSOLIDATION: you may reorganize and visually group related features (Delivery & Logistics, Finance, Orders & Fulfillment, Marketing, Content Management) only as organizational consolidation, not functional replacement. Mandatory: preserve every original page, route/destination, action, permission and access restriction, form/field/filter/column, workflow and business rule, and user-specific access; do not combine different workflows into one simplified workflow if that changes behavior; do not replace multiple features with one generic implementation; do not make features inaccessible because navigation changed. Grouped navigation must keep every original destination reachable. Combined screens must keep all original functionality with the same behavior and permissions; if risky, keep screens separate and only improve their visual organization. Before any consolidation create a mapping table: original feature, original route, original functionality, original permissions, new navigation location, proposed UI changes, preservation verification. Never implement a consolidation until no functionality loss is verified.
4. UI/UX CHANGES ALLOWED: redesign layouts, typography, colors, spacing, sidebars, navigation and grouping, dashboards, cards, data tables, forms (visually), filters/search UIs, responsive layouts, loading and empty states, visual hierarchy, reusable UI components, the Page Builder's visual interface, the Figma design system, ComfyUI assets, presentation of existing information — with all functionality and behavior intact.
5. PAGE BUILDER — PRESERVE THE EXISTING ENGINE: do not replace the engine without explicit approval, remove builder capabilities, change the saved page data structure, break templates, invalidate pages, change rendering behavior, remove components/blocks, break publishing workflows, or modify SEO behavior. Improve the editor interface, navigation, component presentation, properties panels and visual editing experience. New capabilities must be additive and backward-compatible; all existing pages must render exactly as before.
6. REQUIRED SAFETY WORKFLOW before code changes: inspect implementation, document functionality, identify files to modify, identify functional risks, create a preservation checklist, separate visual from functional changes. During implementation prefer CSS/presentation-layer changes; reuse endpoints, routes, components; preserve event handlers, form submissions, validation, permissions, API integrations. Do not refactor backend functionality to simplify the frontend.
7. BASELINE AND REGRESSION TESTING: understand each screen's behavior before modifying it; afterwards verify all original actions, routes, form submissions, table actions, filters, permissions, workflows, API request compatibility and Page Builder content. A screen is complete only when its original functionality is preserved, not when it looks better.
8. NO DESTRUCTIVE OPERATIONS without explicit authorization: deleting files or modules, deleting tables, dropping columns, changing schemas, removing migrations, destructive DB commands, replacing implementations wholesale, overwriting existing Figma files/designs, deploying, pushing, creating commits. Use backups/version-control checkpoints without modifying Git history.
9. UNCERTAINTY AND APPROVAL: if unsure a change preserves functionality — STOP, do not guess, simplify or remove; document the uncertainty and request approval for that change; continue with independent safe visual improvements.
10. SUCCESS: substantially improved professional design; cleaner, better organized navigation; logically grouped features; consistent reusable Figma design system; appropriate ComfyUI assets; better Page Builder experience; all features available; all business logic unchanged; all routes and integrations working; permissions unchanged; no data or functionality lost.

FINAL PRINCIPLE: CHANGE HOW THE PLATFORM LOOKS AND HOW USERS NAVIGATE IT. DO NOT CHANGE WHAT THE PLATFORM DOES. Preserve functionality first. Improve design second. Never sacrifice existing capabilities for visual simplicity.

## 5. Owner addition — design references per area (2026-12-02)

Use these live sites as **UX/layout references** for the matching parts of the redesign (study their structure, navigation, browsing patterns and interaction flow; do not copy their branding, logos, imagery, copy or code — Nawy keeps its own visual identity and design system):

| Area | Reference | What to learn from it |
|---|---|---|
| Marketers / influencers / celebrity stores (storefront marketer listing, marketer profile/store pages, celebrity entry) | https://www.boutiqaat.com/ar-sa/women/ | Celebrity/influencer-store browsing: store cards, influencer profile + their curated products, filters, Arabic-first layout |
| Classifieds (storefront classified home, category browse, listing cards, listing details, post-ad flow) | https://om.opensooq.com/en | Classified category tree navigation, listing cards and dense result lists, filters by category attributes, location, listing detail layout |
| Products with custom attributes (made-to-measure items such as abayas: size guide, measurements, custom attribute selection on the product page) | https://www.boksha.com/ar/pages/abaya-size-guide | Size-guide presentation (measurement tables, how-to-measure illustrations), choosing size/measurements on the product page before adding to cart |

For products with custom attributes: either design a dedicated presentation driven by the product's custom attributes (e.g. when a product has size/measurement custom attributes, show the size-guide experience inspired by the reference; other custom-attribute products get a generic attribute picker), or improve the current product page implementation (size chips, size-guide link, "Your measurements" card added in Dec 2026 — see docs/implementation/plans/M2-34-abaya-size-on-product-page.md). The owner allows choosing/mixing ("shuffle between them") — pick the approach that best fits the existing data model, document the decision, and keep everything additive (Strict Preservation Mode still applies: no change to how custom attributes are stored, validated, priced or sent to the cart).
