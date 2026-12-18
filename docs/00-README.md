# APXTRACT Planning Pack

| | |
|---|---|
| Code | APX-PLAN-2026.09 |
| Version | 1.1 |
| Date | 12 December 2026 |
| Classification | Internal planning pack |

This pack turns the APXTRACT mock-up into documents a product and engineering team can execute.

## Documents

| # | File | Purpose |
|---|---|---|
| 01 | [01-strategy.md](01-strategy.md) | Vision, pillars, market, operating model, risks |
| 02 | [02-functional-requirements.md](02-functional-requirements.md) | Actors, MoSCoW requirements, domain model, mineral seed inventory |
| 03 | [03-development-roadmap.md](03-development-roadmap.md) | Seven phases (P0–P6), ~34 weeks, staffing, dependencies |
| 04 | [04-technology-stack.md](04-technology-stack.md) | Laravel 13 + Livewire 4 + MySQL 8, the APX UI component library, and the supporting platform |
| 05 | [05-data-model.md](05-data-model.md) | ERD v0: physical MySQL tables by module and phase |
| 06 | [06-privacy.md](06-privacy.md) | Privacy and data protection: record of processing, retention, rights, breaches (GDPR, Uganda DPPA 2019) |
| 07 | [07-deployment.md](07-deployment.md) | Deploying to Hostinger with `deploy.sh`: layout under one app folder, zero-downtime releases, database backups, rollback, demo data, cron |
| 08 | [08-owner-feedback.md](08-owner-feedback.md) | Owner's remarks of December 2026: review, answers, price provider, open questions, build order |
| 09 | [09-p2p-exchange.md](09-p2p-exchange.md) | P2P exchange brief of December 2026: review against what exists, changes to earlier decisions, proposed requirements, build order, questions (awaiting review) |

## Recommended first commercial cut

Do not attempt to ship every surface at once.

1. Phase 1 - Sell trust and consultations (services catalogue + book form).
2. Phase 2 - Attract traffic with the mineral atlas and live prices.
3. Phase 3 - Open the moderated marketplace.
4. Payments, project management, and expert sourcing follow once those three engines exist.

## Stack (locked)

- **Application:** PHP 8.3+ + Laravel 13 + Livewire 4, server-rendered.
- **UI:** Blade, Livewire, Alpine.js, Tailwind CSS v4, and APX UI, our own shadcn-style component library.
- **Database:** MySQL 8.0.

## Sign-off

| Document | Use it to | Sign-off |
|---|---|---|
| 01 Strategy | Align founders, domain experts and delivery | Product owner |
| 02 Functional requirements | Brief design and engineering; write tests | Product + tech lead |
| 03 Roadmap | Staff the work, sequence risk, milestone reviews | Delivery lead |
| 04 Technology stack | Provision hosting, hire, refuse one-off tools | Tech lead |

## Revision history

| Version | Date | Change | Approved by |
|---|---|---|---|
| 1.0 | 15 Sep 2026 | First issue. Stack: Laravel API + React 19 SPA + MySQL. | |
| 1.1 | 12 Dec 2026 | **Stack change:** the React SPA is replaced by server-rendered Laravel Livewire 3 with Blade and Alpine.js, mainly so public pages (atlas, listings, profiles) are fully readable by search engines on first load. Tailwind CSS is kept, and an in-house shadcn-style component library (APX UI) is added. Updates to the four documents follow from this (see the "Changes in 1.1" note at the top of each). Also corrected: the roadmap's phase count (seven, P0–P6), and the external-dependencies table, which was scrambled in the v1.0 PDF and has been rebuilt. | [Product owner], [Tech lead] |
| 1.2 | 13 Dec 2026 | Application scaffolded. Versions brought current: Laravel 13, Livewire 4, Filament 5 (Laravel 11 is out of support). Fortify for auth. Details in 04 §10 and its revision history. | [Tech lead] |
| 1.3 | 14 Dec 2026 | Filament removed. One permission-driven dashboard for every user; `resource.ability` permissions with own/all scope, Super admin, invite-only staff, soft deletes with trash. Details in 04 v1.3 and IMPLEMENTATION D-07 to D-11. | [Tech lead] |

## Open data questions (not changed in 1.1)

These are in the mineral seed inventory (FRD §6) and need the geologist SME to confirm:

- REE grade is written "La₂O₅"; the usual oxide is La₂O₃.
- Gypsum's reserve site, Kibuku, is not in its district list (Ntoroko, Kiruhura, Kasese).
- Limestone and silver have no districts listed.
