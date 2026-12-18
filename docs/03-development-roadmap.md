# APXTRACT - Development Roadmap

| | |
|---|---|
| Document code | APX-PLAN-2026.09-03 |
| Version | 1.1 |
| Date | 12 December 2026 |
| Classification | Internal planning pack |
| Stack constraint | Laravel · Livewire · MySQL |

> **Changes in 1.1:** core team is two Laravel engineers (one focused on Livewire and the UI component library) instead of Laravel + React. P0 scope, deliverables, exit criteria and risks updated for a single Laravel + Livewire app and the APX UI component library. Search-engine checks added to P2 and P6. Phase count corrected to seven (P0–P6). External-dependencies table (§4) rebuilt; it was scrambled in the v1.0 PDF.

## 1. Framing

The roadmap is calendar-backed, not a wish list. It assumes a core team of two Laravel engineers (one backend, one Livewire/UI), a designer through Phase 2, a part-time geologist SME from week 1, and QA from Phase 1.

| Metric | Value |
|---|---|
| Phases | 7 (P0–P6) |
| Weeks to launch | ~34 |
| Public MVP gate | End of Phase 4 (week 24) |
| Content track starts | Week 1 |

Phases 5–6: money, delivery products, and operational hardness.

**Two tracks from day one:** Engineering and content run in parallel. If mineral profiles and About/Help are not ready, Phase 2 slips. The SME is on the critical path, not an afterthought at QA.

| Phase | Window | Theme | Gate |
|---|---|---|---|
| P0 Foundation | Weeks 1–3 | Stack, design system + component library, schema, CI | Deployed app + auth works |
| P1 Trust shop-front | Weeks 4–7 | Services, Company, consultation | First real consultation in staging |
| P2 Atlas | Weeks 8–12 | Minerals, prices, districts | 30+ profiles + live price strip |
| P3 Marketplace | Weeks 13–18 | Listings, media, moderation, KYC | Seeded listings publicly browsable |
| P4 Network + orders | Weeks 19–24 | Experts, inquiries, orders, review | MVP acceptance (FRD §7) |
| P5 Money & delivery | Weeks 25–30 | Payments, PM/sourcing ops, search | Pay a deposit; run a shortlist |
| P6 Launch | Weeks 31–34 | Hardening, SEO, training, cutover | Production launch checklist green |

## 2. Phase plans

### P0 - Foundation

**Window:** Weeks 1–3 · **Duration:** 3 weeks
**Outcome:** A deployed shell that is the real stack, not a prototype throwaway.

Scope:
- One Laravel 13 application with Livewire 4, Blade, Alpine.js and Tailwind CSS v4 (Vite builds the CSS and JS assets)
- Docker Compose: PHP, Nginx, MySQL 8, Redis, Mailpit, MinIO
- CI: Pest (including Livewire component tests), Laravel Pint, Playwright smoke test, migrate on PR
- Design tokens (paper / ink / malachite / copper) as Tailwind v4 theme variables; typography; layout chrome (header, footer, page shell)
- **APX UI component library v0** (see the technology stack document, §4): button, link-button, input, textarea, select, checkbox, radio, label + field error, badge, card, alert, and a `/styleguide` page that renders every component and state
- Session auth: registration, email verification, login, logout, password reset
- Spatie roles; empty taxonomies; audit_logs table
- Object storage adapter (S3-compatible) wired with a dummy upload
- SEO base: layout slots for title, meta description, canonical and Open Graph tags

Deliverables:
- Running staging URL
- ERD v0 from FRD §5
- `/styleguide` page (buttons, forms, cards, badges, alerts) - replaces the v1.0 "design system page"
- Component conventions note: props, variants, how `wire:model` and attributes pass through, when to use Alpine vs Livewire
- Content spreadsheet template for minerals and services

Exit criteria:
- A user can register, verify email, log in, log out
- Staging migrated from a clean MySQL
- No secrets in rendered pages, Livewire state or the JS bundle
- Every v0 component passes keyboard and contrast checks on `/styleguide`

Risks:
- Hosting latency: every Livewire action is a round trip, so pick the region by measured latency to Kampala in week 1, do not defer
- Waiting on hosting accounts - use a temporary VPS rather than block
- Component library scope creep - build only what P1 screens need; later components are added in the phase that first uses them

### P1 - Trust shop-front

**Window:** Weeks 4–7 · **Duration:** 4 weeks
**Outcome:** APXTRACT can be shown to a client. Consultations land in a staff queue.

Scope:
- Home, How it works (4 steps), Services indexes and offering pages (FR-01, FR-10, FR-11)
- Company: About, Help Center skeleton (8 articles), Book consultation as a Livewire form (FR-60, FR-61)
- Solutions landings for PM and Expert sourcing (FR-90, FR-100) as content + CTA
- Dashboard (ours, APX UI): service taxonomy CRUD, consultation queue
- Transactional email: consultation received
- Components added: navigation menu (mobile), dropdown, file input, toast/flash message

Deliverables:
- Production-like content for all Core and Governance offerings
- Staff handbook: how to process a consultation
- Playwright journey: home → service → consultation submit

Exit criteria:
- Mystery-shopper can book a consultation on staging
- Staff see it within one minute of submit
- No lorem on linked pages
- Public pages render their full content with JavaScript disabled (NFR-11)

Risks:
- About/Help still empty - product owner writes in week 4
- Service copy too long for mobile - designer pairs with SME

### P2 - Mineral atlas and prices

**Window:** Weeks 8–12 · **Duration:** 5 weeks
**Outcome:** The SEO and investor magnet exists: structured profiles and honest prices.

Scope:
- Minerals CRUD, districts, mineral_district, reserve_statements, demand_statements (FR-20, FR-21)
- Atlas index with group and district filters (Livewire, filters kept in the URL)
- Price job, snapshots, admin health, public widget with stale state (FR-30, FR-31, FR-33)
- Seed all commodities in FRD §6 with corrected toponyms
- Should: district pages (FR-22); map spike with Leaflet + Alpine (FR-23) if the week 12 buffer holds
- Content policy applied to product/use lists
- Components added: table, tabs, tooltip, price widget, empty state

Deliverables:
- Licensed or fallback price source documented
- Citation style guide for reserves
- Admin override runbook

Exit criteria:
- Every mock-up commodity has a profile
- At least Au, Cu, Co, Sn, Ni, Li show feed-backed or explicitly manual prices with timestamps
- SME sign-off on reserve wording
- Every mineral profile has a unique title, meta description and canonical URL

Risks:
- Feed licensing delay - ship with admin-keyed prices rather than fake APIs
- Gold ounce figures unsourceable - hide until cited

### P3 - Marketplace

**Window:** Weeks 13–18 · **Duration:** 6 weeks
**Outcome:** A moderated shop window for mines, ore, tailings, equipment, and claims.

Scope:
- KYC submission and staff decision (FR-112)
- Listing CRUD, types, intents, filters (FR-40, FR-41, FR-45), with a stepped Livewire listing wizard on mobile
- Media pipeline: images, video cap, PDF reports (FR-42); large files upload straight to object storage through Livewire's S3 temporary uploads
- Moderation queue, reject reasons, takedown (FR-43)
- Enquiry threads (FR-44)
- Concierge: onboard 8–12 real or partner listings and 15+ professionals in parallel (prep for P4)
- Components added: dialog/modal, image gallery, upload progress, pagination

Deliverables:
- Lister guide (Help article)
- Moderation SOP (2-business-day SLA)
- Seeded marketplace that does not look empty

Exit criteria:
- Guest can filter listings; enquiry creates a thread
- Unapproved listing is not reachable by URL guessing (authz test)
- KYC documents are not in a public bucket
- Livewire actions on listings and KYC cannot be called for another user's records (authz test that tampers with component state)

Risks:
- Video encoding complexity - accept mp4-only, no transcoding in v1
- Disputed claims - legal review of listing T&Cs in week 13

### P4 - Network, orders, MVP gate

**Window:** Weeks 19–24 · **Duration:** 6 weeks
**Outcome:** The four-step client journey works end-to-end. This is the public MVP.

Scope:
- Professional and company profiles, Experts index (FR-50–FR-52)
- Contact / hire (FR-53)
- Orders, artefacts, review & approve (FR-70, FR-71)
- Convert consultation → order (FR-62)
- Role request flow (FR-111)
- Admin home queues (FR-121)
- MVP acceptance against FRD §7

Deliverables:
- E2E Playwright: browse expert → inquire; browse service → consult → order → deliver → review
- MVP test report signed by product owner and tech lead

Exit criteria:
- FRD §7 checklist complete on staging, then production
- Empty-state design signed off for Experts and Marketplace
- Performance sample on atlas index (NFR-03)

Risks:
- Order state machine sprawl - keep statuses as specified, no custom per-client pipelines
- Profile quality - verification flag before public

### P5 - Money and delivery products

**Window:** Weeks 25–30 · **Duration:** 6 weeks
**Outcome:** Deposits can be taken; sourcing and PM are operable, not just landing pages.

Scope:
- PSP integration: bank transfer and card (FR-80, FR-81; D-31)
- Pricing summary + Pay on consultation deposits and packages
- Sourcing brief + shortlist (FR-101)
- Optional PM workspace (FR-91) if not slipping Pay
- Full-text search (FR-131) - MySQL FULLTEXT or Meilisearch
- SMS Could - only if PSP/SMS vendor is already contracted

Deliverables:
- PSP sandbox and production credentials runbook
- Refund SOP
- Sourcing playbook for staff

Exit criteria:
- A test deposit settles and a receipt downloads
- Webhook retry is idempotent (duplicate PSP events do not double-apply)
- Staff can share a shortlist with a client user

Risks:
- PSP KYC of APXTRACT the company - start in Phase 3, not week 25
- Mobile-money webhook quirks - budget a full week of payment QA

### P6 - Harden and launch

**Window:** Weeks 31–34 · **Duration:** 4 weeks
**Outcome:** A public launch that operations can run.

Scope:
- Security review: authz tests (including Livewire component-state tampering), rate limits, upload abuse, admin 2FA, CSP
- Backup restore drill
- SEO: XML sitemaps, mineral profile meta, structured data (JSON-LD), OG images per template, Search Console set-up
- Observability: error tracking, uptime, price-job alerts
- Load test atlas + search
- Slow-network test: key journeys on a throttled 3G profile
- Staff training: moderator, consultations, KYC
- Legal: Privacy, Terms, listing rules published
- Launch communications

Deliverables:
- Launch checklist (go / no-go)
- Incident one-pager
- Public changelog v1.0

Exit criteria:
- Go/no-go meeting with product owner
- DNS cutover plan with rollback
- Support mailbox and SLA live

Risks:
- Late legal copy - draft in Phase 1, freeze in week 32
- Feed bill shock - cap commodities and poll interval

## 3. Cadence, staffing, and governance

### Rhythm

- Two-week sprints. Each sprint has a demo against FR IDs, not against "pages built".
- Weekly content clinic (SME + designer + product) until Phase 2 exits.
- Phase-end review: exit criteria yes/no. No silent phase overlap except the content and listing-seeding tracks, which are allowed to run ahead.
- Freeze: three days of code freeze before each public milestone (MVP, launch).
- New APX UI components are reviewed by the designer on `/styleguide` before screens use them.

### Staffing by phase

| Phase | Must be in the room |
|---|---|
| 0 | Tech lead, two Laravel engineers (one on Livewire/UI), designer, product, DevOps (part-time) |
| 1 | + QA; product writes Help/About |
| 2 | + Geologist SME (paid days); designer still in |
| 3 | + Moderator/ops (can be product initially); legal review |
| 4 | Full squad; designer on-call |
| 5 | + Finance for PSP settlement; tech lead on payments |
| 6 | Whole company: support, comms, legal |

### Indicative run-cost (not a quote)

Hosting (VPS or modest cloud in or near East Africa), S3-compatible storage, Redis, transactional email, error tracking, and a commodity price API will typically sit in the low hundreds of USD per month at MVP traffic. PSP fees are transactional. The expensive resource is people and SME time, not compute. Video storage is the first cost spike - keep caps tight.

## 4. External dependencies and parallel work

| Dependency | Needed by | Owner |
|---|---|---|
| Company legal entities, Privacy/Terms drafts | P1 content, P6 freeze | Product / counsel |
| PSP merchant account (Flutterwave, Pesapal, or equivalent) | P5 start | Finance - start in P3 |
| Commodity feed licence or admin price process | P2 | Tech lead |
| Object storage + CDN | P0 | Tech lead |
| Hosting region chosen by measured latency to Kampala | P0 | Tech lead |
| Domain, DNS, transactional email domain (SPF/DKIM) | P1 emails | Tech lead |
| Seed professionals and listings (concierge) | P3–P4 | Product |
| DGSM / publication citation permissions | P2 copy | SME |

*Rows rebuilt in 1.1 from the scrambled v1.0 table; owners and timings to be confirmed by the delivery lead.*

**What can slip without moving MVP:** FR-23 map, FR-91 PM workspace, FR-131 Meilisearch (FULLTEXT is enough), SMS, multi-currency, and public testimonials.

**What cannot slip:** consultations, atlas honesty, listing moderation, authz on uploads.

**Added by owner feedback (17 Dec 2026, for review).** The order of work, and what each step waits for, is in [08-owner-feedback.md](08-owner-feedback.md) §5. Phases for the new requirements: P1 FR-25, FR-63; P2 FR-34, FR-35, FR-123; P3 FR-46; P4 FR-13, FR-14, FR-24, FR-47, FR-54, FR-55; P5 FR-72, FR-83, FR-84, FR-124. The week windows above have not been re-estimated for this extra scope.

## 5. After v1

A post-launch backlog is already visible in the mock-up and should not contaminate v1:

- Great Lakes expansion (country code is already in the schema).
- Richer GIS (licence boundaries, not just district centroids).
- Demand APIs and price charts (sparkline of 90-day snapshots).
- Native apps - only after PWA/installable web is proven. A versioned JSON API (Sanctum tokens) is built at that point, not before.
- Deeper PM (Gantt, contractors, timesheets) - likely a different product.
- Traceability evidence rooms for offtakers (document graphs per lot).
- Luganda / Runyankore / Swahili locales.

Revisit the strategy six weeks after launch with real consultation and listing numbers. Do not prebuild the region.

*End of APX-PLAN-2026.09-03.*
