# APXTRACT: Data model (ERD v0)

| | |
|---|---|
| Version | 0.3 |
| Date | 17 December 2026 |
| Source | [02-functional-requirements.md §5](02-functional-requirements.md#5-domain-model-logical), decisions D-07 to D-11 |
| Tracker | P0-15 |

This turns the FRD's logical model into the physical MySQL schema we will build. Migrations stay the source of truth: when a migration changes a table, update this file in the same commit. Tables marked **built** exist today; the rest are the plan and land in the phase shown.

## 1. Conventions

- **Keys.** `id` is an unsigned big integer. Foreign keys are `<table_singular>_id` with real constraints (`constrained()`), on InnoDB, utf8mb4.
- **Public URLs use slugs**, never ids. Slugs are unique per table and lower-case with hyphens.
- **Fixed vocabularies** that code branches on (status, intent, media kind) are short `string` columns backed by a PHP enum in `App\Enums`. Vocabularies that admins edit without a deploy (FR-120) are tables.
- **Money** is an integer in the smallest unit (`*_minor`) plus a 3-letter `currency`. Never a float.
- **Soft deletes** (D-10) on user-facing records: users, organisations, profiles, listings, listing media, inquiries, consultations, orders, pages. Taxonomy rows are not soft-deleted; deleting one that is in use is refused.
- **Flexible attributes** (equipment hours, grade ranges) go in a JSON `specs` column validated in Laravel against the listing type.
- **Citations.** Any figure about a deposit, reserve or demand carries `source` (required) and an as-of date or year. No invented numbers (FR-21).
- **Locations** (D-14). A record that has a place stores `district_id` (for filters and district pages) plus the finest unit known: `village_id`, else `parish_id`, else `sub_county_id`, else `county_id`, all nullable. Saving a finer unit fills `district_id` from the tree, so they cannot disagree.
- **Audit.** Rows in `audit_logs` are written, never updated or deleted by the app (NFR-06).

## 2. Diagram

```mermaid
erDiagram
    users ||--o{ organisation_user : "member of"
    organisations ||--o{ organisation_user : has
    users ||--o{ kyc_checks : submits
    kyc_checks ||--o{ kyc_files : "encrypted files"
    users ||--o{ invitations : sends

    services ||--o{ service_activities : lists
    services ||--o{ service_packages : offers
    services }o--o{ minerals : covers

    districts ||--o{ counties : contains
    counties ||--o{ sub_counties : contains
    sub_counties ||--o{ parishes : contains
    parishes ||--o{ villages : contains

    mineral_groups ||--o{ minerals : groups
    minerals }o--o{ districts : "occurs in (mineral_district)"
    minerals ||--o{ reserve_statements : cites
    minerals ||--o{ demand_statements : cites
    minerals ||--o{ price_snapshots : "priced by commodity_code"

    listing_types ||--o{ listings : types
    districts ||--o{ listings : locates
    users ||--o{ listings : owns
    listings ||--o{ listing_intents : has
    listings }o--o{ minerals : "tagged (listing_mineral)"
    listings ||--o{ listing_media : has

    users ||--o{ profiles : "has (one person, one company)"
    profiles }o--o{ profiles : "members (company_members)"
    profiles }o--o{ minerals : "mineral_profile"
    profiles }o--o{ districts : "district_profile"

    listings ||--o{ inquiries : "subject of"
    profiles ||--o{ inquiries : "subject of"

    users ||--o{ consultations : requests
    consultations ||--o| orders : "converts to"
    users ||--o{ orders : "client of"
    orders ||--o{ order_artefacts : delivers
    orders ||--o| reviews : "reviewed by"
    orders ||--o{ payments : "paid by"
    orders ||--o{ shortlists : "sourcing shortlist"
    profiles ||--o{ shortlists : "shortlisted"

    users ||--o{ audit_logs : "acts in"
```

## 3. Tables by module

### Identity and access (MOD-12, D-07 to D-09)

| Table | Columns | Phase | Notes |
|---|---|---|---|
| `users` | id, name, email (unique), phone null, password, email_verified_at, two_factor_*, suspended_at null, timestamps, deleted_at | **built** (P0) | Add `phone`, `suspended_at`, `deleted_at` in P1 (T-13) |
| `roles`, `permissions`, `model_has_*`, `role_has_permissions` | Spatie | **built** (P0) | Permission names become `resource.ability`; scope own/all is stored on the grant (T-13) |
| `invitations` | id, email, role, token_hash (unique), invited_by → users, accepted_at null, expires_at, revoked_at null, timestamps | P1 | D-08: single use, 7 days |
| `role_requests` | id, user_id → users, role, note, status, decided_by → users null, decided_at, reason null, timestamps | P1 | FR-111 |
| `organisations` | id, slug, name, reg_no null, kyc_status, timestamps, deleted_at | P4 | Companies |
| `organisation_user` | organisation_id, user_id, role (`owner`/`member`), timestamps; PK (organisation_id, user_id) | P4 | Membership |
| `kyc_checks` | id, user_id → users, kind (`person`/`company`), status (`pending`/`verified`/`rejected`/`more_info`/`expired`), legal_name, id_type, id_expires_on null, address_type, address_dated, company_name, registration_number, licence_number (null), submitted_at, decided_at, decided_by, reason, expiry_reminded_at, files_deleted_at, timestamps | **built** (FR-112, D-34) | A firm verifies as a `company` check by its owner; `users.identity_verified_at` holds the current result |
| `kyc_files` | id, kyc_check_id, kind (`selfie`/`identity`/`address`/`registration`), path, mime, size, timestamps | **built** | Contents encrypted with the app key on the private disk; opened only through the audited controller |

### Services (MOD-02)

| Table | Columns | Phase | Notes |
|---|---|---|---|
| `services` | id, family (`core`/`governance`), category null, slug, title, summary, body null, icon, consultation_service null, standards (json) null, sort, published, updated_by null, timestamps | **built** (P1) | FR-10, FR-11, FR-14. `category` is a `service-categories` list slug (the owner's 16); `consultation_service` is the `list_options` services slug the booking form preselects. Slugs `core`, `governance`, `project-management`, `expert-sourcing` are reserved |
| `service_activities` | id, service_id, title, sort | **built** | Ordered activities (FR-11) |
| `service_packages` | id, service_id, title, scope (json bullets), duration null, price_minor null, currency null, sort, timestamps | **built** | Null price = "Quote" (FR-12) |
| `mineral_service` | mineral_id, service_id | **built** | Related minerals (FR-11) |

### Locations (D-13, D-14)

| Table | Columns | Phase | Notes |
|---|---|---|---|
| `districts` | id, source_id null (unique), slug, name, region null, latitude null, longitude null, timestamps | **built** (P0-14) | Canonical districts (FR-22). `region`: central, eastern, northern, western; filled by T-23. `latitude`/`longitude`: approximate centre for the FR-23 map, filled by T-23 from OpenStreetMap (ODbL) |
| `counties` | id, source_id null, district_id, name, timestamps | **built** | |
| `sub_counties` | id, source_id null, county_id, name, timestamps | **built** | Includes town councils |
| `parishes` | id, source_id null, sub_county_id, name, timestamps | **built** | Includes wards |
| `villages` | id, source_id null, parish_id, name, timestamps | **built** | Includes cells |

Seeded by `UgandaLocationsSeeder` from `kusaasira/uganda-geo` (MIT; scraped from the passport portal, around 2018). `source_id` is the package's id. The seeder only adds missing rows and never edits or deletes, so staff changes survive. Units staff add have no `source_id`. Parent foreign keys restrict deletes.

**District splits (D-13).** Staff create the new district, move its counties under it, and relink records in that area (`district_id` follows from the finer unit). The package predates some districts (Kassanda, 2019): T-23 brings it up to date.

### Atlas (MOD-03)

| Table | Columns | Phase | Notes |
|---|---|---|---|
| `mineral_groups` | id, slug, name, sort, timestamps | **built** (P0-14) | Metals, energy-transition, industrial, dimension stone, geothermal |
| `minerals` | id, mineral_group_id, slug, name, symbol null, commodity_code null, one_line_use, products, exploration_required (bool), is_published, timestamps | **partly built** | Built now: id, slug, name, formula, mineral_group_id, sort, seeded from the atlas samples for listing tags (`MineralsSeeder`). The other columns come with the atlas CMS (P2). FULLTEXT (name, products) |
| `mineral_district` | mineral_id, district_id, note null; PK (mineral_id, district_id) | **built** (P2) | FR-20, FR-22. Replaced the `minerals.districts` JSON list of names. Occurrences by district: atlas filter and district pages |
| `occurrences` | id, mineral_id, district_id, county_id … village_id null, name (e.g. "Sukulu", "Kikagati"), latitude null, longitude null, source, timestamps | P2 | Named deposits and sites, linked to the finest unit known |
| `reserve_statements` | id, mineral_id, occurrence_id null, district_id null, text, grade null, source, as_of null, sort, timestamps | P2 | `source` required |
| `minerals.demand_*` | demand_value decimal(18,3), demand_unit, demand_year, demand_source (all null or all set) | **built** | "Reported global demand" (FR-32); replaces the planned `demand_statements` table: one current figure per mineral |

### Prices (MOD-04)

| Table | Columns | Phase | Notes |
|---|---|---|---|
| `prices` | id, mineral_id, amount decimal(18,4) USD, unit (short form from the units list), basis null, recorded_on date, source null, sample, created_by, updated_by, timestamps; unique (mineral_id, recorded_on) | **built** | One entry per mineral per day (FR-30); replaces the planned `price_snapshots`. History is kept |
| `price_quotes` | id, mineral_id, amount, unit, basis null, reason, expires_at, ended_at null, created_by, ended_by, timestamps; index (mineral_id, expires_at) | **built** | Manual quotes (FR-33): shown instead of the latest entry until they expire or are ended |
| `price_feeds` | id, mineral_id (unique), provider, last_success_at, last_error_at, last_error | P2 | Feed health for the admin queue (FR-30, FR-121); waits for a licensed feed |

### Marketplace (MOD-05)

| Table | Columns | Phase | Notes |
|---|---|---|---|
| `listing_types` | id, slug, name, sort, timestamps | **built** (P0-14) | mine, ore, tailings, equipment, claim-or-property |
| `listings` | id, owner_id → users, organisation_id null, listing_type_id, district_id, county_id … village_id null, slug, title, body, specs (JSON; named `specs` because Eloquent reserves `attributes`), price_unit null, price_minor null, currency null, contact_preference, status, rejection_reason null, submitted_at, published_at, timestamps, deleted_at | **built** | Owned by a person, optionally on a firm's behalf (D-12); `organisation_id` and county-to-village links come with MOD-06. `status`: draft, pending, approved, rejected, taken_down. Public index shows approved only. FULLTEXT (title, body) |
| `listing_intents` | listing_id, intent; PK (listing_id, intent) | **built** | sale, lease, joint_venture; a table so browse can filter (FR-40) |
| `listing_mineral` | listing_id, mineral_id; PK | **built** | Commodity tags |
| `media` | Spatie media library | **built** (P0) | `listing_media` in the FRD is the `media` table with collections `images`, `video`, `documents`; `custom_properties` holds `is_public` and `sensitive` |
| `inquiries` | id, subject_type, subject_id, user_id null, name, email, phone null, body, intent (`enquiry`/`hire`), status, verified_at null, timestamps, deleted_at | **built** | Polymorphic: listing or profile (FR-44, FR-53) |
| `inquiry_messages` | id, inquiry_id, user_id null, body, timestamps | P3 | The thread |

### Professionals (MOD-06)

| Table | Columns | Phase | Notes |
|---|---|---|---|
| `profiles` | id, user_id → users, kind (`individual`/`company`), slug unique, name, title, headline, bio, disciplines (JSON slugs from the `experts` list), languages (JSON), years_experience, qualifications, certifications, memberships, projects, contribution, fees, availability, website, links (JSON), status (`draft`/`pending`/`published`/`rejected`/`taken_down`), submitted_at, published_at, changed_at, reviewed_by, review_note, timestamps, deleted_at; unique (user_id, kind) | **built** (FR-50, FR-51, D-32) | Media: `logo` (companies, WebP) and `work` (public PDFs). `changed_at` marks a live profile edited since its last review |
| `mineral_profile`, `district_profile` | profile_id, mineral_id / district_id; PK | **built** | Commodities and districts a profile works in |
| `company_members` | company_id → profiles, member_id → profiles, role null, accepted_at null, invited_by null, timestamps; unique pair | **built** (FR-51) | Listed once accepted and both profiles are live |
| `district_profile`, `mineral_profile` | pivots | P4 | Coverage and commodities |

### Consultations, orders, payments (MOD-07 to MOD-11)

| Table | Columns | Phase | Notes |
|---|---|---|---|
| `consultations` | id, user_id null, name, email, service, expert null, details, preferred_at null, mode (`virtual`/`physical`) null, district_id null, fee_shown null, status, source, assigned_to null, timestamps, deleted_at | **built** (P1, FR-60, FR-63) | `expert` is an `experts` list slug; `preferred_at` is the client's wish, `booked_for` the booking. `assigned_to` and `deleted_at` come with FR-61 |
| `orders` | id, reference (unique, `APX-` + 8), type (`exchange`), status (`OrderStatus`), buyer_id null, seller_id null, listing_id null, title, unit, currency (snapshots), agreed quantity, price_minor, total_minor, payment_method, handover, inspection_days, terms; payment_details null, payment_details_at null (the seller's bank or card instructions, FR-86); agreed_at, pay_by, paid_at, fulfilled_at, inspection_ends_at, completed_at, cancelled_at/by/reason, disputed_at/by/reason, resolved_at/by, resolution; buyer_read_at, seller_read_at, timestamps, deleted_at | **built** (step A, FR-73) | Exchange orders. Party and listing keys null on delete so the other side keeps the order. Consultation and service orders (FR-62, FR-70) will add their own types |
| `order_proposals` | id, order_id, user_id null, quantity, price_minor, payment_method, handover, inspection_days, terms, accepted_at null, timestamps | **built** (FR-73) | The latest is the terms on the table |
| `order_messages` | id, order_id, user_id null, party (`buyer`/`seller`/`staff`) null, system, body, flags (JSON) null, reported_at, reported_by, report_reason, timestamps | **built** (FR-74) | Files in the private `files` media collection. `user_id` null and `system` true: a step note. Kept for good (D-30); `party` keeps who wrote it after an account is erased |
| `order_ratings` | id, order_id, rater_id null, ratee_id null, stars, comment null, timestamps; unique (order_id, rater_id) | **built** (FR-76) | |
| `user_blocks` | blocker_id, blocked_id, created_at | **built** (FR-74) | Either side's block stops new orders between them |
| `service_orders` | id, reference (`SRV-` + 8), type, status (`ServiceOrderStatus`), title, requirements, client_id, assignee_id, profile_id, consultation_id, service_package_id, listing_id (all null), price_minor, currency, due_on, revisions, submitted/started/delivered/approved/closed/cancelled_at, cancel_reason, timestamps, deleted_at | **built** (FR-70, D-33) | `consultations.service_order_id` links back (FR-62) |
| `service_order_events` | id, service_order_id, user_id null, kind (`step`/`message`/`delivery`/`revision`), body, timestamps | **built** | Replaces `order_artefacts`: deliveries carry their files (private media collection `files`) |
| `provider_services` | id, profile_id, service_id null (catalogue), slug (unique per profile), title, scope, deliverables, information_needed, duration, price_minor null (= quote), currency, status (`draft`/`pending`/`published`/`rejected`), submitted_at, published_at, reviewed_by, review_note, timestamps, deleted_at | **built** (FR-13) | `service_orders.provider_service_id` links an order to it |
| `listing_checks` | id, listing_id, kind (`licence`/`assay`/`inspection`), checked_by (`apxtract`/`laboratory`/`inspector`), checker_name, reference, checked_on, expires_on, note, recorded_by, withdrawn_at, withdrawn_reason, timestamps | **built** (FR-46) | `listing_types.required_checks` and `mineral_groups.required_checks` (JSON lists) say which checks are needed |
| `sourcing_briefs` | id, reference (BRF-), client_id, consultation_id null, title, brief, status (`draft`/`shared`/`closed`), created_by, shared_at, closed_at, timestamps | **built** (FR-101) | private to the client and the team |
| `sourcing_candidates` | id, sourcing_brief_id, profile_id, note, decision (`pending`/`accepted`/`rejected`), comment, decided_at, service_order_id null, timestamps; unique (brief, profile) | **built** (FR-101) | hiring opens an expert-hire service order |
| `service_orders` (extends) | disputed_at, disputed_by, dispute_reason, dispute_outcome (`refund`/`part-refund`/`none`), dispute_refund_minor, dispute_decision, dispute_settled_at, dispute_settled_by | **built** (FR-72) | evidence files sit on a `dispute` event |
| `service_order_milestones` | id, service_order_id, title, due_on, done_at, sort, timestamps | **built** (FR-91) | |
| `service_order_notes` | id, service_order_id, user_id, week_of (Monday), body, timestamps; unique (order, week) | **built** (FR-91) | |
| `invoices` | id, number (unique), year, sequence (unique per year), service_order_id, client_id, client_name, client_details, currency, lines (JSON), subtotal_minor, vat_rate, vat_label, vat_minor, total_minor, seller (JSON as issued), issued_on, due_on, status (`issued`/`paid`/`void`), paid_on, paid_method, paid_ref, issued_by, recorded_by, voided_at, void_reason, timestamps | **built** (FR-81) | kept for the tax records |
| `reconciliations` | id, subject (morph), issue, note, resolved_by, timestamps; unique (subject, issue) | **built** (FR-84) | a difference finance resolved |
| `saved_offers` | id, user_id, listing_id, timestamps; unique (user, listing) | **built** (FR-77) | |
| `followed_sellers` | id, user_id, seller_id, timestamps; unique (user, seller) | **built** (FR-77) | |
| `reviews` | id, service_order_id (unique), user_id null, profile_id null, rating, body, public_consent, timestamps | **built** (FR-71) | Exchange orders use `order_ratings` |
| `payments` | id, payable_type, payable_id, psp (`manual` for now), method, amount_minor, currency, status (`sent`/`confirmed`/`not_received`/`refunded`), psp_ref null (the payer's bank or card reference), paid_on null, note null, user_id null (payer), confirmed_by null, confirmed_at null, rejected_at null, reject_reason null, raw (JSON) null, timestamps; index (psp, psp_ref) | **built** (FR-86) | Exchange orders now; consultations and service orders with a partner later (FR-80). Proof in the private `proof` media collection. Kept for good (D-30) |
| `shortlists` | id, order_id, profile_id, client_decision null, note, timestamps | P4 | Expert sourcing |

### Content and operations (MOD-13, NFR-06)

| Table | Columns | Phase | Notes |
|---|---|---|---|
| `pages` | id, kind (`page`/`legal`/`help`), slug, section null (Help topic), title, summary, body (Markdown), draft (json) null, under_review, sort, published_at null, updated_by null, timestamps, deleted_at | **built** (P1) | FR-122, FR-03, FR-04. Live columns are what visitors see; `draft` holds unpublished edits; `published_at` null = not on the site (D-22) |
| `audit_logs` | id, actor_id null → users, action, subject_type null, subject_id null, meta (JSON) null, ip null, user_agent null, created_at | **built** (P0-13) | Append-only. `action` is `resource.verb`, e.g. `listing.published` |

### Planned from owner feedback (D-23 to D-27)

Draft shapes, to settle when each is built.

| Table | Columns | Phase | Notes |
|---|---|---|---|
| `profiles` (extends) | kind `supplier`: `disciplines` hold equipment-category slugs | **built** | FR-55 |
| `service_provider` | service_id, profile_id, fee_minor null, currency, status, reason null | P4 | FR-13. The categories are the `service-categories` list (**built**, FR-14) |
| `listing_checks` | listing_id, kind, checked_by, checked_on, expires_on null, note, withdrawn_at null | P3 | FR-46 |
| `mines` | slug, name, district_id, locality, summary, operator + show_operator, latitude/longitude + show_coordinates, consent_by, consent_role, consent_on, consent_method, consent_note, consent_withdrawn_at, published_at, created_by, updated_by, timestamps, deleted_at; pivot `mine_mineral`; `listings.mine_id` | **built** | FR-47 |
| `price_feeds` (extends) | + symbol, source unit, stale_hours, max_change | P2 | FR-34 |
| `price_ticks` | mineral_id, amount, unit, market_at, fetched_at, source | P2 | Intraday prices; the day's last one becomes the `prices` entry, which stays one per day |
| `local_prices` | mineral_id, price_minor, currency, unit, district_id, place null, recorded_on, source, created_by, updated_by | **built** (P2) | FR-35. Never joined with `prices`: the atlas shows the latest entry per place in the last 12 months in its own card |
| `news_items`, `mineral_news_item` | title, summary, country (ISO code), source_name, source_url (unique), source_date, claimed_by null, published_at null, published_by null, created_by, updated_by; pivot mineral_id, news_item_id | **built** (P2) | FR-123. A draft has no `published_at`; only `news.publish` sets it |
| `commission_rules` | scope (`default` / category / provider), scope_id null, rate_bp, borne_by, due_on, refund_rule, starts_at, created_by | P5 | Basis points, 500 to 1000. Rows are added, never edited (FR-83) |
| `orders` (extends) | + commission_rate_bp, commission_minor, net_minor, terms (JSON) | P5 | Copied when booked |
| `payouts`, `disputes` | order_id, amount, status, provider reference; order_id, opened_by, reason, outcome, decided_by | P5 | FR-84, FR-72 |

## 4. Decided questions

1. **Listing owner** (D-12): a person always; a firm too when listed on its behalf.
2. **District splits** (D-13): create the new district, move counties, relink records.
3. **Places below district** (D-14): the full tree to village is seeded; named sites such as Sukulu or Kikagati become `occurrences` linked to the finest unit.
