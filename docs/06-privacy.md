# APXTRACT: Privacy and data protection

| | |
|---|---|
| Version | 0.2 |
| Date | 17 December 2026 |
| Laws | Uganda Data Protection and Privacy Act 2019 (DPPA) and its 2021 Regulations; EU GDPR where we serve people in the EU |
| Code | `config/privacy.php`, `App\Support\PersonalData`, `apx:prune-personal-data`, account page "Your data" |
| Tracker | T-31 (notices), P3 (KYC) |

> **Not legal advice.** This is the engineering team's record of what the platform does with personal data. Counsel must review it, and the public notices built from it, before launch. Section references to the DPPA are to be confirmed by counsel.

This file is our record of processing activities (GDPR Art. 30; DPPA duty to keep records and register as a data collector and processor). When a feature starts collecting new personal data, or a retention period in `config/privacy.php` changes, update this file in the same commit.

## 1. Controller

| | |
|---|---|
| Controller | APXTRACT, Kampala, Uganda |
| Contact | Settings → General → *Privacy contact email* (default privacy@apxtract.com; the mailbox must exist before launch). Used everywhere the notice gives a privacy contact (T-32) |
| Data protection officer | Settings → General → *Data protection officer* and its email: once appointed, the privacy notice names them (T-32). **To do:** appoint one |
| Supervisory authority | Personal Data Protection Office (PDPO), Uganda. EU lead authority: TBD if we establish in, or target, the EU |

## 2. Processing activities

Lawful basis wording: GDPR article first, then the nearest DPPA ground. The DPPA starts from consent (s.7(1)) and lists exceptions in s.7(2), such as performance of a contract the person is party to and compliance with a legal obligation. It has no general "legitimate interests" ground, so counsel should confirm the DPPA basis for the rows marked †.

| Activity | People | Data | Purpose | Lawful basis | Retention | Recipients / processors | Transfers outside Uganda |
|---|---|---|---|---|---|---|---|
| **Accounts** (built) | Registered users | Name, email, password hash, email verified date, 2FA secret and recovery codes (encrypted), roles, optional profile photo (cropped in the browser, re-encoded as WebP without EXIF or location; public URL, shown to the team and people they work with) | Sign-in, account security, roles and permissions | GDPR 6(1)(b) contract. DPPA s.7(2) performance of a contract | Until the user deletes the account. Unverified accounts: 30 days | Hosting (TBD, P0-18); email provider for verification and resets (TBD); Redis for sessions (self-hosted) | TBD with hosting choice |
| **Sign in with Google or X** (built, D-18) | Users who choose it | Name, provider email, provider user id, when last used. No tokens, no avatar | Create the account and sign in | GDPR 6(1)(b) contract. DPPA s.7(2) contract | With the account; removed when disconnected or the account is deleted | Google LLC or X Corp. as independent controllers of their own sign-in | Provider-side (US); no data sent by us beyond the OAuth exchange |
| **Invitations** (built, T-14) | People invited by staff | Email, optional name, role, who invited them | Send the invitation and create the account | GDPR 6(1)(f) legitimate interest in staffing the platform. DPPA s.7(2) | Deleted 90 days after the invitation is used, revoked or expired | Email provider; staff with invitation permissions | TBD with hosting choice |
| **Role requests** (built, FR-111) | Users asking for a role | Role, the note they write, the decision and reason | Decide who may work on the platform | GDPR 6(1)(b) contract. DPPA s.7(2) | With the account; erased when the account is | Staff with `roleRequests.decide` | TBD with hosting choice |
| **Consultation requests** (built, FR-60, FR-63) | Guests and users | Name, work email, optional phone, service, professional wanted, free-text project details, optional files (up to 5 PDFs or images, on the private disk; only the client and team members with consultation access can open them), preferred time, online or in person with the district, link to account | Answer the request and run the consultation | GDPR 6(1)(b) steps before a contract at the person's request. DPPA s.7(2) contract | Anonymised 24 months after last update, or at once when the user deletes the account. Team notes, owner and booked time (FR-61) are kept with the request | Hosting; email provider; staff with consultation permissions | TBD with hosting choice |
| **KYC** (built, off until the DPIA, FR-112, D-23, D-34) | Anyone who chooses to verify; required to sell or offer services | Selfie, identity document, proof of address (may be a bank statement), company registration, licence numbers. Compared by eye: no face recognition | Verify sellers and professionals, publish listings | GDPR 6(1)(b) contract; 6(1)(c) legal obligation where licensing law requires checks. DPPA s.7(2) contract / legal obligation | TBD before P3. Run a DPIA first | Hosting; object storage (TBD, P0-16); Meilisearch (self-hosted) for public listing text only, never KYC files | TBD |
| **Listings** (built, FR-41) | Listers | Title, description, district, price, photos, video, PDF reports, link to account | Show the listing on the marketplace once approved | GDPR 6(1)(b) contract. DPPA s.7(2) contract | Until the lister deletes it (30-day trash, D-10), or at once when the account is deleted | Hosting; the public, once approved; staff with listing permissions | TBD with hosting choice |
| **Enquiries** (built, FR-44) | Buyers, guests | Name, email, optional phone, message, listing or expert profile, question or hire request, link to account | Pass an enquiry to the lister | GDPR 6(1)(b) steps before a contract. DPPA s.7(2) contract | Unconfirmed guest enquiries: 30 days. Confirmed: TBD (proposal: 24 months, as consultations). At once when the sender deletes their account | Hosting; email provider; the lister who receives it | TBD |
| **Expert and company profiles** (built, FR-50, FR-51) | Professionals and companies | Name, title, about, disciplines, commodities, districts, languages, qualifications, certifications, memberships, projects, fees, availability, links, public PDFs, company logo, company memberships. The account photo is shown. Email and phone are not shown | List the professional in the experts directory once staff approve it (D-32) | GDPR 6(1)(b) contract. DPPA s.7(2) consent given by publishing | Public while live; removed with the account (exported under `profiles`) | Hosting (TBD) | TBD with hosting choice |
| **Exchange orders and chat** (built, FR-73 to FR-76) | Buyers and sellers | Order terms and their history, chat messages with photos, PDFs (often assay reports, waybills) and voice notes (a recording of the speaker's voice, used only as a message, never to identify anyone), ratings and comments, blocks, reports. Messages with phone numbers, emails or links are flagged | Agree and carry out a sale, keep the trail and audit record of each trade, settle disputes | GDPR 6(1)(b) contract; 6(1)(f) legitimate interest in an audit trail and in preventing fraud; 17(3)(e) legal claims. DPPA s.7(2) contract. **Counsel to confirm** for keeping without limit | **Kept for good** (D-30). On account erasure: open orders cancelled and stock returned, the account removed and its id cleared; messages, files and ratings stay, marked as from the buyer, seller or staff | The other party; staff with `orders.view` all or `orders.resolve`; hosting | TBD |
| **Recorded payments** (built, FR-86) | Buyers and sellers on the exchange | The seller's bank account or card payment instructions, amounts, the date paid, bank or card references, proof (transfer confirmations, card receipts), who confirmed and when | Show the buyer where to pay, keep the record of each payment, settle disputes | GDPR 6(1)(b) contract; 6(1)(f) audit trail and fraud prevention. DPPA s.7(2) contract | Kept for good with the order (D-30) | The other party; staff who see the order; hosting | TBD |
| **Service orders** (built, FR-70, FR-71) | Clients, experts and staff who deliver | What is asked, messages and files on the timeline (deliveries may hold site data and reports), price, dates, the client's rating and feedback, consent to quote it | Run and record the work | GDPR 6(1)(b) contract. DPPA s.7(2) performance of a contract | Kept as the record of the work. When a client erases their account, open requests are cancelled and the order stays without the link to them | Hosting (TBD) | TBD with hosting choice |
| **Text messages** (built, FR-130) | Users who add a mobile number and agree | Mobile number, when they agreed, and each text sent: number, wording, status, cost, Africa's Talking's message id. Agreeing and withdrawing are in the audit log | Send the updates the person chose to get by text (order and service order steps, bookings, decisions) | GDPR 6(1)(a) consent, withdrawn on the account page. DPPA s.7(1) consent | Number: with the account until removed or the account is erased. Text log: `notification_days` (180), and erased with the account | Africa's Talking (SMS delivery, processor; agreement to sign before switching on) | Kenya (Africa's Talking). Safeguards to confirm with counsel before switching on (DPPA s.19) |
| **Online payments** (built for invoices and exchange orders, FR-80, FR-85, D-35) | Clients who pay an invoice, and buyers who pay an exchange order, online | Amount, currency, the invoice, our reference, Pesapal's tracking id, payment method, masked card or account number and confirmation code as Pesapal reports them, refund requests with who asked and why. No card numbers: the person pays on Pesapal's page. Name, email and phone (if on the account) are sent to Pesapal with the order | Take payment, keep accounts | GDPR 6(1)(b) contract; 6(1)(c) accounting records. DPPA s.7(2) contract / legal obligation | With the invoice, as accounting law requires (to confirm, usually several years); kept when the account is erased, without the account link | Pesapal (payment processing, a separate controller for the payment itself); hosting | Pesapal's processing location to confirm with Pesapal and counsel |
| **Payouts** (built, FR-84, FR-85) | Sellers and providers APXTRACT holds money for | Bank account for payouts (account name, bank, branch, number, SWIFT), encrypted at rest and shown only to people with `payouts.send`; each payout: amount, commission kept, bank reference, who sent it and when (a copy of the bank details as sent is kept, encrypted) | Pay people what we hold for them, keep accounts | GDPR 6(1)(b) contract; 6(1)(c) accounting records. DPPA s.7(2) | Bank details: until the person changes them or the account is erased. Payout records: with the order, as accounting law requires | Hosting; the paying bank | Uganda (bank) |
| **Platform settings** (built) | Staff who change settings | Who changed which setting and when, old and new values (audit log); the contact email, phone and address the organisation publishes | Run the platform; accountability for changes | GDPR 6(1)(f) legitimate interests. DPPA s.7(2) | Settings until changed; their audit rows as the audit log | Hosting | As hosting |
| **Audit log** (built, NFR-06) | Users and staff who act | Actor id, action, subject, meta, IP address, user agent | Security, accountability for publishing, KYC, prices, payments and roles | GDPR 6(1)(f) legitimate interests (security, accountability) † | Rows kept. IP and user agent cleared after 90 days | Hosting | TBD |
| **List exports** (built, T-15) | Staff and admins who export; the people in the exported list | Whatever columns the list holds (for example names, emails, roles, consultation details) | Let staff work on a list in a spreadsheet | GDPR 6(1)(f) legitimate interests (running the platform) † | Small exports download at once and are not kept. Big ones (over `exports.now` rows) are stored on the private disk for 7 days, then deleted with their row; only the person who asked can download, while they hold the export permission. Every export and download is in the audit log | Hosting | TBD |
| **Server logs and sessions** (built) | All visitors | IP, user agent, URL, time; session id and CSRF token cookies | Run and secure the site | GDPR 6(1)(f) legitimate interests (security) † | Sessions: until expiry (`SESSION_LIFETIME`). Logs: TBD with hosting (proposal 14 days) | Hosting; Redis (self-hosted) | TBD |
| **Mines register** (planned, P4) | Mine owners and operators | Name, place, operator, who consented and when | Show mines that agreed to be listed | Consent | Until consent is withdrawn | Hosting; the public, once published | TBD |
| **Commission, payouts and disputes** (planned, P5) | Clients, providers | Amounts, commission, payout account reference, dispute reasons and files | Pay providers, settle disputes, keep accounts | GDPR 6(1)(b) contract; 6(1)(c) tax records. DPPA s.7(2) contract / legal obligation | As payments | Payment provider (TBD); hosting | TBD |

Self-hosted components (Meilisearch, Redis, MySQL) run on our own servers and are not separate processors; the hosting company is. Fonts and images are self-hosted; the site makes no third-party requests from the browser.

## 3. Rights of data subjects

| Right | How we fulfil it |
|---|---|
| Access and portability | Account page → **Download my data**: a JSON file with profile, roles, consultation requests and the user's audit-log rows. Secrets (password hash, remember token, 2FA secret, recovery codes) are left out. Each export is audit-logged (`user.data_exported`) and limited to 3 an hour. Guests ask by email. |
| Erasure | Account page → **Delete my account**: needs the current password and a tick-box. The account is **hard-deleted** (an erasure request, not D-10 archiving). Consultation requests are anonymised and kept for counts; roles, sessions and reset tokens are removed; audit rows keep no actor. One audit row `user.deleted` records only the old user id. Guests ask by email. |
| Rectification | Account page → Profile form (name, email; a changed email is re-verified) and profile photo (add, replace, remove). Other data by email. |
| Objection, restriction, withdrawal of consent | By email to the privacy contact; handled by staff. |
| Complaints | To us first, then the PDPO (or an EU authority where GDPR applies). |

We answer within 30 days (GDPR Art. 12(3); DPPA and 2021 Regulations timelines to be confirmed by counsel), free of charge, after confirming the requester's identity.

## 4. Retention schedule

Applied daily at 03:15 by `php artisan apx:prune-personal-data` (scheduled in `routes/console.php`). Values live in `config/privacy.php`; keep this table in step.

| Data | Rule | Config key |
|---|---|---|
| Consultation requests | Anonymise (name → "Deleted user", email → `deleted-{id}@invalid`, phone, details, files, preferred time and district removed, account link cleared) when `updated_at` is older than 24 months. Requests deleted from the trash take their files with them | `consultations_months` = 24 |
| Audit log network details | Clear `ip` and `user_agent` on rows older than 90 days. The rows stay (NFR-06); this is the only change ever made to audit rows | `audit_network_days` = 90 |
| Unverified accounts | Delete accounts whose email was never verified, 30 days after sign-up, anonymising their consultations first | `unverified_account_days` = 30 |
| KYC files | Files of rejected, unanswered, expired or replaced checks deleted after `retention.kyc_rejected_days` (90 by default); the decision and reason stay. A verified check keeps its files while current | `kyc_rejected_days` = 90 |
| Deleted accounts | Removed at once on request (hard delete), with their identity checks and files, their profiles, the enquiries those profiles received, and company memberships | n/a |
| Exchange orders, chats, files and ratings | Kept for good as the trail of each trade (D-30); not removed when an account is erased | n/a |
| Text message log | Rows older than `notification_days` deleted; a person's rows go when their account is erased | `notification_days` = 180 |
| Backups | The daily encrypted backup (database and uploads) is kept 14 days, then deleted, here and on the off-site disk. Data erased or anonymised on the live site stays in backups until they age out; a restore must re-apply erasures made since the backup (re-run `apx:prune-personal-data` and repeat deletions recorded in the audit log). Readable only with `BACKUP_KEY`, kept off the server | `BACKUP_KEEP_DAYS` = 14 |
| Background export files | Deleted with their row 7 days after they are ready (unfinished or failed ones after a day), by `model:prune` for `App\Models\Export` at 03:30 | `Export::KEEP_DAYS` = 7 |

The command is idempotent and prints what it changed.

## 5. Personal data breaches

1. **Assess.** Whoever spots a possible breach tells the privacy contact at once. Establish what data, how many people, and whether it is still happening.
2. **Contain.** Revoke keys, rotate secrets, close the hole, preserve logs.
3. **Notify the regulator.** Notify the PDPO immediately (DPPA s.23). Where GDPR applies, notify the EU lead authority within 72 hours of becoming aware, unless the breach is unlikely to put people at risk.
4. **Notify people** when the breach is likely to put them at high risk: plainly, with what happened and what they should do.
5. **Log every breach**, including ones not notified: date, facts, effects, actions taken, and why we did or did not notify.

## 6. Cookies and browser storage

- **Necessary:** the session cookie, `XSRF-TOKEN` (CSRF protection), `remember_web_*` (only with "Remember me") and `apx_consent` (the visitor's choice). No consent needed.
- **Optional, behind consent (D-17):** analytics, marketing and maps. Only maps is used (D-28): the atlas map loads tiles from the OpenStreetMap Foundation, which receives the visitor's IP address and browser details; it sets no cookies. Map-server layers an admin adds in Settings → Maps and cadastre (FR-24) send the same details to that server when switched on, and the consent panel says so. A "Show the map" button on the map switches on that category alone. A cookie banner asks on the first visit; "Reject optional" is as prominent as "Accept all"; nothing is pre-ticked; choices last 180 days; "Cookie settings" in the footer reopens it; Global Privacy Control is acknowledged.
- **How to add an optional script:** list its cookies and provider on `/cookies` first, then gate it: on the server with `app(CookieConsent::class)->allows('analytics')`, and in the page as `<script type="text/plain" data-consent="analytics">`, which `resources/js/consent.js` activates when consent is given. Withdrawing consent reloads the page so the script stops.
- **Changing categories or purposes:** bump `PRIVACY_CONSENT_VERSION`; everyone is asked again.
- **Proof of consent** (GDPR Art. 7(1)): the cookie holds the choice, version and time. When the first optional cookie is added, also log each choice server-side (anonymous id, version, choices, time).
- **Theme preference** (light or dark) is kept in `localStorage`, never sent to the server.
- **No third-party requests.** Fonts and images are self-hosted.

## 7. Collection notices

- Consultation form: "We use these details only to answer your request. See our privacy notice." No consent tick-box: the basis is steps before a contract.
- Registration: "By creating an account you agree to our terms. We handle your data as described in our privacy notice."
- `/privacy` and `/cookies` pages carry the full notices (T-31).

## 8. Open actions

- [ ] Register with the PDPO as a data collector and processor (DPPA s.29) before launch.
- [ ] Appoint a data protection officer contact; set up privacy@apxtract.com.
- [ ] Sign a data processing agreement with each processor once chosen: hosting (P0-18), object storage (P0-16), email provider, payment provider (P5).
- [ ] Decide and document international transfers with the hosting choice (DPPA s.19 and GDPR Chapter V).
- [ ] Counsel to confirm the DPPA lawful basis for the audit log and server logs († above), and the response timelines.
- [ ] Legal review of the privacy notice, cookie notice and terms (T-31).
- [ ] Data protection impact assessment (DPIA) before KYC is built (P3); set KYC document retention. Cover the selfie, bank statements used as proof of address, encryption, who may open files, and deletion after a decision or account closure.
- [ ] Counsel to confirm keeping exchange order chats, files and ratings without limit, also after erasure (D-30), and the wording of the privacy notice, the order page and the account deletion screen that tells people so. Data minimisation still applies: the chat already warns against sharing contact details.
- [ ] Set server log retention with hosting (P0-18).
- [ ] Reconcile D-10 (soft deletes, 30-day trash) with erasure: self-service account deletion is a hard delete by design; staff deletions through the trash must also purge personal data when the trash is emptied.
