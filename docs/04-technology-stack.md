# APXTRACT - Technology Stack

| | |
|---|---|
| Document code | APX-PLAN-2026.09-04 |
| Version | 1.2 |
| Date | 13 December 2026 |
| Classification | Internal planning pack |
| Locked stack | Laravel · Livewire · MySQL |

> **Changes in 1.1 (stack change, recorded under the change protocol in §9):** the React 19 SPA and its separate JSON API are replaced by one server-rendered Laravel application using Livewire 3, Blade and Alpine.js. Tailwind CSS v4 is kept. A new in-house, shadcn-style component library, **APX UI**, is specified in §4. TanStack Query/Router, React Hook Form, Zod, Vitest and the `packages/types` contract package are removed. Sections 1–3 and 5–10 are rewritten to match.

## 1. Locked decisions

The product owner asked for Laravel and MySQL, and in v1.1 chose Livewire over React for the user interface. This document specifies editions, how pages are rendered, the component library, and the smallest set of supporting tools that a marketplace with uploads, jobs, and payments actually needs.

| Layer | Choice | Why |
|---|---|---|
| Application & domain | PHP 8.3+ + Laravel 13 | Mature auth, queues, files, policies, Eloquent. Strong hiring pool. |
| User interface | Livewire 4 + Blade + Alpine.js 3 | Server-rendered pages that search engines read in full on first load. Interactive filters, forms and uploads without a separate front-end app. One language for the whole team. |
| Styling & components | Tailwind CSS v4 + APX UI (our own shadcn-style Blade components) | Design tokens in one theme file; components we own and can change, not a vendor dependency. |
| Database | MySQL 8.0 (InnoDB, utf8mb4) | JSON columns for flexible listing attributes; FULLTEXT for v1 search; backups are boring and well-understood. |
| Authentication | Laravel session auth (web guard) | No tokens needed while the browser is the only client. Sanctum tokens are added only if a mobile client is approved. |

### Architecture: server-rendered Livewire, not an SPA

APXTRACT is a content-heavy public site (atlas, listings, profiles) plus forms, queues and account pages. Its growth depends on organic search landings on mineral pages, so every public page must arrive as complete HTML. Livewire gives that by default, while still handling the interactive parts (filters, multi-step forms, uploads, live price refresh) through small server round trips. Alpine.js, which ships with Livewire, handles purely visual behaviour in the browser.

Rules:
- **Static content pages** (offering details, mineral profiles, Help articles) are plain Blade views served by controllers, so they can be cached whole. A Livewire component is added to a page only for the part that is interactive.
- **Interactive pages** (marketplace and experts indexes, consultation form, listing wizard, account dashboards) are full-page Livewire components.
- **Navigation** uses `wire:navigate` for app-like page changes; the server still returns full HTML on direct visits.
- **Filters and search** keep their state in the URL (`#[Url]`), so filtered pages can be shared and indexed.
- **No separate API in v1.** A versioned JSON API with Sanctum tokens is built only when a mobile client is approved.

Do not introduce a second backend (Nest, Django), a JavaScript SPA framework (React, Vue, Svelte) alongside Livewire, or a second database (Mongo "for listings"). MySQL is the system of record. Redis is cache and queue, never the source of listings or prices.

## 2. Full platform map

### User interface

| Pick | Why |
|---|---|
| Livewire 4 | Interactive server-rendered components: filters, forms, wizards, uploads, polling |
| Blade | Layouts, static pages, and the APX UI component library |
| Alpine.js 3 (bundled with Livewire) | Browser-only behaviour: menus, dialogs, tabs, galleries, toggles. Plugins: Focus (focus trapping), Anchor (dropdown/tooltip positioning), Collapse. |
| Tailwind CSS v4 | Utility styling; design tokens as theme variables in one CSS file |
| APX UI | Our own shadcn-style component library (§4) |
| Vite 6 | Builds the CSS and JS assets (no SPA bundle) |
| Leaflet + OpenStreetMap | District map (FR-23), driven by Alpine inside `wire:ignore`, without a Google Maps bill in v1 |

### Application

| Pick | Why |
|---|---|
| Laravel 13, PHP 8.3+ | HTTP, auth, policies, jobs, mail, scheduler |
| Laravel Fortify (headless) | Registration, email verification, login, password reset, 2FA for staff. Screens are our own Blade views built from APX UI; no starter kit, because the Livewire starter kit depends on Flux. |
| Spatie laravel-permission | Roles from FRD §2 |
| Spatie laravel-medialibrary | Images, video, PDFs on listings and KYC, bound to S3 |
| Spatie laravel-sitemap | XML sitemaps for atlas, districts, listings, profiles, Help |
| propaganistas/laravel-phone (libphonenumber) | Server-side phone validation and E.164 storage; country list with dialling codes |
| libphonenumber-js, flag-icons (npm, lazy) | Phone field: as-you-type formatting and checks; SVG flags fetched one by one when shown |
| @fontsource typefaces (npm) | Self-hosted Archivo, Inter, IBM Plex Sans/Mono, Source Sans 3, Lora, JetBrains Mono; each its own Vite entry, loaded only when chosen in Settings |
| Laravel Horizon | Queue observability for price jobs, mail, webhooks |
| Laravel Reverb (optional, P5+) | Real-time enquiry threads if `wire:poll` is not enough |
| Pest + PHPUnit | Feature tests for policies, payments, moderation, and Livewire component tests |

### Data

| Pick | Why |
|---|---|
| MySQL 8 InnoDB | Transactional orders, payments, listings |
| Redis 7 | Cache, sessions, queues, rate limits |
| Meilisearch (Phase 5+) | Typo-tolerant mineral/listing search when FULLTEXT shows strain |
| S3-compatible object storage (R2 / Spaces / S3) | Media off-webroot; private buckets for KYC |

### Jobs & integration

| Pick | Why |
|---|---|
| Laravel scheduler + queues | Price snapshots, stale flags, email |
| Commodity price API (Metals-API, MetalpriceAPI, or licensed equivalent) | Live global prices; never called from the browser |
| PSP: Flutterwave or Pesapal (evaluate both) | Bank transfer and card in Uganda (D-31: no mobile money); hosted checkout + webhooks |
| Transactional email (SES, Postmark, or Mailgun) | Consultations, moderation, receipts |
| ClamAV or vendor scanning on upload | NFR-05 |

### Ops

| Pick | Why |
|---|---|
| Nginx + PHP-FPM (or Laravel Forge / equivalent) | Boring, well-run PHP hosting |
| Docker Compose for local; GitHub Actions for CI | Repeatable environments |
| Sentry (PHP + browser JS) | Error tracking |
| Uptime check + Horizon metrics | Price job and queue health |
| Daily mysqldump to object storage, encrypted | NFR-07 |

## 3. Repository and module layout

One repository, one Laravel application. There is no separate front-end app and no shared-types package.

| Path | Owns |
|---|---|
| `app/Modules/*` | Domain code by bounded context (below) |
| `app/Livewire/*` | Livewire components, grouped by module (`Marketplace/ListingIndex.php`, `Consultations/BookForm.php`) |
| `resources/views/components/ui/*` | **APX UI** base components (`<x-ui.button>`, `<x-ui.input>` …) |
| `resources/views/components/apx/*` | Domain components built from APX UI (`<x-apx.price-widget>`, `<x-apx.listing-card>` …) |
| `resources/views/livewire/*` | Livewire component views |
| `resources/views/pages/*` | Static Blade pages and layouts |
| `resources/css/app.css` | Tailwind v4 entry and design tokens (`@theme`) |
| `resources/js/app.js` | Livewire + Alpine start-up and Alpine plugins |
| `infra/` | Compose, Nginx, deploy scripts |
| `docs/` | This planning pack, runbooks |

### Laravel domain modules (bounded contexts)

- **Identity** - users, sessions, roles, KYC
- **Catalogue** - services, packages, CMS pages, taxonomies
- **Atlas** - minerals, districts, reserves, demand, prices
- **Marketplace** - listings, media, moderation, inquiries
- **Network** - profiles, organisations, shortlists
- **Delivery** - consultations, orders, artefacts, reviews, PM notes
- **Billing** - payments, receipts, PSP webhooks
- **Ops** - audit log, feature flags, feed health

**Dashboard decision (v1.3):** there is no Filament and no separate admin area. Every signed-in user, from Client to Super admin, uses one dashboard at `/dashboard`, built with APX UI and Livewire. Its menu, screens and buttons follow the user's permissions: staff see the team's queues; clients, listers and professionals see only their own records. Shared data components (datatable with list mode on phones, searchable select, context menu, quick view, trash) live in APX UI. Reference prototype: `docs/prototypes/admin/`.

## 4. APX UI component library

APX UI is our own component library in the style of shadcn/ui: the component source lives in our repository, is styled with Tailwind, and is changed by us directly rather than installed and overridden.

### Principles

1. **Owned source.** Components are Blade files in `resources/views/components/ui/`. No third-party UI kit is a runtime dependency.
2. **Tokens, not hard-coded colours.** Components use semantic theme variables (`bg-primary`, `text-muted-foreground`, `border-border`), never raw hex values. A rebrand changes one file.
3. **Variants through props.** Each component takes `variant` and `size` props mapped to class lists in one place. Callers can add classes with `class`, merged so the caller's utility wins over the default.
4. **Livewire-aware.** Every form component forwards `$attributes`, so `wire:model`, `wire:click`, `wire:loading` and `x-*` attributes work on it unchanged.
5. **Alpine for behaviour.** Dialogs, dropdowns, tabs, tooltips and menus open and close in the browser with Alpine; they never wait on a server request.
6. **Accessible by default.** Correct elements (`<button>`, `<label>`, `<dialog>` semantics), visible focus rings, keyboard support, `aria-*` wiring and 4.5:1 text contrast are built into the component, not left to each page (NFR-04).
7. **Mobile first.** 44px minimum touch targets; components work at 390px (NFR-01).

### Design tokens

Defined once in `resources/css/app.css` with Tailwind v4's `@theme`. Brand colours come from the planning pack and the website mock-up; the designer confirms final values in P0.

| Token | Value | Use |
|---|---|---|
| `--color-paper` | #FAFAF7 | Page background |
| `--color-ink` | #0F1A16 | Body text, dark bands |
| `--color-malachite` | #0B5E48 | Primary brand colour, primary buttons |
| `--color-copper` | #C4621D | Accent: stale flags, highlights, secondary CTAs |
| `--color-border` | #E2E4DE | Hairlines, card borders |
| `--color-muted-foreground` | #56615C | Secondary text |
| `--font-display` | Space Grotesk | Headings |
| `--font-sans` | Inter | Body and UI text |

Semantic aliases (`--color-primary`, `--color-primary-foreground`, `--color-accent`, `--color-destructive`, `--color-ring`, `--radius`) point at these, as in shadcn/ui, so components never reference brand names directly.

### Usage

```blade
<x-ui.button variant="primary" size="lg" wire:click="submit">
    Book a consultation
</x-ui.button>

<x-ui.field label="Work email" for="email" :error="$errors->first('email')">
    <x-ui.input id="email" type="email" wire:model.live.blur="email" />
</x-ui.field>

<x-ui.badge variant="warning">Stale · 26 h</x-ui.badge>
```

### Implementation notes

- **Variant maps:** each component declares its variants in a PHP `match` (or a small shared helper) inside `@props`.
- **Class merging:** components merge the caller's `class` with `$attributes->class()`, without conflict resolution, so component defaults stay minimal (no fixed widths or margins). `tailwind-merge-laravel` was evaluated in P0 and not adopted: it does not install with Laravel 13's Guzzle 8. Revisit if a compatible release appears.
- **Alpine plugins:** register Focus, Anchor and Collapse in `resources/js/app.js`, using Livewire's ESM build so Alpine is loaded once.
- **Icons:** one inline-SVG icon set (for example Lucide via Blade Icons), rendered server-side; no icon fonts.
- **Documentation:** a `/styleguide` route (local, staging, and staff-only in production) renders every component in every variant and state. It is the reference for designers and the place components are reviewed before screens use them.
- **Tests:** Pest tests render each component and check required attributes (labels, `aria-*`, disabled states); Playwright runs keyboard checks on `/styleguide`.

### Component inventory, by the phase that first needs it

| Phase | Base components (`x-ui.*`) | Domain components (`x-apx.*`) |
|---|---|---|
| P0 | button, link-button, input, textarea, select, checkbox, radio, label, field (label + hint + error), badge, card, alert, icon | page-header, section |
| P1 | navigation menu (desktop + mobile), dropdown, file input, toast / flash message, breadcrumb | service-card, how-it-works steps, CTA band, standards strip |
| P2 | table, tabs, tooltip, empty state, skeleton (loading) | mineral-tile, price-widget (live / stale), reserve-table, district-chip |
| P3 | dialog / modal, image gallery, upload with progress, pagination, filter panel | listing-card, listing-filter bar, moderation status badge |
| P4 | avatar, stepper, textarea with counter, rating input | expert-card, order status timeline, review form |
| P5 | radio cards (payment method), summary list | payment-method picker, receipt summary |

Only components a phase's screens need are built in that phase.

### Alternatives considered

| Option | Verdict |
|---|---|
| Flux (official Livewire component kit) | Not used as a dependency: paid tier for key components, and we want to own the source. |
| WireUI, Mary UI, Preline, Flowbite | Not used as dependencies. Their patterns may be studied where their licences allow. |
| shadcn/ui itself | React-only; APX UI follows its approach (owned source, semantic tokens, variants), not its code. |

## 5. Data, search, and files

### MySQL rules

- InnoDB only. Foreign keys on owner, listing, order, payment.
- utf8mb4 everywhere (mineral names, Runyankore in comments later).
- Money as integer cents (or smallest unit) + currency code. Never float.
- JSON columns for listing type-specific attributes (equipment hours, grade ranges) with a JSON schema validated in Laravel.
- Soft deletes on listings, profiles, and users; hard delete KYC files only on legal request with audit.
- FULLTEXT indexes on listing title/body, mineral name/products, profile headline for v1.

### Files

- Public: listing image derivatives (webp, sized).
- Signed: reports, KYC, order artefacts. Short-lived URLs.
- Caps (starting point): images 8 MB, PDF 25 MB, video 150 MB / 90 seconds. No silent drop - tell the user.
- Livewire uploads go straight to object storage (S3 temporary uploads), so large files do not pass through PHP memory or the web server's disk. Files move to their final, private location only after validation and scanning.
- No transcoding farm in v1. Reject non-mp4 video.

### Price feed

A Laravel command `prices:refresh` runs on the scheduler (every 30–60 minutes during market hours). It writes `price_snapshots`. Pages read the latest snapshot per commodity from MySQL, cached in Redis. A price widget that should refresh while open uses `wire:poll` against that cache, never the vendor. On upstream failure the job logs, alerts, and leaves the last row. Admin override writes a snapshot with `source=manual` and an expiry.

## 6. Security and authorization

- **Permissions (v1.3)** are named `resource.ability` and granted with a scope: `own` (records the user owns) or `all`. Abilities: `browse`, `view`, `create`, `update`, `delete`, `restore`, `forceDelete`, `export`; plus special permissions `listings.moderate`, `kyc.decide`, `prices.override`, `users.invite`, `users.inviteAdmin`, `users.impersonate`, `users.suspend`. Roles are sets of grants; a user with several roles gets the widest grant. Code checks permissions, never role names.
- **Super admin** passes every check through `Gate::before`, cannot be edited or deleted, and is the only role that manages admins and roles. Keep at least two people in it.
- **Accounts:** public sign-ups become Client. Staff and admin accounts are created only by invitation (single-use link, expires after 7 days).
- **Soft deletes:** user-facing records are soft-deleted to a Trash for 30 days, then purged by a scheduled job. `restore` and `forceDelete` are separate permissions; impersonation and every export are written to the audit log.
- Laravel Policies for listing visibility (public only if approved), KYC (owner + staff), artefacts (order parties + staff).
- **Livewire state is user input.** Public properties can be changed by the browser, so: mark record IDs and other fixed values `#[Locked]`; re-check the policy inside every action (`$this->authorize(...)`), not only on mount; validate every action's input; never put secrets or other users' data in public properties.
- Queries use `auth()->id()` and policies, never a user id taken from the request or component state.
- Rate limit: login, consultation, enquiry, upload, and Livewire actions that send email or create records.
- Admin and staff behind 2FA (Fortify) from Phase 3.
- CSRF protection on all forms and Livewire requests (Laravel default).
- Content Security Policy: run in report-only mode from P0 and set the final policy in the P6 security review. Alpine's standard build evaluates expressions at runtime, so a strict policy needs either Alpine's CSP build (with its limits on inline expressions) or an agreed exception.
- PSP webhooks verified with the vendor secret; idempotency key on `payments.psp_ref`.
- No weapons-oriented content in generated SEO; content policy enforced in model observers where feasible.

**Uploads are the highest-risk feature.** Treat every listing report as untrusted. MIME sniff, extension allow-list, store outside the web root, scan, and only then consider publishing. SVG is not an allowed listing image type.

## 7. Environments and delivery

| Environment | Purpose | Data |
|---|---|---|
| Local | Docker Compose: app (PHP-FPM + Nginx), mysql, redis, mailpit, minio | Seeded fake minerals + users |
| Staging | Near-production, PSP sandbox, real feed if licensed | Anonymised copies; no real KYC docs |
| Production | Single region, daily backups, Horizon | Real; restricted admin IPs optional |

- GitHub Actions: `composer test` (Pest, including Livewire tests), Laravel Pint, `npm run build`, Playwright smoke tests.
- Deploy: one application. Build assets with Vite, run `php artisan migrate --force` after a backup, then reload PHP-FPM. Cache config, routes, views and Blade icons.
- Static assets (CSS, JS, images) served by Nginx or a CDN with long cache lifetimes.
- Config: `.env` on the server only. Front-end assets can read only `VITE_`-prefixed values - no secrets.

### Hosting note

Prefer a VPS or cloud region with acceptable round-trip time to Kampala (often Johannesburg, or a well-peered European location if East African capacity is thin). This matters more with Livewire than with an SPA, because every interactive action is a server round trip: measure latency from Kampala on mobile networks before choosing. Object storage close to the app. Do not put MySQL on a different continent from PHP. Laravel Forge + a reputable VPS is enough for v1; Kubernetes is not.

## 8. Front-end conventions

- **Routes:** grouped by area in `routes/web.php` (public marketing, atlas, marketplace, experts, account). Everyone signs in to one dashboard (`/dashboard`) that follows their permissions.
- **Blade or Livewire:** a page is plain Blade unless it needs server-backed interaction; then only the interactive part is a Livewire component, or the whole page if most of it is interactive.
- **Alpine or Livewire:** if an interaction only changes what is shown (open a menu, switch a tab, expand a section), it is Alpine. If it needs data from the server or saves something, it is Livewire.
- **Keep requests small:** use `wire:model.live.blur` or `.live.debounce` (in Livewire 4, plain `.blur` no longer sends a request; `.live.blur` does) for inputs rather than sending every keystroke; lazy-load heavy sections (`#[Lazy]`); computed properties for derived data; don't hold large collections in public properties.
- **Loading states (NFR-12):** every server-backed action shows that it is working. Livewire 4 marks the element that started a request with `data-loading`, and `app.css` gives any such button (or a busy form's submit button) a spinner and a progress cursor. A button that shows its own `wire:loading` indicator is left alone, so add one only where the global spinner is not enough (a long upload, a form that should also disable its fields).
- **Performance on slow mobile (T-04, NFR-12):** budgets are checked in CI on slow 4G (median of three runs): Largest Contentful Paint and First Contentful Paint under 2.5 s, layout shift under 0.1, under 600 KB per page. What keeps them there: text that is visible from the first paint (`rise` and the GSAP reveals move things, never fade them in from invisible); the chosen body font preloaded, with a fallback tuned to its size (`resources/css/fonts/archivo.css`) so the swap does not move the page; scripts fetched at low priority (pages are rendered on the server); work that is not needed to read the page (the price ticker, motion, phone number formatting, large lists) started on idle or when first used; and `public/.htaccess` compressing text and caching the hashed build files for a year. Text the scripts show goes through `t('…')` from `resources/js/text.js` and is listed in `App\Support\Strings\ScriptText`.
- **Filters:** URL-synced with `#[Url]`; results are paginated server-side.
- **Forms:** consultation, listing wizard, KYC - stepped on mobile, validated on the server with Laravel rules, errors shown through `<x-ui.field>`.
- **Styling:** Tailwind utilities and APX UI only. Tokens live in one theme file; no page-level custom CSS except documented exceptions.
- **Accessibility:** labelled inputs, error text, focus rings. Atlas tables scroll horizontally on small screens; they do not squash.
- **Interface text (NFR-09):** write every string people see in English inside `__()`: `{{ __('Save changes') }}`, `:label="__('Full name')"` on components, `{{ __('Remove :name', ['name' => $file->name]) }}` for values (never glue sentences together). With no translation file, `__()` returns the English. A new language is one file, `lang/{locale}.json`, mapping each English string to its translation; `php artisan apx:strings --json` writes the list to fill in. `php artisan apx:strings --pseudo` writes a fake language (`APP_LOCALE=en_XA`) that accents every translatable string, so text still hard-coded stands out on screen. `StringsTest` fails if a view has text outside `__()`. On a plain HTML element, `:attr="…"` is Alpine (JavaScript), not PHP: give it translated text with `@js(__('…'))`. In PHP classes, the same: `__('Invitation sent to :email.', ['email' => $email])`. A constant cannot call `__()`: write its labels in English, mark it `#[Translatable]` (`App\Support\Strings\Translatable`), and translate at the point of use (`__(Invoice::STATUSES[$status])`); `x-ui.select` translates its options itself. Never translate array keys, values compared or stored as identifiers, log lines or exception messages for developers.

### SEO conventions

- Every public layout has slots for title, meta description, canonical URL, Open Graph and Twitter tags, filled per page.
- Mineral profiles, district pages, listings and expert profiles get JSON-LD structured data where a fitting schema exists.
- XML sitemaps generated nightly; unapproved listings and unpublished profiles are never in them.
- Filtered index pages: one canonical URL per meaningful filter combination; paginated pages link to each other.
- Check public pages with JavaScript disabled before each phase gate (NFR-11).

## 9. Explicitly out of stack for v1

| Temptation | Verdict |
|---|---|
| React, Vue or another SPA framework | No - replaced by Livewire in v1.1. Revisit only for a separate product with heavy in-browser state. |
| Inertia.js | No - server-rendered Livewire covers the need without a JS page layer. |
| Next.js or a separate front-end server | No |
| Third-party Livewire UI kits as dependencies (Flux, WireUI, Mary UI) | No - APX UI is owned source. |
| A public JSON API in v1 | No - built only when a mobile client is approved. |
| MongoDB / Elasticsearch day one | No - MySQL + optional Meilisearch later |
| Kubernetes | No |
| Blockchain traceability | No |
| GraphQL | No |
| Microservices per module | No - one Laravel app, modules as code |
| Firebase Auth | No - Laravel session auth |
| WordPress for the brochure | No - CMS tables in Laravel so taxonomies stay one graph |

**Change protocol:** Replacing Laravel, Livewire, or MySQL requires a written decision in this document's revision history. Adding Redis, Meilisearch, Reverb, or a PSP is not a stack change; adding a second language runtime or a JavaScript SPA framework is.

### Revision history

| Version | Date | Decision |
|---|---|---|
| 1.0 | 15 Sep 2026 | Laravel 11 API + React 19 SPA + MySQL 8. |
| 1.1 | 12 Dec 2026 | React SPA replaced by server-rendered Livewire 3 + Blade + Alpine.js, chiefly so public pages are fully readable by search engines on first load, and so the team works in one language. Tailwind CSS v4 kept. APX UI, an in-house shadcn-style component library, added (§4). Separate JSON API deferred until a mobile client is approved. |
| 1.2 | 13 Dec 2026 | Versions brought current at scaffolding: Laravel 13 (Laravel 11 is out of support), Livewire 4, Filament 5 (Filament 4's Livewire 4 successor), Pest 5, Vite 8. Fortify chosen over Breeze. `tailwind-merge-laravel` not adopted (incompatible). A version update within the same products, not a stack change. |
| 1.3 | 14 Dec 2026 | **Filament removed** (D-03). One permission-driven dashboard for every user at `/dashboard` (D-11), built with APX UI. Permissions become `resource.ability` with own/all scope; Super admin role; invite-only staff accounts; soft deletes with a 30-day trash (D-07 to D-10). Removing a vendor admin package, not a stack change. |

## 10. Version summary (quick reference)

| Component | Version / product |
|---|---|
| PHP | 8.3+ (8.4 or 8.5 on servers) |
| Laravel | 13 |
| UI framework | Livewire 4 + Blade |
| Browser behaviour | Alpine.js 3 (bundled with Livewire) + Focus, Anchor, Collapse plugins |
| Component library | APX UI (in-house, shadcn-style) |
| CSS | Tailwind CSS v4 |
| Asset bundler | Vite 8 |
| MySQL | 8.0 InnoDB utf8mb4 |
| Redis | 7+ |
| Auth | Laravel session auth via Fortify |
| Permissions | Spatie laravel-permission |
| Media | Spatie laravel-medialibrary |
| Dashboard | Our own, APX UI + Livewire (no Filament) |
| Queues | Laravel Horizon |
| Real-time (optional) | Laravel Reverb |
| Maps | Leaflet + OSM |
| Payments | Flutterwave or Pesapal |
| Search (v1) | MySQL FULLTEXT |
| Search (scale) | Meilisearch |
| Sitemaps | Spatie laravel-sitemap |
| Object storage | S3-compatible |
| Tests | Pest (incl. Livewire) + Playwright |
| CI | GitHub Actions |
| Errors | Sentry |

*End of APX-PLAN-2026.09-04.*
