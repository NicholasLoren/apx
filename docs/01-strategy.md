# APXTRACT - Strategy

| | |
|---|---|
| Document code | APX-PLAN-2026.09-01 |
| Version | 1.1 |
| Date | 12 December 2026 |
| Classification | Internal planning pack |
| Stack constraint | Laravel · Livewire · MySQL |

> **Changes in 1.1:** stack constraint is now Laravel · Livewire · MySQL. The delivery team (§8) replaces the React engineer with a second Laravel engineer focused on Livewire and the UI component library. Step 1 of the sequence now names the component library. Everything else is unchanged from 1.0.

## 1. Purpose and product thesis

APXTRACT should be the place a serious actor goes to understand a Ugandan mineral, hire the right technical or compliance capacity, transact an asset or claim, and have the work delivered - with evidence a buyer or regulator will accept.

The source mock-up is not asking for a blog, a directory, or a generic mining consultancy website. It is asking for a category-defining platform at the intersection of professional services, commodity intelligence, and a two-sided marketplace, rooted in Uganda and aligned to OECD, ICGLR, CRAFT, and planetGOLD norms.

**Working mission:** Make mineral assets, expertise, and compliance discoverable, transactable, and investable.

**Vision (5 years):** APXTRACT is the default operating layer for responsible mineral development in Uganda and a recognized gateway for the Great Lakes region.

**Near-term north star:** A trusted Uganda platform where consultations are booked weekly, the atlas is cited, and at least one live asset or professional transaction path exists.

## 2. Problem and opportunity

Uganda's mineral endowment is real - gold belts, copper-cobalt at Kilembe, Sukulu phosphates and rare earths, graphite in Kitgum, marble in Karamoja, geothermal along the rift - but the market infrastructure around it is thin.

- **Information is scattered.** Reserve figures live in PDFs, consultant reports, and oral knowledge. Investors cannot scan commodities, districts, and indicative grades in one place.
- **Trust is expensive.** OECD due diligence, ICGLR certification, and responsible-sourcing evidence are still assembled by hand.
- **Capacity is hard to find.** Geologists, metallurgists, ESG specialists, and plant engineers are not indexed. Hiring is WhatsApp and reputation.
- **Assets do not have a shop window.** Mines, ore stockpiles, tailings, equipment, and claims trade informally. Photos, videos, and technical reports are not standardised.
- **ASM remains mostly informal.** Cooperatives that want to legalise have no packaged path: registration, governance documents, training, offtake.
- **Energy-transition demand** is pulling copper, cobalt, lithium, graphite, nickel, and REE. Uganda can only capture that if projects are visible, compliant, and staffed.

### Why now

The Mining and Minerals Act, 2022 reset the legal frame. Global offtakers want traceable supply. A single Ugandan platform that combines atlas + services + listings + network is still unoccupied. First credible mover sets the data model others will copy.

## 3. Six strategic pillars

Everything in the mock-up maps onto six pillars. If a feature does not serve one of these, it does not ship in v1.

| Pillar | Job | v1 proof |
|---|---|---|
| Intelligence | Be the atlas of Ugandan minerals with honest reserves and live global prices | 30+ profiles, district lists, as-of prices |
| Services | Package APXTRACT's core geology and governance work as buyable offerings | Catalogue + consultation + scoped order |
| Marketplace | Let owners list mines, ore, tailings, equipment, and claims for sale, lease, or JV | Moderated listings with media and documents |
| Network | Let professionals and companies publish capability and be hired | Verified profiles, inquiry, shortlist |
| Delivery | Sell managed project management and expert sourcing as products | Two funnels with booked calls |
| Trust | Make due diligence, ESG, and traceability visible in the product, not only in PDFs | Standards tags, KYC on listers, audit log |

## 4. Audiences and jobs-to-be-done

Design for these five primary audiences, not "everyone in mining."

| Audience | Job to be done | Success |
|---|---|---|
| Investor / offtaker | Judge whether a commodity, district, or asset is worth a site visit | Atlas + listing + request a pack / book a call |
| Project owner / miner | Procure geology, processing, ESG, or plant work without assembling a vendor list from scratch | Service order or sourced expert |
| Professional / firm | Be found for mineral work and show evidence of delivery | Profile views → inquiries |
| Asset owner | Put a mine, stockpile, dump, or claim in front of serious counterparties | Qualified inquiries on a listing |
| Cooperative / ASM | Formalize, train, and become offtake-ready | Formalization package + training booking |

Secondary audiences (government, lenders, communities) consume reports and stakeholder-engagement services but are not the home-page persona. Policy advisory is a service line, not the whole product.

## 5. Product architecture and information architecture

Public navigation should be short. The mock-up's long service lists live inside catalogue pages, not as 20 top-level links.

| Nav item | Contains | Primary CTA |
|---|---|---|
| Services | Core services + Corporate & governance, each with child offerings | Book consultation |
| Minerals | Atlas index, commodity profile, district filter, price strip | Request a briefing |
| Marketplace | Mines & dumps, equipment, claims / property - sale, lease, JV | List an asset / Enquire |
| Experts | Professionals and companies, skills, commodities, districts | Hire / Join as expert |
| Solutions | Project management + Expert sourcing | Schedule a call |
| Company | About, Help, standards we work to, Book consultation | Book |

### Client journey (canonical four steps)

1. **Browse and search** - categories, keywords, filters across services, minerals, listings, and experts.
2. **Get in touch / book a consultation** - structured form (name, phone with country code, work email, project type from the service list, narrative) plus a calendar or "we will call you" SLA.
3. **Place your order** - choose a package, a listed service, or request a custom offer; capture requirements and files.
4. **Review and approve** - delivery workspace, artefact download, and a required feedback step that feeds the expert graph.

Those four steps are the spine of the client product. Marketplace enquire and expert hire are parallel funnels that rejoin at consultation or order rather than inventing a fifth checkout.

## 6. Go-to-market

### Wedge

Launch Uganda-only. Do not generalize to DRC or Tanzania until the atlas is cited locally and at least twenty moderated listings exist. The wedge offer is: mineral intelligence you can trust, plus a geologist or compliance lead on a call this week.

- **Content engine:** one public profile per commodity in the mock-up, with districts, products, reserves as stated, and a live price. This is SEO and sales collateral.
- **Flagship services:** Field assessment & investment-grade reporting, OECD due diligence, ASM formalization. They convert faster than plant-installation.
- **Supply side seeding:** personally onboard 15–25 professionals and 8–12 listings before opening public upload. Empty marketplaces die.
- **Institutional:** DGSM publications as citations (never scraped as if they were APXTRACT's numbers). ICGLR / planetGOLD language on governance pages.
- **Channel:** LinkedIn and sector WhatsApp for professionals; consultation form and phone for clients; bank transfer and card for deposits (D-31).

### Positioning versus alternatives

| Alternative | Why it is not enough | APXTRACT difference |
|---|---|---|
| Consultancy brochure sites | No atlas, no marketplace, no network | Platform + delivery |
| Upwork / generic freelance | No mineral standards, no Uganda context | Vetted mineral graph |
| Commodity data vendors | Global prices without local geology | Price + district + service |
| WhatsApp deal-flow | No audit trail, no documents, no KYC | Moderated listings with files |

## 7. Trust, compliance, and content policy

Trust is a product feature. The mock-up's governance practice is the brand promise - OECD due diligence, supply-chain mapping, national law, ICGLR, CRAFT, planetGOLD, EIAs, and community engagement.

- Every service and listing can carry standard tags (OECD, ICGLR, CRAFT, planetGOLD, national law) that are assigned by staff, not self-asserted.
- Listers and professionals in paid or transacting states complete KYC (identity, company registration, optional mining licence number).
- Reserve and grade figures must show a source and as-of date. Where the mock-up says "exploration required", the UI says that in plain language - never a fake tonnage.
- Live prices show source, unit, purity basis, and timestamp. If the feed is down, the last good value is shown as stale, not blank and not invented.
- **Content policy:** public "products / uses" lists emphasise civilian and industrial uses. Dual-use or weapons applications are omitted or gated. District names are normalised (Buliisa not "Bullish"; wolframite not "Wolfgang").
- Uploads (images, video, reports) are scanned, typed, size-capped, and not public until moderation for mines, tailings, and claims.

## 8. How we achieve this (operating model)

Strategy fails when it is only narrative. Achievement is a staffing pattern, a content operation, and a delivery sequence.

### Delivery team (minimum)

| Role | Owns | Notes |
|---|---|---|
| Product owner (APXTRACT) | Scope, content truth, SME access | Domain veto on geology copy |
| Tech lead | Laravel / Livewire / MySQL architecture | Stack document is the default |
| Laravel engineer (backend) | Domain models, auth, listings, payments, jobs, integrations | Full-time from Phase 0 |
| Laravel engineer (Livewire / UI) | Livewire pages, APX UI component library, atlas, marketplace UX | Full-time from Phase 0 |
| Designer | Tokens, templates, listing/profile patterns, component specs | Heavy in Phases 0–2 |
| QA | Acceptance from the FRD | From Phase 1 |
| Geologist SME (part-time) | Mineral profiles, reserve wording | Cannot be guessed by engineers |
| Ops / moderator | KYC, listing queue, price-feed watch | From Phase 3 |

Both engineers work in one language and one codebase, so either can cover the other's area.

### Sequence (summary - detail in the roadmap)

1. **Foundation:** design system and APX UI component library, Laravel + Livewire app, MySQL schema, CI, auth.
2. **Trust shop-front:** services catalogue, About, Help, consultation booking.
3. **Magnet:** mineral atlas with structured profiles and live prices.
4. **Liquidity:** marketplace with media, documents, moderation.
5. **Supply of people:** professional and company profiles, inquiries.
6. **Money and delivery:** payments, orders, PM, expert sourcing.
7. **Harden and launch:** performance, SEO, backup, training, public cutover.

**Decision:** Content is on the critical path. Engineering cannot invent 30 mineral profiles or the About page. A parallel content track starts in week 1: normalize the mock-up tables, fix toponyms, write About/Help, and collect license to use reserve figures with citations.

## 9. Risks and metrics

| Risk | Likelihood | Mitigation |
|---|---|---|
| Empty marketplace | High | Seed listings and experts before public upload; concierge onboarding |
| Incorrect reserve or price data | High | Citations, SME review, stale-price UI, never interpolate missing tonnes |
| Illegal or disputed claims listed | Medium | KYC, licence fields, moderation, takedown SLA, geo-block if required |
| Payment failure (bank or card) | Medium | Use a Uganda-capable PSP; deposits for consultations only in v1 |
| Commodity API licence / downtime | Medium | Two sources, cache in MySQL, admin override |
| Scope collapse (building ERP + GIS + LMS) | High | FRD MoSCoW; PM and sourcing stay as funnels until Phase 5 |

### Success metrics

- **Leading:** consultation forms submitted, atlas session depth, listing-create starts, expert-profile completions.
- **Lagging (first two quarters after MVP):** booked consultations per month, live moderated listings, verified professionals, qualified marketplace inquiries, organic search landings on mineral pages.
- **Quality:** price-feed uptime, moderation turnaround < 2 business days, citation coverage on reserve statements.
- Do not vanity-track raw registered users without a role completion.

## 10. What we will not build in v1

- A full mine-planning, GIS, or resource-estimation engine. Modelling is a service, not a SaaS CAD tool.
- On-chain traceability or a token. Traceability in v1 is documents, mappings, and due-diligence workflows.
- Multi-country inventory. Schema may allow a country code; the product is Uganda.
- Native iOS/Android apps. Responsive web first.
- Automated financial models for royalties. Fiscal work is a service; the site captures the brief.
- Unmoderated file dumps. If it cannot be reviewed, it cannot be public.

Saying no is how the mock-up becomes a shippable system rather than a slide deck of aspirations. The FRD lists Could and Won't items so they are not "forgotten" - they are sequenced.

*End of APX-PLAN-2026.09-01.*
