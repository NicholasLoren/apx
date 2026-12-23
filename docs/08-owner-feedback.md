# APXTRACT: Owner feedback, review and plan

| | |
|---|---|
| Version | 0.1, for review |
| Date | 17 December 2026 |
| Sources | Owner's "Marketplace Review Edits" (the long brief, **A**) and "My edits and queries" (**B**) |
| Decisions | D-23 to D-27 in [IMPLEMENTATION.md](IMPLEMENTATION.md) |

**Built so far (23 Dec 2026):** everything in this list. Step 1: T-40 (wording), FR-63 (consultation details) and FR-25 (cadastre link). Step 4: FR-14 (service categories), FR-35 (local buying prices), FR-123 (mineral news, typed in or drafted from news sources), FR-24 (geology layers, which need DGSM's data loaded), FR-83 (commission, off until legal advice) and FR-84 (payouts). The two policy-advisory activities (question 1 in §4) can be removed or kept by editing the service in Dashboard → Services. Requirement text is in [02-functional-requirements.md](02-functional-requirements.md). Priorities of new requirements are proposed and need the product owner's written approval (FRD §7, change control).

## 1. Remarks and where they go

| Remark | Source | Today | Plan |
|---|---|---|---|
| ASM support: "access to reliable markets", not "better prices" | B | Old wording | T-40 |
| Policy advisory: drop training for government; keep development partners and industry bodies | B | Old wording, and two activities aimed at regulators and local governments | T-40; the two activities are an open question (§4) |
| "Book a consultation" replaces "Book a geologist" | A | Both phrases in use | T-40 |
| Consultation: category, date and time, virtual or physical, fees | A | Name, email, service, details | FR-63 |
| Listing description, quantity, grade, price, files | A | Built (FR-41, FR-42) | Add verification status (FR-46). Contact stays through enquiries: moderators remove phone numbers and emails from listing text |
| Vetting of material | B | Moderation of the listing only | FR-46 |
| Register of mines | B | Mines appear only when listed for sale, lease or joint venture | FR-47 |
| Equipment suppliers join like professionals | B | Not planned | FR-55 |
| 22 expert categories, admins can add more; fuller profiles; "Contribution to Mining Communities and Professional Achievements" | A, B | Sample page | FR-50 (amended), FR-54 |
| 16 service categories | A | Two families, ten offerings | FR-14 |
| Providers add services, subject to approval | A | APXTRACT's own services only | FR-13 |
| Traceability is hard to deliver | B | Sold as a service | Offer advice, record-keeping and audit preparation. Never guarantee origin. Copy in T-40 |
| DGSM geological map; occurrences, deposits and licensed areas told apart | A | District-level map planned (FR-23) | FR-24 |
| Link to the official cadastre | A | None | FR-25 |
| Prices update automatically | A (weekly), B (real time) | Typed in by staff | D-25, FR-34. Real time wins |
| Local buying prices apart from benchmarks | A | Not planned | FR-35 |
| Mineral news, Uganda and East Africa | B | Not planned | FR-123 |
| KYC after sign-up | A | Planned for listers only | D-23, FR-112 (amended) |
| 5–10% commission, receipts, reconciliation | A | Deposits and packages only | D-26, FR-83, FR-84 |
| Refunds, complaints and disputes | A | Not planned | FR-72 |
| Activity and revenue reports | A | Queue overview only | FR-124 |
| Three dashboards | A | One dashboard (D-11) | D-24: stays one |

## 2. Answers to the owner's questions

**How are materials vetted? Do we hold stock?** No stock. Each listing shows which checks were made, by whom and when: seller identity, licence, assay or inspection. What is needed depends on the material, and admins set it per listing type and mineral group (FR-46). The site never says "vetted" without naming the check.

**Are registered mines listed?** Not today. Staff will add a mine after the owner agrees, and record that consent (FR-47).

**Can prices update on their own?** Yes, for minerals a provider covers. The rest stay manual (§3).

## 3. Price provider

Checked 17 December 2026 on the providers' own pages.

| | Metals-API | MetalpriceAPI | Metals.dev |
|---|---|---|---|
| Of our 10 priced minerals | 8: gold, copper, tin, cobalt, lithium, iron ore, tungsten, graphite | 6: the same without tungsten and graphite | 2: gold, copper |
| Plan with 10-minute updates or faster | Bronze, $39.99/month, 5,000 calls, 15 symbols a call | Basic, $12/month billed yearly, 10,000 calls | Copper, $1.79/month, 2,000 calls, 60 seconds |
| Public display on a paid plan | Allowed | Allowed | Allowed |

**Recommendation:** trial Metals-API Bronze. One call every 10 minutes is about 4,460 a month, inside the plan. Columbite-tantalite and beryllium were not found with any of the three and stay manual.

To settle before paying:

- **LME rights.** None of the three says whether its licence covers showing LME prices to the public. Search results suggest LME requires its own approval and fees, and that its rules change by July 2027; LME's current terms could not be opened. Get written confirmation from the provider and LME.
- **"Real time" has limits.** Metals-API's LME symbols are the day's official close and its LME 3-month symbols the previous day's. Show each price's own time, not the time we fetched it.
- **Units.** Its symbols page labels several industrial metals "per troy ounce". Compare every converted price with a second source before it goes live.
- **After cancelling**, Metals-API's terms end commercial use of data already fetched, which affects price history.

## 4. Still open

1. Policy advisory: remove "Training for regulators and inspectors" and "Workshops for district local governments", or keep them?
2. LME display rights (§3).
3. Can the payment provider split bank and card payments, and hold money until work is done? (Mobile money is out: D-31.) Flutterwave documents Uganda bank subaccounts and a commission per transaction; neither of these is confirmed.
4. Legal advice before APXTRACT holds money for others.
5. DGSM: map data and permission to publish it.
6. Address of the official cadastre portal, confirmed with the Ministry.
7. KYC document retention, and the DPIA (06-privacy §8).

## 5. Build order

| Step | Work | Waits for |
|---|---|---|
| 1 | Wording (T-40), consultation details (FR-63), cadastre link (FR-25) | Open items 1 and 6 |
| 2 | Roles (T-41), KYC (FR-112), vetting (FR-46) | DPIA, retention, private storage (P0-16) |
| 3 | Expert categories and profiles (FR-50, FR-54), suppliers (FR-55), mines register (FR-47) | Step 2 |
| 4 | Price feed (FR-34), local prices (FR-35), news (FR-123), catalogue and provider services (FR-14, FR-13), DGSM map (FR-24) | Open items 2 and 5; FR-13 needs step 2 |
| 5 | Orders (FR-70), payments (FR-80, FR-81), commission (FR-83, FR-84), disputes (FR-72), reports (FR-124) | Open items 3 and 4, merchant onboarding (T-30) |

The price feed depends on no other step, so it can move forward once open item 2 is settled.
