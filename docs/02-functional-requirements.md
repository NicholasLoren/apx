# APXTRACT - Functional Requirements Document (FRD)

| | |
|---|---|
| Document code | APX-PLAN-2026.09-02 |
| Version | 1.2, for review |
| Date | 17 December 2026 |
| Classification | Internal planning pack |
| Stack constraint | Laravel + Livewire (server-rendered), MySQL |
| Source | APXTRACT mock-up (services, minerals, marketplace, professionals, client journey, solutions, payments) |

> **Proposed, not yet in this document:** the P2P exchange brief ([09-p2p-exchange.md](09-p2p-exchange.md), D-29) proposes FR-48, FR-49, FR-73 to FR-77, FR-85, FR-113 and FR-125, and changes to FR-82 and FR-83. They are added here once the product owner approves them.
>
> **Changes in 1.2:** owner feedback ([08-owner-feedback.md](08-owner-feedback.md), D-23 to D-27). Amended: §2 roles, FR-50, FR-52, FR-80, FR-112. New: FR-13, FR-14, FR-24, FR-25, FR-34, FR-35, FR-46, FR-47, FR-54, FR-55, FR-63, FR-72, FR-83, FR-84, FR-123, FR-124. Priorities of the new ones are proposed until the product owner approves them in writing.
>
> **Changes in 1.1:** §2 authorization note now covers Livewire component state. NFR-02 and NFR-08 rewritten for session auth and server rendering. New NFR-11 (search-engine-readable pages) and NFR-12 (slow mobile networks). FR-30 and FR-110 no longer refer to React or the SPA. Domain model `users` row updated. No requirement priorities changed.

## 1. Document control

This FRD specifies what the APXTRACT web system shall do. Priority uses MoSCoW:

| Priority | Meaning |
|---|---|
| Must | Defines the public MVP |
| Should | In-scope for the first launch window if the Must set is green |
| Could | Backlog |
| Won't | Explicit exclusions for v1 |

**MVP definition:** All Must requirements accepted.

**Traceability:** Each FR maps to a mock-up surface; QA writes tests from acceptance bullets.

**How to read a requirement:** ID is stable. Actor is the primary role. Statement is testable ("shall"). Acceptance is the minimum evidence of done - not a design spec. UI copy and layout live in design; this document does not prescribe pixels.

## 2. Actors and roles

| Actor | Authenticated | Capabilities (summary) |
|---|---|---|
| Guest | No | Browse public catalogue, atlas, moderated listings and profiles; submit consultation |
| Client | Yes | Orders, consultations, saved listings, reviews, payments |
| Professional | Yes + role | Profile, services offered, inquiries, orders assigned |
| Company admin | Yes + org | Firm profile, team members, firm-level services |
| Lister | Yes + KYC to publish | Create mine / ore / tailings / equipment / claim listings |
| Equipment supplier (D-24) | Yes + KYC to publish | Supplier profile, equipment products, inquiries |
| Staff | Yes + staff | Own consultations, orders, PM workspaces |
| Moderator | Yes + staff | Approve listings, media, profiles; takedowns |
| KYC officer (D-24) | Yes + staff | Open identity documents, decide KYC |
| Finance officer (D-24) | Yes + staff | Payments, refunds, payouts, reconciliation, commission |
| Market analyst | Yes + staff | Prices, atlas content, mineral news |
| Admin | Yes + admin | Users, content, price feeds, payments, taxonomies |

A user may hold more than one role (a geologist who also lists equipment). Authorization is permission-based (Spatie on Laravel), not a single enum. The server never trusts anything the browser sends about identity or role: Livewire public properties are user input, so every Livewire action re-authorizes and re-validates, and record IDs held in component state are locked.

## 3. Non-functional requirements

| ID | Requirement |
|---|---|
| NFR-01 | Public pages usable at 390px wide without horizontal scroll; tap targets ≥ 44px. |
| NFR-02 | Authenticated pages use Laravel session authentication (web guard). All queries are scoped by the authenticated user, never by a user id sent from the browser, including values held in Livewire component state. |
| NFR-03 | P95 HTML response for catalogue and atlas index < 800ms on production-class hosting in-region or nearest to Kampala users. |
| NFR-04 | WCAG 2.2 AA for public and authenticated chrome (contrast, focus, labels, errors). Applies to every APX UI component. |
| NFR-05 | All uploads: typed MIME allow-list, size caps, stored off-webroot in object storage, scanned; listings/media not public until approved. |
| NFR-06 | Audit log for listing publish, KYC decision, price override, payment state change, role change. |
| NFR-07 | Daily encrypted MySQL backup, 14-day retention; Redis is cache/queue, not source of truth. |
| NFR-08 | Secrets never reach the browser: not in rendered HTML, Livewire component state or JS bundles. Only `VITE_`-prefixed values are exposed to front-end assets. |
| NFR-09 | English UI in v1; strings externalised so a later locale can land without rewriting views. |
| NFR-10 | Price widgets degrade to last-known value + stale flag when the upstream feed fails. |
| NFR-11 | Public pages (home, services, atlas, district pages, listings, expert profiles, Help) are server-rendered with their full content, a unique title, meta description, canonical URL and Open Graph tags in the first response, readable without JavaScript. Filtered index pages keep their filters in the URL. |
| NFR-12 | Usable on slow mobile networks: purely visual interactions (tabs, menus, galleries, toggles) run in the browser with Alpine.js and make no server request; Livewire requests carry only the state they need; every server-backed action shows a loading state. |

## 4. Functional modules

### MOD-01 - Public site and information architecture

**Purpose:** A coherent public presence that explains APXTRACT and routes each audience into the right funnel.

**FR-01 Marketing home - Must - Guest**
The system shall present a public home page with a value proposition, the four-step "How APXTRACT works" sequence, entry points to Services, Minerals, Marketplace, Experts, and Solutions, and a primary CTA to book a consultation.
Acceptance:
- Four steps visible: Browse, Consult, Order, Review
- Primary CTA routes to consultation
- Secondary CTAs reach Services and Marketplace
- Renders with real copy (no lorem) on mobile and desktop

**FR-02 Global navigation and search entry - Must - Guest**
The system shall provide persistent navigation: Services, Minerals, Marketplace, Experts, Solutions, Company, and a search field that queries across those indexes.
Acceptance:
- All six areas reachable in one click/tap
- Search submits to a results page with type filters
- Active section is indicated

**FR-03 About and Help Center - Must - Guest**
The system shall publish an About page and a Help Center. Both are CMS-managed. Placeholder copy is not acceptable at launch.
Acceptance:
- About states who APXTRACT is and the trust posture
- Help Center has at least 8 articles covering listing, KYC, payments, and consultations
- Staff can edit without a deploy

**FR-04 Footer legal and standards - Should - Guest**
The system shall expose Privacy, Terms, and a short statement of standards (OECD DDG, ICGLR, CRAFT, planetGOLD, national law) as pages.
Acceptance: Links present in footer; pages are CMS-managed.

### MOD-02 - Services catalogue (core + governance)

**Purpose:** Sell APXTRACT's own work as structured offerings, not a PDF list.

**FR-10 Two service families - Must - Guest**
The system shall catalogue two families: Core Services and Corporate & Governance, with the child offerings from the mock-up.
Acceptance:
- Core: Exploration Geology; Geological Modelling & Reserve Estimation; Mineral Processing & Beneficiation; Field Assessment & Report
- Governance: Supply-chain Traceability; Regulatory Compliance & Due Diligence; ESG; ASM Formalisation & Support; Financing, Taxation & Royalties; Policy Advisory & Capacity Building
- Each family has an index page and each offering a detail page

**FR-11 Offering detail - Must - Guest**
Each offering shall show description, child activities (e.g. trenching and pitting, OECD assessments), related minerals, related standards, and CTAs to book a consultation or start an order.
Acceptance:
- Child activities from the mock-up are present as structured items
- CTA to consultation carries the offering as pre-selected project type
- Staff can add/reorder activities

**FR-12 Packages and custom offers - Should - Client**
An offering may have one or more packages (fixed scope) plus a "request custom offer" path that becomes an order in Draft.
Acceptance:
- Package has name, scope bullets, indicative duration, optional price or "quote"
- Custom offer captures requirements text and file uploads

**FR-13 Services from providers - Should - Professional / Company**
A verified provider can propose a service with scope, deliverables, information needed, time, and a fee or "quote". Staff approve it before it is public.
Acceptance:
- Not reachable by URL until approved; rejection carries a reason
- The service page lists its available providers, and shows whether APXTRACT or a provider delivers it
- Changing the price or scope of an approved service sends it back for approval

**FR-14 Service categories - Should - Admin**
The catalogue shall be grouped by the owner's 16 categories (geological services to ASM technical support), editable without a deploy. Each service keeps its own page.
Acceptance:
- Existing service addresses keep working or redirect
- A category with no services is not shown

### MOD-03 - Mineral atlas of Uganda

**Purpose:** The content magnet: every commodity in the mock-up as a structured, citable profile.

**FR-20 Atlas index - Must - Guest**
The system shall list all minerals in the mock-up inventory, filterable by commodity group (metals, energy-transition, industrial, dimension stone, geothermal) and by district.
Acceptance:
- Index includes at least the mock-up set (Be, Cu, Co, Au, Fe, Pb, Zn, Li, Ni, Nb-Ta, Sn, Ti, W, Mn, REE, U, bentonite, diatomite, graphite, gypsum, feldspar, limestone, marble, kaolin, phosphates, pozzolana, salt, silica sand, vermiculite, Ag, granite, chromite, geothermal)
- Each card shows name, symbol, one-line use, and live or last price if configured
- District filter narrows the set

**FR-21 Mineral profile - Must - Guest**
A profile shall present: products/uses, locations (districts), resources/reserves with source and as-of, current global demand, global price widget, related services, and related listings.
Acceptance:
- Where the mock-up says exploration is required, the UI states that - no invented tonnage
- Locations are normalised district names
- Reserve text is citable (source field required)
- Related services and listings render or show an empty state

**FR-22 District pages - Should - Guest**
Each district referenced in the inventory shall have a page listing minerals, listings, and professionals tagged to it.
Acceptance: Canonical district taxonomy; no orphan district strings.

**FR-23 Map of occurrences - Should - Guest**
The atlas shall offer a Uganda map of districts with mineral markers. v1 may be district-centroid, not deposit-grade GIS.
Acceptance:
- Map loads on mobile
- Clicking a marker opens the mineral or district
- Does not claim cadastral precision

**FR-24 Geological map - Should - Guest**
The atlas map shall show DGSM geology with three separate layers: occurrences, deposits, and a pointer to licensed areas (FR-25).
Acceptance:
- Only DGSM or otherwise cited data, with source and date shown; no invented points
- Symbols differ by shape as well as colour
- Selecting a point shows commodity, district, type, and grade or resource where cited
- Staff can replace the map data

**FR-25 Cadastre link - Should - Guest**
The atlas and claim listings shall link to Uganda's official mining cadastre.
Acceptance: Address editable in Settings; opens the official site; APXTRACT does not restate licence status as fact.

### MOD-04 - Live prices and demand

**Purpose:** Honour the mock-up's "self-updating" price and demand fields without lying when feeds fail.

**FR-30 Price snapshot store - Must - System**
The system shall store, per commodity: price, currency, unit, purity/basis, source, and captured_at. A scheduled Laravel job refreshes configured commodities.
Acceptance:
- Admin can see last success and last error per commodity
- Pages read prices from MySQL (cached), never directly from the third-party API
- Historical snapshots retained ≥ 90 days

**FR-31 Price display - Must - Guest**
Wherever a global price is shown, the UI shall show value, unit, basis, source, and time. Stale data (> configurable threshold, default 24h) is visually flagged.
Acceptance:
- No silent blanks
- Stale state is distinct from live
- Gold, copper, cobalt, tin, nickel, and lithium are configured at MVP if a licensed feed is available; others may be admin-keyed until a feed exists

**FR-32 Demand figures - Should - Admin**
Demand (e.g. nickel 3.5 Mt in 2024) shall be staff-entered with source and year until a demand API is licensed. The UI labels it "reported global demand", never "live".
Acceptance: Source and year required; distinct from the price widget.

**FR-33 Admin override - Must - Admin**
An admin may override a price (manual quote) with reason. Overrides are audited and expire.
Acceptance: Reason required; expiry required; audit row written.

**FR-34 Automatic price feed - Must - System** *(D-25)*
A scheduled job shall fetch prices from a provider for each mineral that has a feed, as often as the plan allows (target: every 10 minutes).
Acceptance:
- The provider can be replaced without changing pages; its key is never sent to the browser
- Each price shows the market time it belongs to, with currency, unit, basis and source
- Each mineral is marked as feed or manual, and has its own out-of-date limit
- Unit conversions are tested; a jump beyond a set limit is held for staff
- A failed fetch keeps the last price and raises a staff alert; manual quotes (FR-33) still win
- Price history shows as a trend where there is data

**FR-35 Local buying prices - Should - Market analyst**
Staff may record what buyers in Uganda pay, with place, date, currency and source.
Acceptance: Always labelled "Local buying price" and shown apart from the international benchmark; never mixed in one chart line.

### MOD-05 - Marketplace (mines, ore, tailings, equipment, claims)

**Purpose:** The mock-up's listing surface for sale, lease, and joint venture, with media and documents.

**FR-40 Listing types and intent - Must - Lister**
A listing shall have a type in {mine, ore, tailings, equipment, claim_or_property} and an intent in {sale, lease, joint_venture} (multiple intents allowed).
Acceptance:
- Browse can filter on type and intent
- Type-specific fields: grade/tonnage for ore and dumps; licence/claim refs for mines and claims; make/model/hours for equipment

**FR-41 Create and edit listing - Must - Lister**
An authenticated, KYC-complete lister shall create a listing with title, narrative, commodity tags, district, intent, commercial terms (price or "offers"), contact preference, images, optional video, and optional reports.
Acceptance:
- Draft can be saved
- Submit places it in moderation, not public
- Owner can edit drafts and rejected items

**FR-42 Media and documents - Must - Lister**
The system shall accept images (JPEG/PNG/WebP), video (mp4, duration and size capped), and documents (PDF). Virus/MIME checks apply. Reports are downloadable only on public or staff-authorised views.
Acceptance:
- Caps documented in Help
- Gallery on the public listing
- Documents require a click-through (not hotlinked anonymously) when marked sensitive

**FR-43 Moderation - Must - Moderator**
Staff shall approve, reject (with reason), or take down listings. Public index shows Approved only.
Acceptance:
- Queue view for staff
- Reject reason emailed/notified to lister
- Takedown is immediate and audited

**FR-44 Enquire on a listing - Must - Guest / Client**
Any visitor can submit an enquiry (identity + message). Guests are asked to verify email or phone. Enquiries create a thread visible to the lister and staff.
Acceptance: Spam-throttled; lister notified; staff can see all threads.

**FR-45 Listing search and filters - Must - Guest**
Browse supports keyword, type, intent, commodity, district, and "has report" / "has video" filters.
Acceptance: Filters compose (AND); filter state is kept in the URL; empty state with CTA to alert or consult.

**FR-46 Vetting levels - Should - Moderator**
A listing shall show the checks made on it: seller identity, licence, assay, inspection. Admins set which checks each listing type and mineral group needs.
Acceptance:
- Each check shows its date and who made it (APXTRACT or a named laboratory or inspector)
- Nothing is called "vetted" or "verified" without naming the check
- A check can expire or be withdrawn; changes are audited

**FR-47 Mines register - Should - Staff**
Staff shall add mines that agree to be listed, whether or not anything is for sale.
Acceptance:
- Owner's consent (who, when, how) is required before publishing; withdrawing it takes the mine down
- Shows name, minerals, district and, if agreed, operator; exact coordinates only with consent
- A mine can link to its listings

### MOD-06 - Professionals and companies

**Purpose:** A mineral-specific network, not a generic freelance board.

**FR-50 Professional profile - Must - Professional**
An individual shall create a profile: name, photo, headline, commodities, disciplines (aligned to service taxonomy), districts, years of experience, narrative, languages, and representative work (files or URLs).
Acceptance:
- Profile is not public until the owner publishes and, if required, staff verify
- Disciplines come from the expert categories (FR-54), not the services taxonomy *(changed in 1.2)*
- Also: professional title, qualifications, certifications and memberships, previous projects, service coverage, fees, availability, and "Contribution to Mining Communities and Professional Achievements" *(1.2)*
- Draft without KYC; publishing needs it (FR-112)

**FR-51 Company profile - Must - Company admin**
A company shall have a firm profile plus the ability to attach professional members. Firm-level services and experience are distinct from personal bios.
Acceptance: Members listed; company appears in Experts index.

**FR-52 Experts index - Must - Guest**
Visitors can filter experts by category, commodity, district, experience, availability, and individual vs company.
Acceptance: Results show headline, tags, location; CTA: Contact / Hire.

**FR-53 Contact / hire - Must - Client**
Contact opens an inquiry. Hire starts an order (or a sourcing brief if the client chooses APXTRACT to run the search).
Acceptance:
- Inquiry stored
- Professional notified
- Hire path available only when the professional is accepting work

**FR-54 Expert categories - Must - Admin**
Expert categories are a list admins edit without a deploy, seeded with the owner's 22, including health and safety, ESG, and tailings and mine rehabilitation.
Acceptance: A professional can pick several; a category in use can be hidden, not deleted.

**FR-55 Equipment suppliers - Should - Equipment supplier**
A supplier shall have a public profile and a product list, and appear in a supplier directory.
Acceptance:
- Products use the equipment listing type and its moderation (FR-43)
- Directory filters by equipment type and district
- Publishing needs KYC (FR-112)

### MOD-07 - Consultation booking

**Purpose:** The mock-up's Book consultation form is the primary conversion event.

**FR-60 Consultation form - Must - Guest**
The form shall capture first name, last name, phone with country code, work email, interested project type (from the service list), narrative, and optional files. Submission creates a Consultation in New and notifies staff.
Acceptance:
- Validation on required fields
- Project type is the live service taxonomy, not a hard-coded stub
- Confirmation screen with SLA copy (e.g. response in one business day)
- Staff queue in admin

**FR-61 Consultation lifecycle - Must - Staff**
Staff shall move a consultation through New → Qualified → Booked → Completed / Lost, with notes and an optional calendar time.
Acceptance: State changes audited; client can see Booked time.

**FR-62 Convert to order - Must - Staff**
A qualified consultation can be converted to an Order (package, custom, listing-related, or sourcing).
Acceptance: Order linked to consultation; client notified.

**FR-63 Appointment details - Must - Guest**
The consultation form shall also take the kind of professional needed, a preferred date and time, and virtual or physical. It shows the fee, or says one will be quoted.
Acceptance:
- Times show the timezone (Africa/Kampala by default); past times are refused
- The preferred time is a request; only the time staff confirm is shown as booked
- A physical meeting asks for the district

### MOD-08 - Orders, review, and delivery

**Purpose:** Steps 3 and 4 of How APXTRACT works.

**FR-70 Order object - Must - Client**
An order shall have type (service package, custom, marketplace, expert hire, sourcing, PM), requirements, files, assigned staff or expert, status, and artefacts.
Acceptance:
- Client can view status and artefacts
- Statuses: Draft, Submitted, In review, Active, Delivered, In revision, Approved, Closed, Cancelled

**FR-71 Review and approve - Must - Client**
On Delivered, the client shall approve or request revision (with comments). Approval enables a rating and short written feedback visible to staff; public testimonials are opt-in.
Acceptance:
- Revision loops are counted
- Feedback cannot be skipped on Approve (rating required)
- Public use of feedback requires a separate consent flag

**FR-72 Complaints and disputes - Should - Client / Finance officer**
A party to an order can open a dispute with a reason and files. Staff settle it.
Acceptance:
- An open dispute stops the payout where the collection method allows it
- Outcome (refund, part refund, none) is recorded, audited and sent to both sides

### MOD-09 - Payments

**Purpose:** bank transfer and card, with a pricing summary. No mobile money (D-31).

**FR-80 Payment methods - Should - Client**
The system shall collect payment via a Uganda-capable PSP supporting bank transfer and card (D-31: no mobile money). v1 payments are for consultation deposits, published package prices and service orders with an agreed price (FR-83). Mineral and mine sales stay outside (FR-82).
Acceptance:
- Method choice is explicit
- Pricing summary shown before Pay
- Webhook updates payment state; UI never trusts the browser for "paid"

**FR-81 Invoices and receipts - Should - Client**
Successful payments generate a PDF receipt (number, VAT treatment as configured, method). Staff can issue a manual invoice for custom work.
Acceptance: Receipt downloadable; admin can refund via PSP with audit.

**FR-82 No in-app escrow for JV - Won't**
v1 shall not escrow marketplace JV or mine-sale consideration. Those remain offline with staff facilitation.
Acceptance: No "pay the seller" button on mine listings.

**FR-83 Commission - Should - Finance officer** *(D-26)*
Admins configure the commission on services sold through the platform.
Acceptance:
- Rate between 5% and 10%, enforced on the server; a default, with overrides by service category or provider (provider first, then category, then default)
- Admins also set who bears the fee, when it is due, the refund rule, the start date, and the collection method
- Collection methods: automatic split by the payment provider, or APXTRACT collects and pays out. Only methods the connected provider supports can be chosen
- An order keeps the rate and rules it was booked at; later changes do not touch it
- Before paying, the client sees the total and every charge; the provider sees the commission and their net amount
- Never applied to mineral, mine or claim sales (FR-82)
- Every change is audited

**FR-84 Payouts and reconciliation - Should - Finance officer**
Staff shall match payments, commission, refunds and payouts with the payment provider's records.
Acceptance:
- Differences are listed until resolved
- Providers see their earnings and payout history; clients see their payments

### MOD-10 - Project management services

**Purpose:** Business solution A - a dedicated PM as an extension of the client team.

**FR-90 PM landing and benefits - Must - Guest**
A Solutions → Project management page shall present the mock-up benefits (industrial expertise, time saved, cost, customisation, integration, transparency) and a Book consultation CTA pre-tagged PM.
Acceptance: All six benefit blocks present; CTA works.

**FR-91 PM workspace - Could - Staff / Client**
An Active PM order may expose a lightweight workspace: milestones, files, weekly note. This is not Jira.
Acceptance: Client read access; staff write access.

### MOD-11 - Expert sourcing service

**Purpose:** Business solution B - APXTRACT sources, interviews, and shortlists talent.

**FR-100 Sourcing landing - Must - Guest**
A Solutions → Expert sourcing page shall present the three-step flow (describe → recommendations → hire from shortlist), the three "why" points, and Schedule a call.
Acceptance: Copy matches the mock-up intent; CTA opens consultation with type Sourcing.

**FR-101 Sourcing brief and shortlist - Should - Staff**
Staff capture a brief, attach candidate professional records, and share a shortlist with the client. The client selects who to hire, creating an expert-hire order.
Acceptance: Shortlist is not public; client can accept/reject candidates with comments.

### MOD-12 - Identity, accounts, and KYC

**Purpose:** Accounts are required because the mock-up asks for profiles, uploads, and payments.

**FR-110 Registration and login - Must - Guest**
Users shall register with email + password and optional phone. Login via email/password. Password reset. Session-based authentication (Laravel web guard).
Acceptance:
- Verified email before publishing a profile or listing
- Rate-limited login
- Logout invalidates the session and regenerates the CSRF token

**FR-111 Role request - Must - Client**
A user can request Professional, Company, or Lister. Staff approve. Default role is Client.
Acceptance: Self-serve request form; admin approval queue.

**FR-112 KYC - Must - All accounts** *(rewritten in 1.2, D-23)*
After sign-up, including with Google or X, the user is asked to verify their identity and may skip. They provide a recent selfie, one identity document (national ID, passport or driving licence) and one proof of address (bank statement from the last three months, recent utility bill, or official letter). A firm adds its registration. Mining licence number is optional.
Acceptance:
- "Skip for now" works; a reminder stays on the dashboard until the user is verified
- Without verification a user can browse, enquire, book and save drafts, but cannot submit a listing, publish a service, expert or supplier profile, or receive a paid booking. The server enforces this in each action
- Statuses: Pending, Verified, Rejected, More information needed. The user is told of each change and sees the reason
- Expired documents can be replaced; the user is reminded before expiry
- Files are encrypted, private, opened only with the KYC permission, and each opening is audited
- A verified badge shows on public profiles; the documents never do
- Staff compare the selfie with the document by eye; no face recognition

### MOD-13 - Admin, CMS, and operations

**Purpose:** Run the catalogue, feed, and queues without deploys.

**FR-120 Taxonomy admin - Must - Admin**
Admin can CRUD services, activities, minerals, districts, standards tags, and commodities-to-districts without a code change.
Acceptance: Changes reflect on public pages after publish; slug uniqueness enforced.

**FR-121 Queues - Must - Moderator**
Admin home shows counts: new consultations, listings awaiting moderation, KYC pending, payments failed, price-feed errors.
Acceptance: Each count links to the queue; visible on mobile admin.

**FR-122 CMS pages and Help - Must - Admin**
About, Help articles, legal, and Solutions narrative are editable rich text with preview.
Acceptance: Draft/publish; broken-link check optional.

**FR-123 Mineral news - Should - Market analyst**
The site shall carry news on mineral developments in Uganda and East Africa. Items from chosen sources enter a review queue; staff publish them.
Acceptance:
- Nothing is published without a person approving it
- Each item has a short summary in our own words, the source, date and link; articles are not copied
- Filter by country and mineral; a discovery claim names who made it

**FR-124 Reports - Should - Admin**
The dashboard shall report registered and verified users, active listings, experts, bookings, completed transactions and commission, by period, with export.
Acceptance: Figures match the records behind them; money figures need a finance permission.

### MOD-14 - Notifications and search

**Purpose:** Keep humans in the loop; make browse actually find things.

**FR-130 Transactional email (and SMS later) - Must - System**
Email on: consultation received (staff + user), listing approved/rejected, inquiry, order status, payment success/fail. SMS is Could.
Acceptance: Templates editable; failure logged.

**FR-131 Full-text search - Should - Guest**
Search covers services, minerals, listings, experts, help. v1 may use MySQL FULLTEXT; Meilisearch is the scale path.
Acceptance: Typo-tolerant enough for "coltan", "cassiterite", "wolfram"; result types labelled.

## 5. Domain model (logical)

Logical entities for MySQL. Names are indicative; Laravel migrations own the physical schema.

| Entity | Key fields | Notes |
|---|---|---|
| users | id, email, phone, password, email_verified_at | Session auth (web guard) |
| roles / permissions | spatie tables | Client, Professional, Company, Lister, Staff, Admin |
| organisations | name, reg_no, kyc_status | Companies |
| organisation_user | org_id, user_id, role | Membership |
| kyc_submissions | user_id, docs, status, decided_by | Private storage |
| services | family, slug, title, summary | Core vs governance |
| service_activities | service_id, title, sort | Mock-up bullets |
| packages | service_id, title, price_cents nullable | Quote if null |
| minerals | slug, name, symbol, group | Atlas |
| districts | slug, name, region | Normalised Uganda districts |
| mineral_district | mineral_id, district_id | Occurrences |
| reserve_statements | mineral_id, text, source, as_of, grade | Never invent |
| demand_statements | mineral_id, text, source, year | Staff-entered |
| price_snapshots | commodity_code, price, unit, basis, source, captured_at | Feed + override |
| listings | type, intents, status, district_id, owner_id | Moderated |
| listing_media | listing_id, kind, path, is_public | image/video/doc |
| inquiries | subject_type, subject_id, from_user, body, status | Polymorphic |
| profiles | user_id or org_id, headline, disciplines, commodities | Experts |
| consultations | fields from form, status, assigned_staff | Conversion object |
| orders | type, status, client_id, service/listing/profile refs | Delivery spine |
| order_artefacts | order_id, path, published_at | Deliverables |
| reviews | order_id, rating, body, public_consent | Step 4 |
| payments | order_or_consultation, psp, method, amount, status, psp_ref | Webhooks |
| shortlists | sourcing_order_id, profile_id, client_decision | Expert sourcing |
| pages / articles | slug, body, status | CMS |
| audit_logs | actor, action, subject, meta | NFR-06 |

## 6. Mineral inventory to seed

Seed data is a requirement. Figures below are from the mock-up and must be cited, not presented as APXTRACT assays. Toponyms corrected where the mock-up is clearly in error.

### Metals and energy-transition commodities

| Commodity | Districts (as given / corrected) | Reserves / notes in mock-up |
|---|---|---|
| Beryllium (Be) | Ntungamo (Kazumu), Bushenyi (Mutaka), Kanungu (Bulema), Rukungiri (Ishasha), Mubende (Mbale Estate), Mukono (Lunya) | Exploration required |
| Copper (Cu) | Kasese, Kotido, Bushenyi, Mbarara | 6.5 Mt @ 1.77% Cu; 1.7% at Boboong; Kitaka & Kampono need evaluation |
| Cobalt (Co) | Kasese | 5.5 Mt @ 0.17% Co |
| Gold (Au) | Buhweju, Bushenyi, Kanungu, Kabale, Kisoro, Rukungiri, Busia, Mubende, Kassanda, Moroto, Karamoja, West Nile | Indicative ounces by region - treat as unverified until sourced |
| Iron ore (Fe) | Kabale, Kisoro, Kanungu, Hoima, Moroto, Kotido | 326.77 Mt @ 40–65% Fe SW; 11 Mt East |
| Lead (Pb) | Mbarara, Kamwenge, Isingiro | Exploration required |
| Zinc (Zn) | Kamwenge | Exploration required |
| Lithium (Li) | Kabale, Ntungamo, Mukono, Mubende | Exploration required |
| Nickel (Ni) | Ntungamo, Isingiro, Kitgum, Lamwo, Arua, Masindi | Demand note: 3.5 Mt (2024) → 4 Mt (2030) global - staff-sourced |
| Columbite-tantalite | Ntungamo, Bushenyi, Kanungu, Kisoro, Wakiso, Mukono, Tororo, Manafwa, Kotido | Nb 130 Mt @ 0.20% Tororo; other local estimates as given |
| Cassiterite / tin (Sn) | Ntungamo, Isingiro, Kabale, Kisoro | Mwerasandu 0.35% Sn; Kikagati 0.38%; Bulunga 0.2% |
| Titanium (Ti) | Manafwa, Tororo | Exploration required |
| Tungsten / wolfram | Kabale, Kisoro, Mubende, Rakai | > 28.4 Mt @ 0.15–4% SW |
| Manganese (Mn) | Kyenjojo | Exploration required |
| REE | Manafwa, Tororo, Bugiri, Bugweri, Iganga | 73.6 Mt @ 0.32% La₂O₅ Tororo *(SME to confirm; likely La₂O₃)* |
| Uranium (U) | Ssembabule, Kiboga, Buhweju | Preliminary exploration |
| Silver (Ag) | Not given - data gap | Exploration required |
| Chromite | Moroto | Unknown reserves @ 45.3% Cr₂O₃ |

### Industrial minerals, stone, and geothermal

| Commodity | Districts | Reserves / notes |
|---|---|---|
| Bentonite | Hoima, Buliisa (corrected from "Bullish"), Ntoroko, Bukwo | > 1 Bt Hoima; 5 Mt Rukungiri |
| Diatomite | Nebbi | Exploration required |
| Graphite | Kitgum | 24.5 Mt measured 6–8% C; 3.3 Bt inferred |
| Gypsum | Ntoroko, Kiruhura, Kasese | 2 Mt at Kibuku *(SME to confirm district)* |
| Feldspar | Kanungu, Rukungiri, Mitooma, Ntungamo, Mukono | Exploration required |
| Limestone | Not listed - reserves given for Kasese & Kamwenge | 14.5 Mt Kasese; 11.6 Mt Kamwenge |
| Marble | Moroto, Kaabong, Moyo | > 1 Bt Karamoja |
| Kaolin | Mitooma, Wakiso, Rakai | 2.8 Mt Mutaka; 1 Mt Kisai |
| Phosphates | Tororo, Manafwa, Napak | 230 Mt Sukulu @ 13.1%; 50 Mt Bukusu @ 12.8% |
| Pozzolana | Kapchorwa, Rubirizi, Tororo, Bulambuli, Kabarole | Abundant, unqualified |
| Salt | Hoima, Kasese | 22 Mt Katwe / Kasenyi |
| Silica sand | Masaka, Kalungu, Mukono | Koome 99.95% SiO₂; Bukakata 2 Mt; Malembo 27 Mt @ 99% |
| Vermiculite | Tororo, Manafwa | 54.9 Mt Manafwa |
| Granite | Mbarara, Mubende, Luweero, Kisoro, Kachumbala, Mukono, Nakasongola | Unestimated |
| Geothermal | Hoima, Bundibugyo, Kasese, Pakwach, Rukungiri, Rubanda, Sheema, Kabarole, Kabale, Amuru + rift cluster | 1,500 MWe / 6,000 MWth across 27 areas (as stated) |

### Editorial rules for seed data

- Do not display weapons-oriented product uses on public profiles.
- Correct Wolfgang → wolfram/wolframite, Bullish → Buliisa, Kabaale → Kabale.
- Gold ounce totals are marketing-scale; require a source before they appear as facts.
- Prices from the mock-up (e.g. Be $1,193.25/kg, Cu $9.813/kg, Co $26.40/kg) are snapshots - replace with the feed on first successful job, do not hard-code.

## 7. MVP acceptance (definition of done)

The public MVP is accepted when all of the following are true in production, not only on a staging laptop.

1. Every Must requirement in §4 has a passing QA record against its acceptance bullets.
2. All mineral profiles from §6 exist, with corrected toponyms and citations or an explicit "exploration required" state.
3. Consultation form creates a staff-visible record and an email.
4. A seeded professional, a seeded listing, and a seeded service package can be completed through browse → enquire/book.
5. Price widgets for the configured commodities show source + timestamp, including stale.
6. Unauthenticated users cannot publish listings or see private KYC documents.
7. NFR-01 (mobile), NFR-04 (accessibility sample) and NFR-11 (search-engine-readable pages, checked with JavaScript disabled) signed off.
8. Backups restored successfully in a drill (NFR-07).

**Change control:** New Must items require product-owner written approval and a roadmap phase assignment. Engineers do not promote Could items by surprise. The stack (Laravel, Livewire, MySQL) is not renegotiated per feature.

*End of APX-PLAN-2026.09-02.*
