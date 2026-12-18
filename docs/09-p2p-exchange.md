# APXTRACT: P2P exchange brief, review and plan

| | |
|---|---|
| Version | 0.1, for review |
| Date | 18 December 2026 |
| Source | "APXtract P2P Exchange: Master Platform Development Prompt" (the **brief**, §1 to §18 below refer to it) |
| Decision | D-29 in [IMPLEMENTATION.md](IMPLEMENTATION.md), awaiting review |

The brief turns the marketplace from listings with enquiries into an exchange: offers with trading terms, orders negotiated in an order chat, payment through a licensed partner with funds held until delivery, ratings, and disputes. Much of it is already planned. This document says what exists, what changes earlier decisions, what is new, and in what order it can be built. Nothing here is built yet. New requirements are proposed until the product owner approves them in writing (FRD §7, change control).

## 1. What the brief asks, and where it goes

| Brief | Today | Plan |
|---|---|---|
| §2 "P2P Exchange" menu: Buy, Sell, Services, Equipment, Tailings, My orders, My advertisements, Messages, History, Wallet, Disputes | Marketplace with browse and filters (FR-45); listings and enquiries in the dashboard | Public exchange pages for Buy and Sell by category; the personal items live in the one dashboard (D-11, D-24). "Wallet" becomes "Payments" (§3 below) |
| §3A Offer card: seller and verification, quantity and unit, price, location, min and max order, completion rate, payment methods, View / Chat / Buy now | Listing card: title, type, district, price | FR-48 (offer terms), FR-76 (reputation), FR-113 (verification badges) |
| §3B Sell: fixed or negotiable price, min and max order, delivery or collection, payment preferences; activate, pause, edit, delete | Listing form with price or "offers"; draft → review → live, withdraw (D-21) | FR-48. Pausing a live offer is new; editing a live offer still goes back to review (D-21) |
| §4 Minerals: gold form, purity, assay and lab, origin; grade, moisture, particle size; ownership and trading documents before approval | Type fields by listing type (FR-40), PDF reports (FR-42), moderation (FR-43) | FR-49 (specification sheets by commodity), FR-46 (checks shown on the listing). Required documents depend on FR-112 and private storage (P0-16) |
| §5 Tailings: tonnage, grade, previous process, particle size, moisture, test results, environmental and ownership papers, site access; buyers ask for more results and inspections | Tailings is a listing type | FR-49; requests for results and inspections are order chat actions (FR-74) |
| §6 Equipment: categories, maker, model, condition, capacity, year, new / used / refurbished / for hire | Equipment listing type with make, model, hours | FR-49 and FR-55 (suppliers) |
| §7 Services advertised by providers, quotes and agreements | APXTRACT's own catalogue (FR-10 to FR-14); providers' services planned (FR-13) | FR-13, with quotes as orders (FR-73) |
| §8 Order chat: text, images, PDFs, lab reports, voice notes, counteroffers, system messages, report and block | Enquiry per listing (FR-44); thread table planned (`inquiry_messages`) | FR-74. Enquiries stay for questions before an order |
| §9 Nine stages from offer to rating | Order object for services (FR-70), review and rating (FR-71) | FR-73 (marketplace order and negotiation), FR-75 (fulfilment), FR-76 (ratings) |
| §10 Payments through licensed partners, escrow-style holding, references, automatic confirmation, refunds, fees shown, commission | FR-80, FR-81, FR-83, FR-84; FR-82 says **no** escrow on mineral or mine sales | **Changes FR-82 and FR-83** (§2). FR-85 (protected payment). "Never paid on a screenshot" is already FR-80 |
| §11 My orders with ten statuses | FR-70 statuses (service orders) | FR-73 uses the brief's statuses for exchange orders; service orders keep FR-70's |
| §12 Five verification levels, badges, reputation | KYC skippable at sign-up (D-23, FR-112), vetting checks (FR-46) | FR-113 (levels by party type, limits by level) |
| §13 Dispute centre with evidence | FR-72 | FR-72 widened to exchange orders |
| §14 Admin dashboard: approvals, verification, orders, values, commission, payments, disputes, suspensions, reports | One permission-driven dashboard (D-11); moderation, users, queues built | Same dashboard; FR-124 reports gain exchange figures (FR-125) |
| §15 "Inspired by Binance P2P" | Approved APXTRACT design (D-04, D-06) | The order flow and offer table follow the familiar pattern; the look stays APXTRACT's own, as the brief itself asks |
| §16 Price reference, counteroffers, saved offers, favourite sellers, notifications, receipts, digital agreements, availability, geographic search, multi-currency, limits, payment APIs, fraud alerts, audit trail | Prices, notifications, audit log, district search exist | Price reference on offers and in the order (FR-48); saved offers and favourites (FR-77, Could); agreement PDF at confirmation (FR-73); fraud alerts (FR-113) |
| §17 All negotiation, ordering and payment stay inside APXTRACT; records kept | Contact through enquiries; moderators remove phone numbers from listings | Consistent. Retention for chats, orders and payment records goes into the privacy plan (06-privacy) before building |

## 2. What changes earlier decisions

These need the owner's decision before anything that depends on them is built.

1. **Paying for minerals, tailings and mines in APXTRACT.** FR-82 is "Won't": mineral and mine sales stay offline. The brief wants them paid through APXTRACT with funds held until delivery. Proposed: allow it for minerals, tailings and equipment through a licensed partner (FR-85); mines, claims and joint ventures stay offline as FR-82 says, because their value and paperwork do not fit a card payment or a simple bank transfer.
2. **Commission on goods.** FR-83 and D-26 charge commission on services only and never on mineral sales. The brief wants commission on every trade. Proposed: rates by trade type (services, minerals, tailings, equipment), each set by admins, within a range the owner fixes.
**Owner decision, 18 Dec 2026 (D-31):** no mobile money; banks and cards only. Large mineral lots are paid by bank transfer or letter of credit.

3. **No wallet holding money.** A balance users top up and spend is stored value, which normally needs a licence from the Bank of Uganda. Proposed: "Payments" shows payments, holds, releases, refunds and payouts held by the partner; APXTRACT never holds a balance. Counsel to confirm (open item 4 in 08).
4. **Gold and other minerals.** Trading minerals is licensed in Uganda, and dealers in precious metals usually have anti-money-laundering duties. If APXTRACT takes part in the payment, it may take on some of those duties. Before mineral payments open: counsel on which licences sellers and buyers must show, what APXTRACT must check and report, and whether gold needs a separate route. Until then mineral orders can be negotiated and confirmed in APXTRACT, with payment arranged between the parties and recorded as such.
5. **Real-time chat.** The stack is Laravel and Livewire (D-01, locked). Options: Laravel Reverb (first-party WebSockets, needs a long-running process on the server) or Livewire polling every few seconds (works on any host, a little slower and more requests). Proposed: polling first, Reverb when hosting allows it, without changing the screens.

## 3. Proposed requirements

| ID | Requirement | Priority (proposed) | Needs |
|---|---|---|---|
| FR-48 | **Offer terms.** Quantity available and unit, minimum and maximum order, fixed or negotiable price, accepted payment methods, delivery or collection, availability (live or paused). Shows the reference price where one exists (FR-31), labelled as a reference | Must | Nothing new |
| FR-49 | **Specification sheets.** Fields by commodity and type: gold (form, purity, content, weight, assay, lab and date, origin), other minerals (grade, analysis, moisture, tonnage, particle size), tailings (adds previous process, test work, site access), equipment (category, maker, model, condition, capacity, year, new / used / refurbished / hire). Admins set which documents a type needs before approval | Must | FR-46; private storage (P0-16) for ownership documents |
| FR-73 | **Exchange order and negotiation.** A buyer starts an order from an offer with a quantity inside the limits; either side proposes changes (price, quantity, delivery, payment terms), each recorded as a version; both confirm the same version; the order gets a reference and an agreement PDF. Statuses: Pending confirmation, Awaiting payment, Payment processing, Payment confirmed, Awaiting delivery, Under inspection, Completed, Cancelled, Disputed, Refunded | Must | Nothing new; payment statuses wait for FR-85 |
| FR-74 | **Order chat.** One private thread per order for buyer, seller and staff: text, images, PDFs, system messages for every status change, requests for results or inspection; report and block. Voice notes Could. Contact details in messages are flagged for staff | Must | Retention period for chats (06-privacy) |
| FR-75 | **Fulfilment.** Delivery, collection, inspection or service work recorded with documents; an inspection window the order sets; the buyer confirms receipt, or it completes when the window ends without a dispute | Must | FR-73 |
| FR-76 | **Ratings and reputation.** Both parties rate after completion. Profiles and offers show completed orders, completion rate, average response time in chat, rating, verification level and member since | Should | FR-73 |
| FR-77 | **Saved offers and favourite sellers**, with alerts | Could | |
| FR-85 | **Protected payment.** Payment to a licensed partner, tied to the order reference; held until the release conditions are met (buyer confirms, or the inspection window ends) or a dispute is settled; fees shown before paying; refunds by documented rules; every step audited. Replaces FR-82 for minerals, tailings and equipment if §2.1 is approved | Should | Partner chosen and onboarded (T-30), counsel (§2.3, §2.4) |
| FR-86 | **Recorded payment** (D-31, built). Until a partner holds payments: seller's bank or card details on the order, warned when changed; the buyer records date, reference and proof; the seller confirms receipt or says it has not arrived; no handover before confirmation, no cancelling after a payment is recorded; staff can record a refund | Should | Nothing new |
| FR-113 | **Verification levels.** Individual, business, mineral producer, equipment supplier, service provider; each lists its documents and checks; badges name the level; order value limits by level; alerts on unusual patterns for staff | Must | FR-112 (DPIA, retention, private storage) |
| FR-125 | **Exchange reports.** Trading volume and value by category, buyers and sellers, live offers, open and completed orders, commission earned | Should | FR-124 |

FR-13, FR-46, FR-55, FR-70, FR-72, FR-80, FR-81, FR-83 and FR-84 stay and are widened as described in §1.

## 4. Build order

| Step | Work | Waits for |
|---|---|---|
| A | Offer terms (FR-48), specification sheets without required documents (FR-49), "P2P Exchange" pages with Buy and Sell views and offer table, orders with negotiation and agreement (FR-73), order chat by polling (FR-74), fulfilment and completion (FR-75), ratings (FR-76). Payment is recorded as "arranged between the parties" | Approval of this plan; chat retention period |
| B | Verification levels and badges (FR-113), required documents (FR-49), checks on offers (FR-46), provider services (FR-13), equipment suppliers (FR-55), limits by level | Step 2 of [08-owner-feedback.md](08-owner-feedback.md): DPIA, retention, private storage |
| C | Protected payment (FR-85), commission by trade type (FR-83), receipts (FR-81), payments view, refunds and disputes that hold funds (FR-72), payouts (FR-84), exchange reports (FR-125) | Decisions §2.1 to §2.4, payment partner (T-30), counsel |

**Status, 18 Dec 2026:** step A is built (FR-48, FR-73 to FR-76 done; FR-49 without required documents). Public pages `/exchange` (Buy) and `/exchange/sell`, the "Exchange" menu in the header, orders under Work → My orders in the dashboard. Order chats are kept for good as the trail of each trade, also after an account is erased (owner decision D-30; counsel to confirm the wording users see). Payments are by bank and card only (D-31), and step A now includes recorded payment (FR-86): the seller gives bank or card details on the order, the buyer pays directly and records it with proof, and the seller confirms the money arrived before handing over.

Step A gives the full order flow from offer to rating without money moving through APXTRACT, so it is useful on its own and every later step adds to it rather than replacing it.

## 5. Questions for the owner

1. Approve paying for minerals, tailings and equipment through APXTRACT, with mines, claims and joint ventures staying offline (§2.1)?
2. Commission on goods: which trade types, and in what range (§2.2)?
3. Accept "Payments" in place of a wallet that holds a balance (§2.3)?
4. Who gives the legal advice on mineral trading and holding payments, and by when (§2.4)?
5. Chat by polling first, real time later (§2.5)?
6. Approve step A to start now?
