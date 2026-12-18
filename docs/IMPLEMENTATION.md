# APXTRACT: Implementation tracker

The single place to see what is built, what is in progress, and what is left. Update it in the same commit as the work.

**Status values:** `done` · `in progress` · `todo` · `blocked` (say on what) · `deferred` (moved to a later phase) · `won't`

**Rules**
- A requirement is `done` only when its acceptance criteria in [02-functional-requirements.md](02-functional-requirements.md) pass and a test covers it. Put the test file in Notes.
- Keep IDs stable. New work that has no FR gets a `T-` task ID in §3.
- Decisions that change the plan go in §1 first, then the planning documents.

Last updated: 18 Dec 2026

## Summary

| Phase | Weeks | Status | Done / total |
|---|---|---|---|
| P0 Foundation | 1–3 | in progress | 15 / 19 |
| P1 Trust shop-front | 4–7 | in progress | 4 / 8 |
| P2 Atlas and prices | 8–12 | in progress | Atlas content, district links, map, prices, quotes, demand, local prices and news built; feed and taxonomy admin open |
| P3 Marketplace | 13–18 | in progress | Listings, moderation, enquiries, browse built; KYC, scanning, payments open |
| P4 Network, orders, MVP gate | 19–24 | todo | 0 / 10 |
| P5 Money and delivery | 25–30 | todo | 0 / 5 |
| P6 Harden and launch | 31–34 | todo | 0 / 6 |

Totals above do not yet count the requirements added on 17 Dec 2026 (D-27).

## 1. Decisions log

| ID | Date | Decision | Effect | Docs updated |
|---|---|---|---|---|
| D-01 | 12 Dec 2026 | Server-rendered Livewire replaces the React SPA, for SEO and one language. | Stack v1.1 | yes |
| D-02 | 13 Dec 2026 | Versions brought current: Laravel 13, Livewire 4, Pest 5. Fortify for auth (no starter kit). | Stack v1.2 | yes |
| D-03 | 13 Dec 2026 | **No Filament.** Staff and admin use our own dashboard, built with APX UI and Livewire. | Remove Filament (T-10); admin screens become our work in every phase (T-11). FR-33, FR-43, FR-120–122 now include building their screens. | yes (04 v1.3) |
| D-04 | 13 Dec 2026 | **New visual direction** (replaces paper / ink / malachite / copper). Light mode: classic Bootstrap-era grey page with white panels. Dark mode: Tailwind-style neutral greys. No cream, beige or warm "AI" palette. | Tokens and fonts change once the home page design is approved (T-01, T-02). | **no:** after approval |
| D-06 | 13 Dec 2026 | **Home page design approved** (prototype v3). Layout, Archivo + IBM Plex Mono, panels, motion and lazy loading are accepted. **Default palette: Bootstrap 3 classic** (#337ab7 buttons and links, #f5f5f5 page, white panels, #222 bar; dark mode on Tailwind Gray). Final brand colours will be chosen later using the prototype's colour panel, so every colour stays a token. | T-02 uses the Bootstrap 3 palette as the starting tokens. T-05 tracks the final colour choice. | no |
| D-05 | 13 Dec 2026 | **Motion and performance rules.** Use GSAP for animation. Lazy-load anything below the fold with IntersectionObserver (images, 3D, charts, heavy scripts). Ping on primary CTAs; shake invalid form fields. Respect `prefers-reduced-motion`. | Performance budget and motion guidelines (T-03, T-04) | **no:** after approval |
| D-07 | 14 Dec 2026 | **Super admin role.** Passes every check (`Gate::before`), can't be edited or deleted, and is the only role that manages admins and roles. Keep at least two people in it. | New `SuperAdmin` role; roles screen read-only for everyone else | no |
| D-08 | 14 Dec 2026 | **Staff and admin accounts by invitation only.** Public sign-ups become Client. Invitations expire after 7 days, links work once, and only a super admin can invite or promote an admin. | Invitations table and flow (T-14) | no |
| D-09 | 14 Dec 2026 | **Permissions are `resource.ability` with a scope of own or all.** Abilities: browse, view, create, update, delete, restore, forceDelete, export; plus specials (`listings.moderate`, `kyc.decide`, `prices.override`, `users.invite`, `users.inviteAdmin`, `users.impersonate`, `users.suspend`). Code checks permissions, never role names. | Replaces the current `App\Enums\Permission` (T-13); policies check scope | yes (04 v1.3) |
| D-10 | 14 Dec 2026 | **Soft deletes with a trash.** Deleted records go to a Trash page for 30 days, then are purged by a scheduled job. Restore needs `restore`; deleting forever early needs `forceDelete` (super admin by default). | `SoftDeletes` on user-facing models; Trash component (T-15) | no |
| D-11 | 14 Dec 2026 | **One dashboard for every user** at `/dashboard`. The menu and screens follow permissions: staff see queues, clients and listers see only their own records. No separate `/admin` area. Amends D-03 and T-10's note. | T-10, T-11 | yes (04 v1.3) |
| D-12 | 14 Dec 2026 | **A listing can belong to a person or a firm.** `owner_id` is always the person; `organisation_id` is set when they list on a firm's behalf. | `listings` schema (P3) | yes (05) |
| D-13 | 14 Dec 2026 | **District splits: create the new district and relink.** When Uganda creates a district, staff add it, move its counties under it, and relink every record that sat in the old district's area. | Seeder never overwrites rows (staff moves survive); relink tool with the districts admin (FR-120) | yes (05) |
| D-14 | 14 Dec 2026 | **Full administrative tree, seeded.** District > county > sub-county > parish > village, from `kusaasira/uganda-geo` (MIT, data from the passport portal), seeded idempotently by package id. Records link to the finest unit known. | `UgandaLocationsSeeder`; answers ERD question on localities | yes (05) |
| D-15 | 14 Dec 2026 | **Every area gets its own page now, on sample content.** Atlas, mineral profiles, prices, districts, marketplace, listings, services, experts, specimens, booking, about and legal pages replace home-page anchors. Sample content (`HomeContent`) is labelled on each page and replaced module by module. Districts and their units are real data. | T-24; FR-02, FR-04 | no |
| D-16 | 14 Dec 2026 | **Privacy baseline: GDPR and Uganda DPPA 2019.** Only strictly necessary cookies, so no consent banner; any analytics or third-party embed needs consent first. Self-service account deletion is a hard erasure (an exception to D-10 trash): consultations are anonymised, the audit row keeps only the old id. Retention: consultations anonymised after 24 months, audit IP and browser cleared after 90 days, unverified accounts deleted after 30 days (`config/privacy.php`, daily `apx:prune-personal-data`). | T-25, T-32; [06-privacy.md](06-privacy.md) | yes (06) |
| D-17 | 14 Dec 2026 | **Cookie banner, ready for optional cookies.** Amends D-16 ("no banner"). Necessary cookies always run; analytics and marketing are opt-in, unticked, with reject as prominent as accept; choice kept 180 days in `apx_consent`; reopened from the footer. Optional scripts are gated server-side and as inert templates the banner activates. | `CookieConsent`, `consent.js`, `x-apx.cookie-banner`; `/cookies` updated | yes (06) |
| D-18 | 14 Dec 2026 | **Sign in with Google or X** (Laravel Socialite). New accounts are Client (D-08). A provider-verified email links to an existing account; an unverified match is refused. Staff (anyone with `access admin panel`) cannot use provider sign-in. Only the provider id and email are stored, no tokens. Provider-only users can set a password later. Password forms use one field with a show toggle (no confirmation field). Auth screens are a focused split screen with a specimen from the atlas. | `SocialAuthController`, `social_accounts`, `x-apx.auth-shell`, `x-ui.password-input`; privacy notice and record updated | yes (06) |
| D-19 | 14 Dec 2026 | **How grants are stored.** `resource.ability` is the all-records grant and `resource.ability.own` the own-records grant, both as Spatie permissions; `User::grant()` returns All, Own or none. A built-in role gets its default grants only when first created; after that the roles screen is the source of truth, a permission new in a release goes to the roles whose defaults include it, and `apx:roles:reset` restores defaults. `team.member` marks staff (team queues, password sign-in only). | `App\Enums\{Resource,Ability,Scope,Permission}`, `RoleGrants` | yes (04) |
| D-20 | 14 Dec 2026 | **Account actions by staff.** Suspending signs the person out everywhere and blocks sign-in (password and Google/X). Moving a user to the trash is a soft delete; the email stays taken until the trash is emptied. Role requests (FR-111) are decided with `roleRequests.decide` (Staff and Admin), with a reason when rejecting. | `UserAdmin`, `TrackAccountState` | no |
| D-21 | 14 Dec 2026 | **Marketplace rules.** A listing is draft → in review → live, or rejected (with a reason) → edited → in review again; a live listing can be taken down (with a reason) or withdrawn to draft by its owner, and is edited only as a draft. A moderator never decides on their own listing. Photos and video are public files; PDF reports sit on the private disk and download through a controller; a sensitive report needs a signed-in visitor who accepts the terms, and each such download is audited. A guest's enquiry reaches the seller only after the guest confirms their email; unconfirmed enquiries are deleted after 30 days. Sample listings show until the first real one is approved. KYC (FR-112) will gate submitting, not drafting. | FR-40 to FR-45; 06-privacy rows for listings and enquiries | no |
| D-22 | 17 Dec 2026 | **CMS text is Markdown with a toolbar and preview**, not a WYSIWYG editor. Raw HTML is escaped and unsafe links dropped; live values (retention periods, cookie names) are `{placeholders}`, and `{cards}`, `{steps}` and `{checks}` lay out a list. Edits to a live page are saved as a draft; publishing needs `pages.publish` (Admin). Site and legal pages have fixed addresses and cannot be unpublished or deleted; Help articles can, and go to the trash. | FR-122, FR-03, FR-04 | no |
| D-23 | 17 Dec 2026 | **KYC is offered at sign-up and can be skipped.** Without it nobody can offer services or publish a listing or profile; browsing, enquiring, booking and drafts stay open. Extends D-21. | FR-112 rewritten; DPIA and retention before building | yes (02, 05, 06) |
| D-24 | 17 Dec 2026 | **One dashboard for all, by roles and permissions** (confirms D-11 against the owner's suggestion of three). New built-in roles: KYC officer, Finance officer, Equipment supplier. KYC decisions move from Staff moderator to KYC officer. | T-41 | yes (02) |
| D-25 | 17 Dec 2026 | **Prices come from an API in real time** where a provider covers the mineral; the others stay manual. Provider not chosen: Metals-API recommended for a trial, subject to LME display rights. | FR-34; unblocks FR-30 once chosen | yes (02, 05, 08) |
| D-26 | 17 Dec 2026 | **Commission is configured by admins** within 5–10%: rate, who bears it, when it is due, refunds and how money is collected. Services only; FR-82 stands. | FR-83, FR-84; FR-80 widened | yes (02, 05, 06) |
| D-27 | 17 Dec 2026 | **Owner feedback is planned before it is built.** Review and build order in [08-owner-feedback.md](08-owner-feedback.md), awaiting review. | New FRs and T-40 to T-41 | yes (02, 03, 05, 06, 08) |
| D-28 | 18 Dec 2026 | **Atlas map on OpenStreetMap tiles, behind consent.** Leaflet is bundled with the app; only the map images come from `tile.openstreetmap.org`, which receives the visitor's IP address. A new optional consent category, Maps, must be on first: the map shows an explanation and a "Show the map" button that switches on only that category. District centres come from OpenStreetMap boundaries (ODbL). Consent version goes to 2, so everyone is asked again. OSM's tile policy suits light use: move to a paid or self-hosted tile service if traffic grows. | FR-23; cookies page and privacy notice name the OpenStreetMap Foundation | yes (05, 06) |
| D-29 | 18 Dec 2026 | **P2P exchange brief planned before it is built** (as D-27). Review, proposed requirements and build order in [09-p2p-exchange.md](09-p2p-exchange.md). Proposes paying for minerals, tailings and equipment through a licensed partner (would change FR-82), commission by trade type (FR-83, D-26), "Payments" instead of a wallet holding money, and order chat by polling first. **Awaiting the owner's review**; nothing built | Step A (offers, orders, chat, ratings without payment) can start once approved | yes (00, 02, 09) |
| D-30 | 18 Dec 2026 | **Exchange order records kept for good** (owner decision). Orders, their proposals, chat messages, files and ratings are never deleted: they are the trail and audit record of each trade. Erasing an account cancels its open orders and removes the account, but its messages, files and ratings stay; each message records whether the buyer, seller or staff wrote it. Counsel to confirm the lawful basis for keeping chats without limit and the wording that tells users (open item in [06-privacy.md](06-privacy.md)) |
| D-31 | 18 Dec 2026 | **Banks and cards only, no mobile money** (owner decision). Payment methods are bank transfer, card and letter of credit; mobile money is taken out of the list and off every offer, and is not asked of a payment partner. Until a partner holds payments (FR-85), exchange orders use recorded payment (FR-86): the buyer pays the seller directly and records it with proof, the seller confirms the money arrived before handover. Amends FR-80 | FR-80, FR-85, FR-86 |
| D-32 | 18 Dec 2026 | **Profiles: staff review until KYC; hire is a request for now** (proposed). One `profiles` table holds both professional and company profiles, each owned by a user account (at most one of each kind); company members link two profiles. FR-50 says publishing needs KYC (FR-112), which is not built, so for now a profile is listed only after staff approve it (Dashboard → Profile review), as listings are. Edits to a live profile stay live and come back to the review queue. When KYC opens, publishing will also need a verified identity. Since 19 Dec 2026 hiring needs an account and opens a service order (FR-70) for the profile's owner to accept; questions stay enquiries. Until the first profile is live, the experts page, home and district pages keep showing the four sample profiles, marked as samples |
| D-33 | 19 Dec 2026 | **Service orders have their own table** (proposed). The data model planned one `orders` table with a type. Exchange trades (FR-73) and service work (FR-70) have different parties, steps and money, so service work is in `service_orders` (reference `SRV-…`) with a timeline (`service_order_events`: steps, messages, deliveries with files, revision requests) and `reviews`. In the dashboard, exchange orders are now "Exchange orders" ("My trades") and service work "Service orders". Prices are agreed on the order when work is accepted; paying through the platform waits for FR-80 |
| D-34 | 19 Dec 2026 | **KYC built, switched off until the DPIA** (proposed). Settings → Identity checks has two switches, both off: "Ask people to verify" and "Require a verified identity to publish". Files are encrypted with the app key before they reach the private disk, opened only by people with `kyc.view` through an audited link that is never cached. Staff moderators lose KYC (D-24): the new KYC officer role decides, by eye. Turn on after T-32 (DPIA, retention agreed with counsel) |

## 2. Phase 0: Foundation

| ID | Item | Status | Notes |
|---|---|---|---|
| P0-01 | Laravel 13 + Livewire 4 + Tailwind v4 app | done | Commit cb4b7e2 |
| P0-02 | MySQL (`apx_db`), Redis cache, sessions and queues | done | `.env`; migrations and seed run |
| P0-03 | Meilisearch + Scout configured | done | Driver set; no models indexed yet |
| P0-04 | Session auth: register, verify email, log in, log out, reset password | done | `tests/Feature/Auth/AuthenticationTest.php` |
| P0-05 | Roles and permissions (FRD §2), idempotent seeder, `apx:make-admin` | done | `tests/Feature/RolesSeederTest.php` |
| P0-06 | APX UI v0 components + `/styleguide` | done | `tests/Feature/Ui/ComponentsTest.php`; restyle under D-04 |
| P0-07 | Layout with SEO slots (title, description, canonical, OG, noindex off-production) | done | `tests/Feature/PublicPagesTest.php` |
| P0-08 | Horizon installed, Admin-only | done | `tests/Feature/AdminAccessTest.php` |
| P0-09 | Pest suite, Pint, architecture tests | done | 207 tests |
| P0-10 | Git repository on GitHub (SSH remote) | done | |
| P0-11 | Tracker file (this document) | done | |
| P0-12 | Design direction approved from home page artifact | done | D-06 |
| P0-13 | Audit log table and writer (NFR-06) | done | `App\Support\Auditor`, append-only `AuditLog`. `tests/Feature/AuditLogTest.php` |
| P0-14 | Empty taxonomy tables (mineral groups, districts, listing types) | done | Groups and types seeded by `TaxonomySeeder`. Districts to villages seeded by `UgandaLocationsSeeder` (D-14): 135 / 303 / 2,120 / 10,365 / 71,250. `tests/Feature/TaxonomyTest.php`, `UgandaLocationsSeederTest.php` |
| P0-15 | ERD v0 from FRD §5 | done | [05-data-model.md](05-data-model.md); open questions answered by D-12 to D-14 |
| P0-16 | S3-compatible storage with a dummy upload | todo | Provider not chosen yet; pick with P0-18 hosting |
| P0-17 | CI on GitHub Actions: Pint, Pest, `npm run build`, Playwright smoke | done | `.github/workflows/ci.yml`: Pint, Pest, build plus a check that `public/build` matches, Playwright smoke with axe (WCAG 2.2 AA) on public pages in light and dark and on the dashboard, Lighthouse CI budgets (`lighthouserc.json`). **No run has started yet:** GitHub refuses the jobs because the account is locked over billing (16 Dec 2026). The jobs were reproduced locally in a fresh clone: Pint, Pest, the build check and the smoke test pass (Lighthouse not run). The build no longer scans `storage/framework/views`, which made `public/build` differ between machines |
| P0-18 | Staging server (VPS) and measured latency to Kampala | in progress | Hosting on Hostinger. `deploy.sh`: zero-downtime releases with shared `.env` and storage, migrate, cache, atomic switch, health check with automatic rollback, `rollback`, cron lines ([07-deployment.md](07-deployment.md)). Tested locally; first Hostinger deploy and latency measurement still to do |
| P0-19 | Content spreadsheet template for minerals and services | todo | Content track, with the geologist |

## 3. Cross-cutting tasks

| ID | Task | Phase | Status | Notes |
|---|---|---|---|---|
| T-01 | Home page design artifact; agree the visual direction | P0 | done | v1: https://claude.ai/artifact/EeZKjGK36txdxDUuc4JnyS (source `docs/prototypes/home/`) |
| T-02 | Replace tokens and fonts in `resources/css/app.css`; restyle APX UI; add dark mode | P0 | done | Bootstrap 3 palette as `light-dark()` tokens; `data-theme` override; self-hosted Archivo + IBM Plex Mono. Button variants now primary / default / ghost / destructive / inverse / link |
| T-05 | Choose final brand colours with the prototype's colour panel | P1 | todo | Swap token values only; no component changes |
| T-03 | Motion system: GSAP setup, shared easings, reveal-on-scroll, CTA ping, field shake, reduced-motion | P0 | done | `resources/js/motion.js` (GSAP loaded at idle, only if the page has `data-reveal`/`data-count`), `shake.js` (shakes any field that gets `aria-invalid`), `<x-ui.button ping>` |
| T-04 | Performance budget and checks: LCP < 2.5 s on slow 4G, lazy-loading rules, Lighthouse in CI | P0 | in progress | Lighthouse CI asserts performance ≥ 0.9, accessibility ≥ 0.95, LCP < 2.5 s, CLS < 0.1 on desktop. Slow-4G mobile budget still to add once staging exists (P0-18) |
| T-10 | Remove Filament (package, provider, `/admin` panel, tests) | P0 | done | Package, provider, published assets and `FilamentUser` removed; `/admin` now 404s (test). `access admin panel` permission kept for `/styleguide` until T-13 |
| T-11 | Dashboard shell: layout, sidebar, breadcrumbs, permission-driven menu, home | P1 | done | `/dashboard`, `layouts/dashboard`, `App\Support\Dashboard\Menu`: dark side menu that follows permissions, groups that collapse, icon-only rail (Ctrl B), phone drawer, account menu. Matches prototype v2 (`docs/prototypes/admin`): "Search or jump to…" palette (Ctrl K, `Livewire\Dashboard\Palette`: pages, actions and records the user may view), notifications bell with the waiting queues, breadcrumbs with a back link on phones and a menu of the other pages in a group. Screens not built yet sit under "Coming later" with their phase. Overview (`App\Support\Dashboard\Overview`): a headline with what waits and what is past target, a tile per queue with the oldest item against its target, a 14-day chart of work in and out (from the audit log, with a table view) and recent activity; clients and listers get their own tiles and account activity. Sign-in now lands here |
| T-13 | Permission scheme `resource.ability` + own/all scope, SuperAdmin role, roles matrix screen | P1 | done | D-19. `Resource` × `Ability` enums, `.own` grants, special permissions in `Permission`, super admin via `Gate::before`, roles matrix at `/dashboard/roles` (super admins edit, others read). `apx:roles:reset`; `apx:make-admin --super` |
| T-14 | Invitations: invite, resend, revoke, accept (sets password) | P1 | done | `/dashboard/invitations`; accept at `/invitations/{token}`. Hashed tokens, 7-day links that work once, resend issues a new link, revoke, audit. Admin-level roles need `users.inviteAdmin`. Deleted 90 days after they close |
| T-15 | APX UI data components: datatable (views, filters, sort, columns, resize, bulk, export, pagination; list mode on phones), searchable select, context menu, quick view drawer, trash | P1 | done | `WithDataTable` (search, sort, page size in the URL; CSV export with formula-injection guard), `x-ui.table`, `th`, `search`, `empty`, `pager`, `menu`, `menu-item`, `drawer`, `modal`, button `ghost-danger`; on `/styleguide`. Saved views, column resize and bulk actions are not built yet. Since 15 Dec 2026 every list uses `x-ui.data-table` as in prototype v2: view tabs with counts and a link to the trash, a filter panel with a count per option (`dt-facet`, `dt-option`), active-filter chips, a column chooser and row height remembered per list on the device, refresh, selection across pages with bulk actions (export, trash, revoke, restore), and a numbered pager (`WithDataTable::\$selected`, `facet()`, `filtersChanged()`). Moderation is a split view: queue and listing side by side, automatic flags (contact details, unverified email, missing items), a checklist, preset reasons, and J/K/A/C keys. Also as in the prototype: a right-click menu (`x-ui.context-menu`: a row's actions on a row, the list's page menu elsewhere, general actions on other pages; long-press on phones; Shift keeps the browser menu), row keys (↑ ↓ J K move, Space or X select, Enter quick view, O open, E edit, Del delete, menu key or Shift F10), double-click for quick view, shift-click ranges, "Select all that match" (up to 1,000), heading menus (sort, filter by, hide column), saved views as tabs on the device, quick views that step with J and K on every list, toasts with Undo for two minutes after a move to the trash (`x-ui.toast`, `WithDataTable::toast()`), bulk actions per list (approve listings, change roles, assign consultations, restore, delete forever after typing "delete"), row lists and a bottom selection bar on phones, and an error summary with "Unsaved changes" on the listing form. Since 15 Dec 2026, users, listings and consultations also have record pages (`x-ui.record`, on `/styleguide`) at `/dashboard/users/{id}`, `/dashboard/listings/{id}` and `/dashboard/consultations/{id}`. Each page has the heading with labels and actions, a More menu (also opened by right-click; E and Del work), previous and next in the list (K and J, "3 of 12"), tabs in the URL limited to what the person may see (Overview, Activity from the audit log, Listings, Consultations, Enquiries), and a side column (roles, seller or client, record dates). The listing form moved to `/dashboard/listings/{id}/edit`. The palette, notifications, moderation and the "Open page" (O) row item lead to record pages. Changing roles and working a consultation are shared with the lists (`EditsUserRoles`, `WorksOnConsultations`). Export opens a dialog as in the prototype: rows (selected, all that match, this page), columns (visible on this device, or all) and format (CSV, or Excel through `App\Support\Xlsx`, which writes text cells only), with a preview; up to 50,000 rows, each export audited as `export.created` (`WithDataTable::openExport()`, lists declare `exportColumns()`). Columns resize by dragging the edge of a heading (double-click resets) or from the heading menu (wider, narrower, reset); widths are remembered per list on the device. Lists sort by up to three columns: shift-click a heading to add it, again to flip it, a third time to take it out, or use "Add to sort" and "Remove from sort" in the heading menu; numbers on the headings show the order, and the extra columns are in the URL (`then`, `WithDataTable::sortList()`). Columns reorder from the Columns menu (drag, arrows, or Alt ↑ ↓); the order is remembered per list on the device and applied in the browser around each Livewire update, so the server's HTML stays in one order. Exports of more than 5,000 matching rows (`config/exports.php`) run in the background: `App\Jobs\RunExport` rebuilds the list from its saved state as the person who asked (re-checking their export permission), writes the file to the private disk, and emails them; "My exports" (account menu, `/dashboard/exports`) and the bell list it, and only they can download it until it expires after 7 days (`model:prune`). Downloads are audited (`export.downloaded`). The sidebar scrollbar is thin and shows only on hover or focus (`apx-hover-scrollbar`). |
| T-16 | Platform settings (dashboard → Settings) | P1 | done | 15 Dec 2026. `settings` table, `App\Support\Settings\Catalogue` lists every setting with its type, default, rules and group; `setting('group.key')` reads them (one cached query); values with a config twin (`app.name`, `exports.*`, `privacy.*`, `mail.from.name`) are applied at boot. Groups and permissions: General (`settings.general`), Branding (`settings.branding`: logo, dark logo, site icon in PNG sizes, action colours with automatic text colour, text/heading/figure typefaces, self-hosted and loaded only when chosen), Numbers, money and dates (`settings.formats`: separators, currencies offered, currency display, date and time format, display timezone, phone country), Notifications, Uploads, Exports (limits, keep days, Excel heading, date in file names), Trash and data retention (`settings.retention`, super admin only by default). `settings.view` reads all. Every change is audited with old and new values; each group can be restored to defaults. `SettingsTest.php` |
| T-17 | Number, money and phone inputs; avatars | P1 | done | 15 Dec 2026. `x-ui.number-input` / `x-ui.money-input` (separators from Settings while typing, plain number to Livewire, currency decimals), `x-ui.phone-input` (searchable country list with SVG flags, as-you-type formatting and checks with libphonenumber-js, E.164 to Livewire; server `phone` rule from propaganistas/laravel-phone), `x-ui.avatar` and profile photos on Your account (square crop, WebP). On `/styleguide` |
| T-12 | Admin: users, roles and role-request approval | P1 | done | `/dashboard/users` (search, role and status filters, quick view, change roles, suspend, trash, export) and `/dashboard/role-requests` (FR-111). Clients request a role from the dashboard. Nobody acts on their own account; only super admins act on admins |
| T-20 | Mineral photography and 3D scans (or licensed models) for flagship minerals | P2 | todo | Content track; record licence per asset |
| T-21 | Catalogue 2D/3D viewer (three.js or `<model-viewer>`, lazy-loaded) | P2 | todo | Extends FR-20, FR-21. The viewer (`x-ui.model-viewer`) and the upload check (`GlbFile`) exist since 15 Dec 2026 for listings; minerals need the Atlas content screen first |
| T-22 | Bring Meilisearch search forward to P2 | P2 | todo | Proposal; FR-131 Should → Must if agreed |
| T-23 | Bring location data up to date: districts created after the package data (Kassanda, 2019, and others), relinking their counties (D-13); fill `region` and centroids for each district | P2 | done | `apx:locations:reconcile` (also run by `db:seed`): sets the region of every district, retires 7 counties the package lists twice and relinks to the copy in the new district, creates Terego from Arua (D-13), and fills empty district centres from `database/data/uganda-district-centres.php` (OpenStreetMap, ODbL, centre of each district's boundary box; a corrected point is never overwritten). Existing installs get them from migration `2026_12_18_150000_fill_district_centres`. Data in `database/data/uganda-location-changes.php`; verify regions against UBOS |
| T-30 | Payment provider merchant onboarding (company KYC) | P3 | todo | Start early; takes weeks |
| T-31 | Legal: marketplace terms, privacy notice, disclaimers | P1 | in progress | Drafts live at `/privacy`, `/cookies`, `/terms`, marked for counsel review. Marketplace terms before P3. Freeze in week 32 |
| T-24 | Public page shells on sample content (D-15) | P1 | done | `App\Http\Controllers\Site\*`, `pages/{atlas,districts,marketplace,services,legal}`. `tests/Feature/SitePagesTest.php` |
| T-25 | Privacy features: download my data, delete my account, retention command, collection notices, cookie banner | P1 | done | `App\Support\PersonalData`, `Livewire\Account\*`, `apx:prune-personal-data`, `App\Support\CookieConsent`. `tests/Feature/PrivacyTest.php`, `CookieConsentTest.php` |
| T-32 | Data protection admin: register with Uganda's PDPO, set up privacy@ mailbox and a DPO contact, processor agreements once hosting, storage and email are chosen, DPIA before KYC (P3) | P1 | todo | Open actions in [06-privacy.md](06-privacy.md) §8 |
| T-33 | When the D-10 trash is built: emptying a user from the trash must also erase their personal data like self-deletion | P1 | done | `/dashboard/trash` (D-10): users and consultations; restore, or delete forever (users are erased like self-deletion). The daily prune erases anything trashed 30+ days ago |
| T-40 | Owner's wording: ASM "reliable markets", policy advisory audience, traceability as advice, "Book a consultation" everywhere. Existing databases change by a data migration that skips text staff have edited | P1 | done | `2026_12_17_191000_apply_owner_wording`. Two policy activities are left as they were until the owner answers ([08](08-owner-feedback.md) §4). `ServicesTest.php` |
| T-41 | Roles KYC officer, Finance officer and Equipment supplier, with permissions for opening KYC documents, commission, payouts, disputes, expert checks, mines and news. Existing installs: take `kyc.decide` from Staff moderator without undoing other role edits (D-19) | P3 | done | 19 Dec 2026. Roles KYC officer, Finance officer (exchange and service orders, disputes, audit) and Equipment supplier (lists like a lister; requestable). Migration `2026_12_19_110000` takes KYC from Staff moderator on existing installs, nothing else |

## 4. Functional requirements

### MOD-01 Public site

| ID | Requirement | Priority | Phase | Status | Notes |
|---|---|---|---|---|---|
| FR-01 | Marketing home | Must | P1 | in progress | Approved design built in Blade (`pages/home`, `components/apx/*`, content in `App\Support\HomeContent`). Prices, listings and experts are labelled samples until their modules exist |
| FR-02 | Global navigation and search entry | Must | P1 | done | Header and footer link to real pages with current-section state (D-15). 19 Dec 2026: a search field in the header (an icon on smaller screens) goes to `/search` with type filters in the URL (FR-131) |
| FR-03 | About and Help Center | Must | P1–P4 | in progress | About and `/help` (topics, article pages) served from Dashboard → Pages; staff edit without a deploy. 11 articles seeded: 9 published (accounts, consultations, listing, enquiries); KYC and payments articles wait unpublished until those modules open. Copy is a first draft to review before launch. `PagesTest.php` |
| FR-04 | Footer legal and standards | Should | P1 | done | Privacy, cookies, terms and `/standards` (OECD DDG, ICGLR, CRAFT, planetGOLD, national law) in the footer, all CMS pages. Legal notices keep the "Draft for legal review" banner until it is unticked (T-31). `PagesTest.php` |

### MOD-02 Services catalogue

| ID | Requirement | Priority | Phase | Status | Notes |
|---|---|---|---|---|---|
| FR-10 | Two service families | Must | P1 | done | `services` table, edited in Dashboard → Services (`services.*` permissions: Admin all, Staff browse/view/edit). `/services` shows both families; `/services/core` and `/services/governance` are the family pages. Starting catalogue (`ServicesSeeder`, run by the migration): offering names from the mock-up; summaries, activities, standards and packages are a first draft for the geologist and governance lead to check. Project management and expert sourcing keep their own landing pages (FR-90, FR-100); the old sample addresses redirect. `ServicesTest.php`, `SitePagesTest.php` |
| FR-11 | Offering detail | Must | P1 | done | Description, ordered activities, related minerals (published ones, linked to the atlas), related standards, booking form preselecting the offering's consultation type (source `service:{slug}`). Staff add, remove and reorder activities, and reorder offerings in a family. "Start an order" waits for orders (FR-70). `ServicesTest.php` |
| FR-12 | Packages and custom offers | Should | P1 | done | Packages: name, scope bullets, indicative duration, price from or "Quote"; "Ask about this package" names it in the booking form, and since 19 Dec 2026 "Order this package" opens a service order (FR-70). Custom work: Dashboard → Service orders → New order, quoted by the team on the order |
| FR-13 | Services from providers | Should | P4 | todo | Proposed priority. Needs FR-112 |
| FR-14 | Service categories (16) | Should | P4 | done | 18 Dec 2026. The `service-categories` dropdown list (Settings → Dropdown lists); each offering picks one in Dashboard → Services. /services shows only categories with a published offering, in the list's order, with jump links; offerings without a category, or whose category is hidden, come last under "Other services". The two families and their pages stay. Policy advisory is filed under Regulatory and legal for now. `ServicesTest.php` |

### MOD-03 Mineral atlas

| ID | Requirement | Priority | Phase | Status | Notes |
|---|---|---|---|---|---|
| FR-20 | Atlas index | Must | P2 | in progress | 18 Dec 2026. Minerals from the database (Dashboard → Atlas content), group tabs, price and 30-day trend, and a district filter (`?district=`, only districts with a mineral are offered; a plain GET form that works before scripts). 14 of the 33 inventory commodities are loaded; the rest wait for the content spreadsheet (P0-19). `DistrictLinksTest.php` |
| FR-21 | Mineral profile | Must | P2 | in progress | 18 Dec 2026. Uses, linked districts, stated resource with source, exploration-required wording, global price, demand, local prices, related services, and approved listings tagged with the mineral (samples until the first listing is approved). Experts are samples until FR-50; the source field is not yet required |
| FR-22 | District pages | Should | P2 | done | 18 Dec 2026. `mineral_district` links minerals to canonical districts; the old list of names was converted by migration (a name matching no district is logged and dropped; "Kassanda" maps to the table's "Kasanda"). Staff tick districts in Dashboard → Atlas content (audited by name). District pages list linked minerals, approved listings located there, counties and sub-counties. The seeder links inventory districts only to minerals staff have never edited. Experts wait for FR-50. `DistrictLinksTest.php` |
| FR-23 | Map of occurrences | Should | P2 | done | 18 Dec 2026. D-28. `x-apx.district-map` on the atlas and each mineral page: a marker per district at its approximate centre, sized by the minerals recorded there, with a popup linking the district and minerals; with a district filter, that district is zoomed and opened. Leaflet (`resources/js/district-map.js`, its own chunk) loads only once maps are allowed and the map nears the viewport. A list under the map carries the same links for keyboards, screen readers and visitors who keep maps off. Labelled "approximate centres, not deposit locations". `AtlasMapTest.php` |
| FR-24 | DGSM geological map | Should | P4 | blocked | Proposed priority. Blocked on DGSM data and permission |
| FR-25 | Cadastre link | Should | P1 | blocked | Proposed priority. Blocked on the official address |

### MOD-04 Prices and demand

| ID | Requirement | Priority | Phase | Status | Notes |
|---|---|---|---|---|---|
| FR-30 | Price snapshot store | Must | P2 | in progress | `prices` table: one entry per mineral per day with unit, basis, source; pages read MySQL through the atlas cache; history kept (no pruning). Entered in Dashboard → Prices. **Blocked:** the scheduled feed job and per-commodity last success / last error wait for a licensed feed. `PricesListsTest.php`, `PriceQuotesTest.php` |
| FR-31 | Price display | Must | P2 | done | Value, unit, basis, source and date everywhere a price shows (`HomeContent::priceNote`); “Out of date” flag (`x-apx.price-flag`) after Settings → Prices → `prices.stale_hours` (default 24 h after the day ends), resolved on each read. `PriceQuotesTest.php` |
| FR-32 | Demand figures | Should | P2 | done | `minerals.demand_*`, edited on Dashboard → Prices (`minerals.update`); figure, unit, year and source all required; atlas page card “Reported global demand … Not a live figure.” `PriceQuotesTest.php` |
| FR-33 | Admin price override | Must | P2 | done | `price_quotes`: manual quote with reason and end date (at most `prices.quote_max_days`, default 14), `prices.override`; replaces the shown price and hides the 30-day change until it expires or is ended; audited `price.quoted` / `price.quote_ended`. `PriceQuotesTest.php` |
| FR-34 | Automatic price feed | Must | P2 | blocked | Proposed priority. D-25. Blocked on provider choice and LME display rights |
| FR-35 | Local buying prices | Should | P2 | done | 18 Dec 2026. `local_prices`, entered under Dashboard → Prices (same permissions as prices) with district, optional place, currency, unit, date and a required source; corrections and removals are audited. The atlas page shows a separate "Local buying prices" card: the latest entry per place in the last 12 months, at most six, each labelled "Local buying price". Never in the global price, its chart or the ticker. `LocalPricesTest.php` |

### MOD-05 Marketplace

| ID | Requirement | Priority | Phase | Status | Notes |
|---|---|---|---|---|---|
| FR-40 | Listing types and intent | Must | P3 | done | Types from `listing_types`; intents in `listing_intents`; type-specific fields in `Listing::FIELDS` (JSON `specs`) |
| FR-41 | Create and edit listing | Must | P3 | done | `Livewire\Dashboard\ListingForm`: drafts, checklist, submit; owners edit drafts and rejected listings (D-21). KYC gate waits for FR-112. Photos go through `x-ui.image-upload` (crop, rotate, flip, zoom, brightness, contrast, saturation, size; Cropper.js, lazy-loaded) and are stored as optimised WebP with no camera metadata (`App\Support\WebpImage`: upright, at most 2,400 px, quality 82). Media URLs are relative to the site (`/storage/…`), so they work on any host or port; `getFullUrl()` where an absolute URL is needed. A listing can carry one 3D model: a .glb (binary glTF 2.0) up to 25 MB, checked by `App\Support\GlbFile` (a real glTF 2.0 file, everything inside it, no Draco or meshopt compression, only extensions three.js reads on its own), shown with `x-ui.model-viewer` (three.js and the model download only on "View in 3D") on the public page, the record page, the form and moderation |
| FR-42 | Media and documents | Must | P3 | in progress | Images (JPEG/PNG/WebP; minimum size, file size and count from Settings → Uploads, default ≥ 640 × 480, 10 MB, 12 max; webp card + large), MP4 and PDF limits from Settings (default 50 MB and 20 MB) on the private disk, sensitive click-through. Virus scanning (NFR-05) and caps in Help still open |
| FR-43 | Moderation | Must | P3 | done | `/dashboard/moderation`: queue oldest first, approve, ask for changes, take down; owner emailed; audited |
| FR-44 | Enquire on a listing | Must | P3 | done | `Livewire\Marketplace\Enquire`: throttled, honeypot; guests confirm by email; seller emailed; enquiries on the listing's dashboard page. Phone verification not built |
| FR-45 | Listing search and filters | Must | P3 | done | `Livewire\Marketplace\Browse`: keyword, type, intent, mineral, district, has report or video; AND, in the URL |
| FR-46 | Vetting levels | Should | P3 | todo | Proposed priority.  |
| FR-47 | Mines register | Should | P4 | todo | Proposed priority.  |
| FR-48 | Offer trading terms | Should | P3 | done | Proposed in [09](09-p2p-exchange.md) (D-29), built in step A. Ore, tailings and equipment listings carry quantity, smallest and largest order, negotiable price, payment methods (`payment-methods` dropdown list) and handover (collection, delivery, inspection first). Sellers pause and resume new orders. Shown on the offer page and the exchange table |
| FR-49 | Specification sheets | Should | P3 | in progress | Typed spec fields per listing type (text, number, date, select from a dropdown list); gold fields for ore tagged gold. Required documents per type wait for step B |

### MOD-06 Professionals and companies

| ID | Requirement | Priority | Phase | Status | Notes |
|---|---|---|---|---|---|
| FR-50 | Professional profile | Must | P4 | done | 18 Dec 2026, D-32. Dashboard → My profile: name, title, headline, about, disciplines (FR-54), commodities, districts, years, languages, qualifications, certifications, memberships, projects, contribution, fees, availability, links and up to 6 public PDFs. Photo is the account photo. Submitted to staff review (Dashboard → Profile review: approve, send back, take down with a reason, owner notified); edits to a live profile go live and return to the queue. KYC gate waits for FR-112 |
| FR-51 | Company profile | Must | P4 | done | 18 Dec 2026, D-32. Same form with a logo (re-encoded to WebP). The company invites professionals by their account email; they accept or decline under My profile → Companies and are listed on the company page (and it on theirs) while both profiles are live |
| FR-52 | Experts index | Must | P4 | done | 18 Dec 2026. `/experts` filters by search, discipline, commodity, district, experience, taking work now, and professional or company, all in the URL. Public page `/experts/{slug}`. District and mineral pages and home show live profiles too; samples until the first is live (D-32) |
| FR-53 | Contact / hire | Must | P4 | done | 18 Dec 2026, D-32. The profile page's form sends a question (an enquiry; the owner notified, guests confirm their email first, listed under My profile → Enquiries) or, while the professional is taking work, a hire request: since 19 Dec 2026 a service order (FR-70) for them to accept, which needs an account |
| FR-54 | Expert categories | Must | P4 | done | 18 Dec 2026. The 22 categories are the `experts` dropdown list (Settings → Dropdown lists), used by the consultation form and profile disciplines; a category in use (by either) can be hidden, not deleted, and a profile keeps a hidden one it already has |
| FR-55 | Equipment suppliers | Should | P4 | todo | Proposed priority. Needs FR-112 |

### MOD-07 Consultation booking

| ID | Requirement | Priority | Phase | Status | Notes |
|---|---|---|---|---|---|
| FR-60 | Consultation form | Must | P1 | in progress | `Livewire\Consultations\RequestForm` + `consultations` table; validation, rate limit, guest or signed-in. The team is told of each request (`ConsultationReceived`: bell, and email unless Settings → Notifications turns it off) to active team members who may update every consultation. Confirmation screen SLA copy still to check. `ConsultationRequestTest.php`, `ConsultationNotificationsTest.php` |
| FR-61 | Consultation lifecycle | Must | P1 | done | New → Qualified → Booked → Completed / Lost with owner, notes and booked time on the list and the record page (`WorksOnConsultations`); every change audited. The client sees the booked time and is told when it is set or moves (`ConsultationBooked`: bell and email for accounts, email for guests). `DashboardScreensTest.php`, `ConsultationNotificationsTest.php` |
| FR-62 | Convert to order | Must | P4 | done | 19 Dec 2026, D-33. A qualified, booked or completed consultation's page has "Turn into an order" (kind, title, what is asked) for the team; the order links back, the client is notified. A guest's consultation needs an account with that email first |
| FR-63 | Appointment details | Must | P1 | done | Professional (optional, from the `experts` dropdown list), preferred date and time from tomorrow to 6 months ahead, online or in person with the district. Fee text from Settings → General → Consultation fee, else "we quote it before you confirm"; the text shown is kept with the request. Shown to the team in the email, quick view, record page and export. The booked time (FR-61) stays the only fixed one. `ConsultationRequestTest.php` |

### MOD-08 Orders and review

| ID | Requirement | Priority | Phase | Status | Notes |
|---|---|---|---|---|---|
| FR-70 | Order object | Must | P4 | done | 19 Dec 2026, D-33. Dashboard → Service orders: kinds package, custom, marketplace, expert hire, sourcing, PM; requirements, assignee, price and due date, the statuses of the FRD, and a timeline with messages and private files (deliveries). Started from a package ("Order this package"), New order (custom work), an expert's Hire, or a consultation. The team assigns and anyone delivering accepts with a price and date, delivers, closes. Queue counts in the menu |
| FR-71 | Review and approve | Must | P4 | done | 19 Dec 2026. On delivery the client approves (rating 1–5 and feedback required, separate consent for public use) or asks for changes with comments; revision rounds are counted |
| FR-72 | Complaints and disputes | Should | P5 | in progress | Exchange orders can be disputed during inspection; staff with `orders.resolve` who are not a party settle them as completed or cancelled (FR-73). Disputes that hold money wait for FR-85 |
| FR-73 | Exchange orders and agreement | Should | P4 | done | Proposed in [09](09-p2p-exchange.md), step A. `App\Support\Exchange\Orders`: "Buy now" on an offer (`Livewire\Exchange\StartOrder`) within the seller's terms, counteroffers (`order_proposals`), agreement by the other side sets stock aside. `/dashboard/orders` (own or all, `orders.*`) and the order page (`Dashboard\OrderRecord`), printable agreement. Payment is arranged between the parties. Every step audited; parties told by bell and email (`OrderUpdated`, Settings → Notifications). Payment is recorded on the order (FR-86) |
| FR-74 | Order chat | Should | P4 | done | On the order page, polled every 5 s while visible. Photos and PDFs on the private disk, served only to those who see the order. Messages with phone numbers, emails or links are flagged for staff; parties can report a message and block the other side. 30 messages a minute, 10 new orders an hour |
| FR-75 | Fulfilment and completion | Should | P4 | done | Seller marks handover with a note and files; the buyer's inspection window (0–30 days, agreed in the terms) starts. Completes on the buyer's confirmation, or by `apx:orders:complete-inspected` (every 15 minutes) when the window ends without a dispute |
| FR-76 | Ratings and trader record | Should | P4 | done | One 1–5 star rating each after completion. `App\Support\Exchange\Reputation`: completed orders, completion rate of agreed orders, median first response, average stars, member since; shown on the exchange table and order page (`x-apx.trader-record`) |

### MOD-09 Payments

| ID | Requirement | Priority | Phase | Status | Notes |
|---|---|---|---|---|---|
| FR-86 | Recorded payment for exchange orders | Should | P4 | done | D-31. After agreement the order waits for payment (pay-by date from Settings → Exchange). The seller gives bank or card details on the order (a change warns the buyer, as changed details are how payments are stolen); the buyer records the date, bank or card reference and proof; the seller confirms the money arrived, or says it has not, which sends the order back. No handover and no cancelling once a payment is recorded: disputes only, and staff can record a refund. `payments` table (`psp` manual), proof on the private disk, kept for good (D-30) `apx:orders:payment-reminders` (hourly) reminds the buyer a day before the pay-by date and tells both sides once when it passes |
| FR-80 | Payment methods | Should | P5 | todo | Banks and cards only (D-31). Blocked later by T-30 if onboarding is not started |
| FR-81 | Invoices and receipts | Should | P5 | todo | |
| FR-82 | No in-app escrow for JV | Won't | n/a | won't | |
| FR-83 | Commission | Should | P5 | blocked | Proposed priority. D-26. Blocked on payment provider and legal advice |
| FR-84 | Payouts and reconciliation | Should | P5 | todo | Proposed priority.  |

### MOD-10 Project management services

| ID | Requirement | Priority | Phase | Status | Notes |
|---|---|---|---|---|---|
| FR-90 | PM landing and benefits | Must | P1 | done | `/services/project-management`: six benefit blocks from the mock-up, what the manager does, "Book a consultation" jumps to the booking form preselected Project management. Text is the `project-management` CMS page (FR-122). `ServicesTest.php` |
| FR-91 | PM workspace | Could | P5 | todo | |

### MOD-11 Expert sourcing

| ID | Requirement | Priority | Phase | Status | Notes |
|---|---|---|---|---|---|
| FR-100 | Sourcing landing | Must | P1 | done | `/services/expert-sourcing`: describe → recommendations → hire from shortlist, three "why" points, "Schedule a call" opens the booking form preselected Find an expert. Text is the `expert-sourcing` CMS page (FR-122); the mock-up's wording to be checked. `ServicesTest.php` |
| FR-101 | Sourcing brief and shortlist | Should | P5 | todo | |

### MOD-12 Identity and KYC

| ID | Requirement | Priority | Phase | Status | Notes |
|---|---|---|---|---|---|
| FR-110 | Registration and login | Must | P0 | done | Fortify; logout invalidates session. `AuthenticationTest.php` |
| FR-111 | Role request | Must | P4 | done | Default Client role on sign-up; clients request Professional, Company, Lister or Equipment supplier from the dashboard; Dashboard → Role requests to approve or reject (T-12) |
| FR-112 | KYC, skippable at sign-up | Must | P3 | done | 19 Dec 2026, D-34, off until T-32. Dashboard → Verify your identity (selfie, ID with expiry, proof of address dated within three months, company registration for firms, optional licence number; skip for now; the overview reminds until verified). Dashboard → KYC checks for KYC officers: queue, files opened through an audited link, verify, ask for more information or reject with a reason; nobody decides their own. When enforced, submitting a listing or profile and accepting paid work need it. Reminders before the document expires and expiry (`apx:kyc:expiries`, daily); files of closed checks deleted after the retention period. "Identity verified" badge on profiles |

### MOD-13 Admin, CMS, operations

| ID | Requirement | Priority | Phase | Status | Notes |
|---|---|---|---|---|---|
| FR-120 | Taxonomy admin | Must | P2 | todo | Our admin (D-03) |
| FR-121 | Queues | Must | P4 | todo | Our admin (D-03) |
| FR-122 | CMS pages and Help | Must | P1 | done | Dashboard → Pages and Help (D-22): About, standards, legal, the Solutions pages (project management, expert sourcing) and Help in Markdown with toolbar and preview, draft/publish, audit, trash for Help articles. `pages.*` permissions (Staff browse/view/create/edit; Admin all plus `pages.publish`). A line holding `{cards}`, `{steps}` or `{checks}` lays out the list after it (`:icon: **Title**: text`), so the Solutions pages keep their card layout. Not built: broken-link check (optional). `PagesTest.php` |
| FR-123 | Mineral news | Should | P2 | in progress | 18 Dec 2026. Dashboard → Mineral news: items are written by hand as drafts (the review queue) and show on /news only once someone with `news.publish` publishes them (Market analyst and Admin by default). Summary in our own words, source, date and link (one item per article); filter by country and mineral; a discovery needs "who makes the claim", shown as not verified by us. Linked from the Atlas menu and footer. **Not built:** importing items from chosen sources, which waits for the sources to be chosen. `NewsTest.php` |
| FR-124 | Reports | Should | P5 | todo | Proposed priority.  |

### MOD-14 Notifications and search

| ID | Requirement | Priority | Phase | Status | Notes |
|---|---|---|---|---|---|
| FR-130 | Transactional email (SMS later) | Must | P1 | in progress | Verification and reset emails work; provider not chosen |
| FR-131 | Full-text search | Should | P5 | done | 19 Dec 2026. `App\Support\Search\SiteSearch`: minerals, services, marketplace listings, experts, districts and Help, each labelled; only published records. Plain SQL matching (MySQL and SQLite), trade names map to minerals (coltan, wolfram, cassiterite and others), and a one-word near miss is corrected ("casiterite"). Meilisearch stays the scale path (T-22) |

## 5. Non-functional requirements

| ID | Requirement (short) | Status | Notes |
|---|---|---|---|
| NFR-01 | Usable at 390px, 44px tap targets | in progress | APX UI meets it; check every new screen |
| NFR-02 | Session auth, scoped queries | in progress | Auth done; scoping per module |
| NFR-03 | P95 HTML < 800ms for catalogue and atlas | todo | Measure on staging |
| NFR-04 | WCAG 2.2 AA | in progress | Components tested; full audit in P6 |
| NFR-05 | Upload allow-list, caps, scanning | todo | P3 |
| NFR-06 | Audit log | todo | P0-13 |
| NFR-07 | Daily encrypted backups, 14 days | todo | With staging/production setup |
| NFR-08 | No secrets in HTML, Livewire state or bundles | in progress | Check in CI |
| NFR-09 | Strings externalised | todo | |
| NFR-10 | Price widgets degrade to last-known + stale flag | done | Last known price stays with “Out of date” (FR-31) |
| NFR-11 | Public pages server-rendered and indexable | in progress | Layout done; check each public page |
| NFR-12 | Usable on slow mobile networks | todo | T-04 |
