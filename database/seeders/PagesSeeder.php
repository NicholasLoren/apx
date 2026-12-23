<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Idempotent: the starting CMS pages (FR-122). About, the legal notices and
 * the standards statement (FR-04) carry the copy the site had in Blade;
 * Help Center articles (FR-03) describe what the platform does today. The
 * KYC and payments articles are left unpublished until those modules open.
 * A page that exists keeps every edit: only missing pages are created.
 */
class PagesSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->pages() as $sort => $page) {
            if (Page::withTrashed()->where('slug', $page['slug'])->exists()) {
                continue;
            }
            Page::create($page + ['sort' => $sort, 'section' => null, 'under_review' => false, 'published_at' => Carbon::parse('2026-12-14')]);
        }
    }

    private function pages(): array
    {
        return [
            ['kind' => 'page', 'slug' => 'about', 'title' => 'About APXTRACT',
                'summary' => 'APXTRACT brings Uganda\'s mineral information, a moderated marketplace and checked professionals into one place, based in Kampala.',
                'body' => <<<'MD'
Information about Uganda's minerals is scattered across old survey reports, ministry files and word of mouth. Buyers struggle to tell real material from rumour, and owners of ore, tailings and claims struggle to reach serious buyers.

APXTRACT puts it in one place: an atlas of every commodity in the national inventory with cited figures, a marketplace where every listing is checked before it goes live, and a network of geologists, lawyers and specialists our team has vetted.

We never invent numbers. Where the inventory says exploration is required, we say so; every resource figure carries its source.
MD],

            ['kind' => 'page', 'slug' => 'standards', 'title' => 'Standards we follow',
                'summary' => 'The responsible-sourcing standards and Ugandan law APXTRACT works to: OECD due diligence, ICGLR, CRAFT, planetGOLD and the Mining and Minerals Act.',
                'body' => <<<'MD'
APXTRACT connects buyers, sellers and professionals in Uganda's minerals sector. We hold our own work, and the listings we publish, to these standards.

## Ugandan law

The Mining and Minerals Act, 2022 and its regulations govern who may explore, mine, trade and export minerals. Listings must be lawful under it, and we may ask sellers for their licence before a listing goes live. Personal data is handled under the Data Protection and Privacy Act, 2019 (see our [privacy notice](/privacy)).

## OECD Due Diligence Guidance

The OECD Due Diligence Guidance for Responsible Supply Chains of Minerals from Conflict-Affected and High-Risk Areas sets out how to identify and manage risks such as conflict financing and serious abuses. Our traceability and compliance services follow its five steps.

## ICGLR Regional Certification Mechanism

Uganda is a member of the International Conference on the Great Lakes Region. Its Regional Certification Mechanism applies to tin, tantalum, tungsten and gold traded in the region.

## CRAFT

The Code of Risk-mitigation for Artisanal and Small-scale Mining Engaging in Formal Trade (CRAFT) helps artisanal producers show buyers that they manage risks and are improving. We use it in our support for artisanal and small-scale miners.

## planetGOLD

planetGOLD promotes mercury-free artisanal gold mining and access to formal finance and markets. Our artisanal mining support follows its approach and Uganda's commitments under the Minamata Convention on Mercury.

## What this means for listings

Every listing is checked by our team before it goes live. We refuse or take down listings that we believe break the law or these standards, and we may ask for documents at any time.
MD],

            ['kind' => 'page', 'slug' => 'project-management', 'title' => 'Project management',
                'summary' => 'A dedicated project manager who works as part of your team: one person accountable for budget, contractors, permits and reporting, from first visit to final report.',
                'body' => <<<'MD'
## Why work with an APXTRACT project manager

{cards}

- :hard-hat: **Industrial expertise**: Managers who have run exploration and mining work in Uganda, and know the contractors, laboratories and authorities.
- :clock: **Time saved**: One person chases contractors, permits and results, so your team can stay on decisions instead of follow-ups.
- :coins: **Cost savings**: No full-time hire for a project that runs in phases, and contractors chosen on competing quotes.
- :sliders-horizontal: **Customisation**: Scope, reporting and the people involved are fitted to your project, from a single field season to a full programme.
- :puzzle: **Integration with your team**: Your manager uses your tools and reporting lines, and joins your meetings as part of the team.
- :eye: **Transparency**: Budget against spend, schedule against plan, and photos from site in a monthly report, with every invoice on file.

## What your project manager does

{checks}

- A single accountable project manager
- Budget and schedule tracking
- Contractor selection and supervision
- Permits and reporting to the authorities
- Monthly reports with photos from site
- Health, safety and environment oversight

## Pricing

Quoted after a short call: you get a written scope, the people involved and a fixed or staged price before any work starts.

Need one piece of work rather than a whole programme? See our [core services](/services/core) and [corporate and governance services](/services/governance), or let us [find an expert](/services/expert-sourcing) for you.
MD],

            ['kind' => 'page', 'slug' => 'expert-sourcing', 'title' => 'Expert sourcing',
                'summary' => 'Tell us who you need. We find, check and interview geologists, surveyors, metallurgists and lawyers, and you hire from a shortlist.',
                'body' => <<<'MD'
## How it works

{steps}

- :file-text: **Describe the job**: Tell us the work, the place, the timing and the skills you need. We agree a short written brief with you.
- :list-checks: **Get recommendations**: We search our network, check credentials and references, interview the candidates and recommend a shortlist.
- :handshake: **Hire from the shortlist**: Meet the people you like, choose who to hire, and we set up the contract and payment.

## Why source through APXTRACT

{cards}

- :badge-check: **Checked professionals**: Registrations, qualifications and references are verified before anyone reaches your shortlist.
- :map-pinned: **Local knowledge**: People who know Uganda's geology, districts, languages and licensing, ready to work on site.
- :file-signature: **One contract, less risk**: Contract and payment run through APXTRACT, with a coordinator to step in if the work goes off track.

## Pricing

Sourcing is quoted once the brief is agreed, before any work starts. The contract and payment for the person you hire run through APXTRACT.

Rather hand over the whole programme? See [project management](/services/project-management), or [every service](/services).
MD],

            ['kind' => 'legal', 'slug' => 'privacy', 'title' => 'Privacy notice', 'under_review' => true,
                'summary' => 'How APXTRACT collects, uses, keeps and protects personal data, and how to use your rights under the GDPR and Uganda\'s Data Protection and Privacy Act 2019.',
                'body' => <<<'MD'
This notice explains what personal data APXTRACT collects, why, how long we keep it and what rights you have. It applies to this website and the APXTRACT dashboard. We follow Uganda's Data Protection and Privacy Act 2019 and, for people in the European Economic Area and the United Kingdom, the General Data Protection Regulation (GDPR).

## Who we are

APXTRACT, Kampala, Uganda, is the controller of the personal data described here. Contact us about privacy at [{contact.privacy}](mailto:{contact.privacy}). {contact.dpo}

## What we collect and why

| When | What | Why, and our legal basis |
|---|---|---|
| You create an account | Name, email, password (stored only as a secure hash), roles, two-factor settings if you turn them on | To run your account and keep it secure. Basis: contract. |
| You sign in with Google or X | Your name, the email the provider shares with us, and the provider's id for your account. We do not receive your provider password, and we keep no access tokens or profile photo. | To create your account and sign you in. Basis: contract. |
| You request a consultation | Name, work email, the service and professional you chose, your project details, the time you would like, and whether to meet online or in person (with the district) | To answer your request and prepare a quote. Basis: steps you asked for before a contract. |
| You take certain actions | An audit record of what was done, when, by which account, with IP address and browser type | Security and accountability for publishing, verification, prices, payments and role changes. Basis: legitimate interests in running a secure, trustworthy marketplace. |
| You ask for updates by text | Your mobile number, when you agreed, and the texts we sent you (number, wording, whether it arrived, cost) | To send the updates you asked for. Basis: consent, which you can withdraw on your account page at any time. |
| You receive payouts | The bank account you give for payouts (name, bank, branch, account number, SWIFT code), stored encrypted, and each payout we send | To pay you what we hold for you, and keep accounts. Basis: contract and our legal duty to keep accounting records. |
| You pay an invoice or an exchange order online | The amount, the invoice or order, and what Pesapal tells us: the payment method, a masked card or account number and the confirmation code. Your card details go to Pesapal, never to us | To take payment and keep accounts. Basis: contract and our legal duty to keep accounting records. |
| You use the site | A session cookie and a security token (see [cookies](/cookies)) | To keep you signed in and protect forms. Strictly necessary. |

When the marketplace, payments and identity checks (KYC) open, this notice will be updated before any new data is collected. We do not sell personal data, and we do not use it for advertising.

## Who we share it with

- APXTRACT staff who need it for their work, with access limited by role.
- Service providers who host and run the platform for us (hosting, file storage, email delivery), under contracts that require them to protect it. We will name them here once they are chosen.
- Africa's Talking (Nairobi, Kenya), only if you ask for updates by text: it receives your mobile number and the text of each message in order to deliver it.
- Pesapal, our payment service provider, only if you pay online: it takes the payment on its own page and receives your name, email and the amount.
- Google or X, only if you choose to sign in with them: they learn that you used their account to sign in to APXTRACT, under their own privacy policies.
- The OpenStreetMap Foundation, only if you allow maps: its tile servers receive your IP address and browser details when the atlas map loads, under its own privacy policy. If the map offers geology or licence-area layers from another map server (credited on the map), that server receives the same details when you switch the layer on.
- Authorities, where the law requires it.

If personal data is stored or processed outside Uganda, we will say where and use safeguards the law requires.

## How long we keep it

- **Accounts:** until you delete your account. Accounts whose email is never verified are deleted after {privacy.unverified_account_days} days.
- **Consultation requests:** anonymised {privacy.consultations_months} months after their last update, or at once if you delete your account.
- **Audit records:** kept for accountability, but the IP address and browser details are removed after {privacy.audit_network_days} days.
- **Text messages:** the record of texts sent is removed after {privacy.notification_days} days. Your number stays on your account until you remove it or delete your account.
- **Sessions:** end when you sign out or after a period without activity.

## Your rights

You can:

- **Get a copy of your data**: use *Download my data* on your [account page](/account).
- **Correct it**: edit your profile on your account page, or ask us.
- **Delete it**: use *Delete my account* on your account page. Your account is erased at once and your consultation requests are anonymised.
- **Object to or restrict** how we use it, or withdraw any consent you gave, by emailing us.
- **Complain** to Uganda's Personal Data Protection Office, or to the data protection authority where you live.

Email [{contact.privacy}](mailto:{contact.privacy}) for anything the account page does not cover. We answer within 30 days, free of charge, after confirming it is you.

## Security

Passwords are hashed, connections are encrypted, staff access follows permissions and is logged, and uploaded documents are stored privately. If a breach puts your data at risk, we will tell the regulator and, where the risk to you is high, we will tell you.

## Changes

We will post changes here with a new date. If a change matters to how we use your data, we will tell signed-in users before it takes effect.
MD],

            ['kind' => 'legal', 'slug' => 'cookies', 'title' => 'Cookies', 'under_review' => true,
                'summary' => 'The cookies and browser storage APXTRACT uses: only what is strictly necessary, with no analytics or advertising trackers.',
                'body' => <<<'MD'
APXTRACT uses cookies the site needs to work. Optional extras (analytics, marketing and maps) only ever run if you allow them in the cookie banner, and they are off until you do. We do not use analytics or marketing cookies yet. The only thing the site loads from another organisation is the atlas map, and only once you allow maps.

{cookie-settings}

## Necessary cookies

These cannot be switched off, because the site does not work without them. They are not used to track you.

| Name | Purpose | Lasts |
|---|---|---|
| `{session.cookie}` | Keeps you signed in and remembers your session. | {session.minutes} minutes of inactivity, or until you sign out |
| `XSRF-TOKEN` | Protects forms against cross-site request forgery. | Same as the session |
| `remember_web_*` | Only if you tick "Remember me" when signing in. | Until you sign out |
| `{consent.cookie}` | Remembers your cookie choices, so we do not ask on every page. | {consent.months} months, then we ask again |

## Optional cookies

| Category | Purpose | In use |
|---|---|---|
| Analytics | Counting visits and how pages are used, to improve the site | Not yet. We will list each cookie and provider here before it is used. |
| Marketing | Measuring campaigns and showing relevant content on other sites | Not yet. We will list each cookie and provider here before it is used. |
| Maps | Showing the atlas map. Map images come from the OpenStreetMap Foundation's tile servers, which receive your IP address and browser details. No cookies are set. | On atlas pages, once you allow maps. See the [OpenStreetMap Foundation privacy policy](https://osmfoundation.org/wiki/Privacy_Policy). |

## Browser storage

| Name | Purpose |
|---|---|
| `apx-theme` | Remembers light or dark mode if you choose one. Stays on your device; never sent to us. |

You can delete cookies and site data in your browser settings at any time. If you block the session cookie, you will not be able to sign in. See also our [privacy notice](/privacy).
MD],

            ['kind' => 'legal', 'slug' => 'terms', 'title' => 'Terms of use', 'under_review' => true,
                'summary' => 'The terms for using APXTRACT: the atlas, marketplace, expert network and services.',
                'body' => <<<'MD'
These terms apply to your use of APXTRACT. Full marketplace terms, including listing rules, fees and disputes, will be published before the marketplace opens.

## Information on the site

Atlas figures come from published and inventory sources and are cited where shown. They are information, not investment advice or a geological opinion on any property. Prices are indicative and are not an offer to buy or sell.

## Your account

Keep your sign-in details private and tell us if you think someone else has used your account. You are responsible for what you post. You can delete your account at any time from your account page.

## Listings and conduct

Listings must be accurate and lawful. We may refuse, remove or take down any listing, and suspend accounts that break these terms or the law, including mining, export and anti-money-laundering rules. See the [standards we follow](/standards).

## Professional services

Consultations and projects are governed by the written scope and quote we agree with you before work starts.

## Your data

We handle personal data as described in our [privacy notice](/privacy).

## Law

These terms are governed by the laws of Uganda.
MD],

            ...$this->help(),
        ];
    }

    /** Help Center articles (FR-03): [section, slug, title, summary, body, published]. */
    private function help(): array
    {
        $rows = [
            ['getting-started', 'create-an-account', 'Create an account and confirm your email',
                'Sign up with your email or with Google or X, then confirm your email to use the dashboard.', <<<'MD'
Anyone can browse the atlas, prices, marketplace and services without an account. You need one to list for sale, follow your consultations and enquiries, or work on APXTRACT as a professional.

## Sign up

1. Choose **Create account** at the top of any page.
2. Enter your name, email and a password, or choose **Continue with Google** or **Continue with X**.
3. We email you a link. Open it to confirm your address.

New accounts are client accounts. To list for sale or offer your services, ask for another role (see [Ask for a lister, professional or company role](/help/request-a-role)).

## Did not get the email?

Check your spam folder, then use **Send the link again** on the page you see after signing in. Accounts whose email is never confirmed are deleted after {privacy.unverified_account_days} days.
MD, true],
            ['getting-started', 'request-a-role', 'Ask for a lister, professional or company role',
                'To sell on the marketplace or offer your services, ask for a role from your account page. Our team reviews each request.', <<<'MD'
Every new account starts as a client: you can book consultations and send enquiries. To do more, ask for one of these roles:

- **Lister**: put ore, tailings, claims or equipment on the marketplace.
- **Professional**: appear in the expert network as a geologist, engineer, lawyer or other specialist.
- **Company**: represent a firm.

## How to ask

1. Open your [account page](/account).
2. Under **Work on APXTRACT**, choose the role and tell us in a few sentences about your work: your field, your company or what you plan to list.
3. Send the request. Our team reviews it and emails you when they have decided. If we turn it down, we say why.
MD, true],
            ['getting-started', 'your-data', 'Download or delete your data',
                'Get a copy of everything we hold about you, or delete your account, from your account page.', <<<'MD'
You control your personal data from your [account page](/account).

- **Download my data** gives you a file with the personal data we hold about you.
- **Delete my account** erases your account at once. Your consultation requests are anonymised, and your listings are removed.

Deleting cannot be undone. For anything else, write to [{contact.privacy}](mailto:{contact.privacy}). Our [privacy notice](/privacy) explains what we keep and for how long.
MD, true],
            ['consultations', 'book-a-consultation', 'Book a consultation',
                'Tell us about your project with the consultation form. A coordinator replies within one working day.', <<<'MD'
You can ask for help from any [service page](/services) or from [Book a consultation](/book). You do not need an account.

1. Give your name and work email, and a phone number if you would rather we call.
2. Choose what you need. On a service page this is already chosen for you.
3. Choose the kind of professional you need, if you know.
4. Describe the project: the mineral, the district and what you want to achieve.
5. Attach files if you have them: reports, licences, maps or photos, up to 5 PDFs or images of up to {uploads.document_mb} MB each. Only our team and you can open them.
6. Pick a date and time, and whether to meet online or in person. This is a request: your time is fixed once we confirm it.

A coordinator in Kampala reads every request and calls or emails you within one working day. If you are signed in, you can follow the request in your dashboard under **My consultations**.
MD, true],
            ['consultations', 'after-you-book', 'What happens after you book',
                'From your first call to a written quote: how a consultation turns into work.', <<<'MD'
1. **We call or email you** within one working day to understand the project.
2. **We agree the scope.** We introduce the specialist who would do the work and confirm what you need.
3. **You get a written quote** with the scope, the people involved and a fixed or staged price. No work starts, and nothing is due, before you accept it.

Some services offer [packages](/services) with a set scope. You can ask about a package from its service page, or describe something different and we prepare a custom offer.
MD, true],
            ['listing', 'list-for-sale', 'List ore, tailings, a claim or equipment',
                'How to create a listing, what it needs, and how it goes live after our team checks it.', <<<'MD'
You need a [lister role](/help/request-a-role) to list for sale.

## Create the listing

1. In your dashboard, open **My listings** and choose **New listing**.
2. Pick the type (ore and concentrate, tailings, a mine or claim, equipment, or industrial minerals), the minerals and the district.
3. Add a price, or choose to take offers, and the details buyers ask about first, such as grade and quantity.
4. Add photos, and any video or reports (see [Photos, videos and reports](/help/listing-media)).

You can save a draft and come back to it at any time.

## Send it for review

When it is ready, choose **Submit for review**. Our team checks every listing before it goes live. You are told when it is approved, or what to change if it is sent back.

A live listing can be withdrawn to a draft by you, or taken down by our team, with a reason, if it breaks our [terms](/terms) or the [standards we follow](/standards).
MD, true],
            ['listing', 'listing-sent-back', 'Why a listing is sent back or taken down',
                'What moderators look for, and how to fix a listing they returned.', <<<'MD'
Our team checks that each listing is accurate, lawful and clear. Common reasons to send one back:

- The photos do not show the material or item being sold.
- Grade, quantity or location is missing or does not match the reports.
- The seller does not appear to have the right to sell it.
- Contact details are written into the description; buyers reach you through **Contact the seller** instead.

The reason is shown on the listing in your dashboard. Edit the draft, then submit it again. A moderator never reviews their own listing.
MD, true],
            ['listing', 'listing-media', 'Photos, videos and reports on a listing',
                'The files a listing can carry, the size limits, and who can see sensitive reports.', <<<'MD'
- **Photos**: JPEG, PNG or WebP, up to {uploads.photos_max} per listing, each up to {uploads.photo_mb} MB and at least {uploads.photo_min_width} × {uploads.photo_min_height} pixels. Choose them from your device, or choose **Or use a photo from a link** and paste the address of a photo on a public website (only photos you have the right to use). You can crop and adjust each one as you add it. The first photo is the cover.
- **Video**: one MP4, up to {uploads.video_mb} MB.
- **3D model**: one .glb file (binary glTF 2.0, textures included) up to {uploads.model_mb} MB, shown in a viewer visitors can turn.
- **Reports**: PDF, such as assay certificates or a geologist's report, up to {uploads.document_mb} MB each (add up to 5 at a time).

Larger files are refused when you add them, with the reason. A profile photo can be up to {uploads.avatar_mb} MB.

Photos and video are public once the listing is live. You can mark a report as sensitive: then only signed-in visitors who accept the terms can download it, and every download is recorded.
MD, true],
            ['buying', 'send-an-enquiry', 'Send an enquiry to a seller',
                'Ask a seller about a listing. Guests confirm their email first, so sellers only hear from real buyers.', <<<'MD'
Open the listing and use the **Contact the seller** form. Give your name, email and, if you like, a phone number, then your question.

- **Signed in with a confirmed email?** Your enquiry goes straight to the seller, who replies to your email.
- **Not signed in?** We email you a link first. Your enquiry reaches the seller only after you open it. Enquiries that are never confirmed are deleted after 30 days.

APXTRACT does not hold money for private deals between buyers and sellers. Check the material and the seller's documents before you pay; our [field assessment service](/services/field-assessment-and-report) can help.
MD, true],
            ['kyc', 'identity-checks', 'Identity checks for sellers',
                'Why we check the identity of sellers and firms, and what you will need.', <<<'MD'
When identity checks are on, you verify once, in **Dashboard → Verify your identity**. Our team may also require a verified identity before listings and profiles can be published.

## What you need

- **An identity document**: national ID, passport or driving licence.
- **Proof of address**: a bank statement from the last three months, a utility bill or an official letter.
- **A selfie**, so we can match you to the document.
- **For a firm**: its name, registration number and registration documents, and its mining or dealer licence number if it has one.

## What happens next

Our team reviews your documents and either verifies you, asks for more information (saying what to fix), or rejects the check with a reason. You can send a new check after that. Once verified, a badge shows your level: see [Verification levels](/help/verification-levels). We remind you before your document expires.

Documents are stored privately. Only the staff who check them can open them, and every opening is recorded.
MD, true],
            ['payments', 'paying-for-services', 'Paying for services',
                'How invoices and receipts work for APXTRACT services, and how to pay online or by bank.', <<<'MD'
For work APXTRACT does for you, our team issues an **invoice** on your service order. It shows its number, the amount, any VAT, our bank details and the date to pay by.

1. Pay online: open the invoice and choose **Pay online**. You pay by card or bank on Pesapal's secure page; we never see your card details. When Pesapal confirms the money arrived, the invoice is marked paid and the receipt is emailed to you.
2. Or pay by bank transfer, using the invoice number as the reference. Our team records your payment when it arrives.
3. Either way, a **receipt** is then available on the invoice.

If you come back from Pesapal and the invoice still says *Waiting for payment*, do not pay again: Pesapal sometimes takes a few minutes to confirm.

Find your invoices on the service order and in **Dashboard → My money**. Open one to print it or save it as a PDF.

Orders on the exchange are paid differently: see [Paying for an order](/help/paying-for-an-order).
MD, true],
            ['getting-started', 'how-apxtract-works', 'How APXTRACT works',
                'A short tour of everything on APXTRACT: the atlas, the marketplace and exchange, experts and suppliers, services, and your dashboard.', <<<'MD'
APXTRACT brings Uganda's minerals sector into one place. Here is what each part does and where to start.

## Learn about minerals

- **[Mineral atlas](/atlas)**: every commodity in the national inventory, with where it occurs, the stated resource and its source, and the global price.
- **[Prices](/prices)**: global prices with their date and source, and local buying prices that buyers reported.
- **[Districts](/districts)** and the **[mines register](/mines)**: where minerals are found and which mines have agreed to be listed.
- **[Mineral news](/news)**: summaries of news about minerals in Uganda, each with its source.

## Buy and sell

- **[Marketplace](/marketplace)**: ore, tailings, claims, mines and equipment. Our team checks every listing before it goes live. See [List ore, tailings, a claim or equipment](/help/list-for-sale).
- **Orders**: ore, tailings and equipment offers with a price can be ordered online. Buyer and seller agree terms, then the buyer pays the seller directly by bank or card, and the order tracks each step to handover. See [Orders on the exchange](/help/exchange-orders).
- **Enquiries**: for anything else, ask the seller a question from the listing. See [Send an enquiry](/help/send-an-enquiry).

![The marketplace, with filters on the left and offers on the right](/images/help/marketplace.webp "The marketplace: filter by kind, mineral and district.")

## Find people and hire them

- **[Experts](/experts)**: geologists, lawyers, surveyors and other professionals and firms whose profiles our team reviewed.
- **[Suppliers](/suppliers)**: firms that sell or lease mining equipment.
- **[Services](/services)**: work APXTRACT delivers itself, from field assessment to project management. Order a package, ask for a quote, or [book a consultation](/book).

See [Find and hire an expert](/help/find-an-expert) and [Service orders](/help/service-orders).

![The experts directory with its filters](/images/help/experts.webp "The experts directory.")

## Your dashboard

Everything you do lives in your [dashboard](/dashboard): your listings, orders, service orders, saved offers, payments and notifications. See [Your dashboard](/help/your-dashboard).

## Trust and safety

- Our team checks listings and profiles before they go live, and lists each check it made on the listing.
- When identity checks are on, people verify once, and a badge shows their level. See [Verification levels](/help/verification-levels).
- APXTRACT does not hold money for trades between buyers and sellers. Pay only into the account the seller gives in the order, and never because of a message elsewhere.
- Every order has a chat that is kept for the record, and our team settles disputes.

Can't find what you need? Use the help icon at the top of any page, or [contact us](/book).
MD, true],
            ['getting-started', 'your-dashboard', 'Your dashboard',
                'What each part of your dashboard is for, and where notifications, saved offers and your money are.', <<<'MD'
![The dashboard overview, with the menu on the left](/images/help/dashboard.webp "Your dashboard: the menu on the left shows only what you can use.")

Open your dashboard from **Dashboard** at the top of any page once you are signed in. The menu on the left shows only what you can use.

{cards}

- :layout-dashboard: **Overview**: What needs you now, such as orders waiting for a reply or payment.
- :clipboard-list: **My trades**: Your exchange orders as buyer or seller, each with its chat. See [Orders on the exchange](/help/exchange-orders).
- :briefcase: **My service orders**: Work you ordered or were hired for. See [Service orders](/help/service-orders).
- :package: **My listings**: Your offers, drafts and listings in review. See [List ore, tailings, a claim or equipment](/help/list-for-sale).
- :wallet: **My money**: Payments you made and received, and your invoices. See [My money](/help/my-money).
- :bookmark: **Saved**: Offers you saved and sellers you follow. See [Save offers and follow sellers](/help/save-offers-and-follow-sellers).

## Notifications

The bell at the top shows what changed: a reply, a new order, a payment. Most also come by email; chat messages show in the bell only. **All notifications** keeps the full list.

## Help on every screen

The **?** icon at the top, and **How this works** under a screen's title, open the article for that screen.

![A screen's title with the How this works link under it](/images/help/help-link.webp "Every screen links to its article.")

## Your account

Your name, password, sign-in methods and email are under your name at the top right. From there you can also [download or delete your data](/help/your-data).
MD, true],
            ['buying', 'save-offers-and-follow-sellers', 'Save offers and follow sellers',
                'Keep offers you are interested in, follow sellers, and hear when prices drop or new offers appear.', <<<'MD'
Sign in, open an offer, and choose:

- **Save offer**: keeps it in **Dashboard → Saved**. We tell you when its price drops, or when a paused offer takes orders again.
- **Follow the seller**: we tell you when that seller's next offer goes live.

![The Save offer and Follow the seller buttons on an offer](/images/help/offer-save.webp "On an offer: save it, or follow the seller.")

Alerts appear in the bell and, unless our team has turned these emails off, by email. Remove an offer or unfollow a seller from **Dashboard → Saved** or from the offer itself, at any time. Sellers are not told who saved or follows them.

![The Saved page with saved offers and followed sellers](/images/help/saved.webp "Dashboard → Saved.")
MD, true],
            ['exchange', 'exchange-orders', 'Orders on the exchange: how they work',
                'From an offer to a completed order: agreeing terms, paying the seller, handover, inspection and rating.', <<<'MD'
Ore, tailings and equipment offers with a price can be ordered online. Each order has its own page in **Dashboard → My trades**, with a chat that keeps every step for the record.

![The Order card on an offer: quantity, price, payment method, handover and inspection days](/images/help/offer-order.webp "The Order card on an offer.")

{steps}

1. **Start an order.** On the offer, choose the quantity, payment method, how it changes hands and how many days you need to inspect it (up to 30). If the seller marked the price open to negotiation, you can propose your own.
2. **Agree terms.** The seller accepts or sends a counteroffer. Either side can counter until one accepts the terms on the table. The quantity is then set aside on the offer, and the order shows a date to pay by. You can print the agreed terms from the order.
3. **Pay the seller.** The seller adds their payment details in the order. You pay them directly, then record it in the order with its reference and proof. See [Paying for an order](/help/paying-for-an-order).
4. **Seller confirms the money arrived.** Only then does handover start. If it has not arrived, the seller says so and the order waits for payment again.
5. **Handover and inspection.** The seller records the handover. You confirm receipt, or raise a problem within the inspection days. See [Handover and inspection](/help/handover-and-inspection).
6. **Rate each other.** Once the order is complete, each side can rate the other once, from 1 to 5 stars.

## The order page

![An order page: the steps at the top, the chat on the left, the agreed terms and payment on the right](/images/help/order.webp "Each step is marked at the top; the chat keeps everything for the record.")

## Cancelling

Before terms are agreed, either side can cancel. After agreement and before any payment is recorded, either side can cancel with a reason. If the pay-by date passes without payment, both sides are told, and the seller may cancel. Once money may have changed hands, an order cannot be cancelled: [open a dispute](/help/order-disputes) instead.

## Limits

When identity checks are on, large orders may need one or both sides to verify further first. See [Verification levels](/help/verification-levels).
MD, true],
            ['exchange', 'paying-for-an-order', 'Paying for an order',
                'How to pay a seller safely, and how to record the payment so the seller can confirm it.', <<<'MD'
There are two ways to pay. If the order shows **Pay online**, you can pay APXTRACT by card or bank on Pesapal's page, and we hold the money until you confirm receipt: see [Protected payment](/help/protected-payment). Otherwise you pay the seller directly, by the method you agreed (bank transfer, card or letter of credit), as below.

1. Wait for the seller's payment details in the order. They appear on the order page, not in an email.
2. Pay the amount shown, by the pay-by date. Use the order reference in your payment.
3. Under **When you have paid**, give the date paid, your bank or card reference, and proof such as a transfer slip.
4. The seller checks their account and confirms the money arrived. Handover starts after that.

![The Payment card: the amount, the seller's bank details, a warning, and the form to record a payment](/images/help/order-payment.webp "The seller's details, and the form to record your payment.")

## Stay safe

- **Pay only into the account shown in the order.** If the seller changes their details, the order warns you. Check with the seller by phone before paying to a changed account: changed account numbers are the usual way payments are stolen.
- Never pay because of a message, email or call outside the order.
- Keep your proof of payment. It is your evidence if something goes wrong.

If the seller says the money has not arrived, check with your bank, then add the details in the chat. If you cannot agree, [open a dispute](/help/order-disputes).
MD, true],
            ['exchange', 'handover-and-inspection', 'Handover and inspection',
                'What happens after the seller confirms payment: handover, the inspection window, and completing the order.', <<<'MD'
Once the seller confirms the money arrived, they arrange handover as agreed in the terms (for example collection at site or delivery).

- **Seller:** when the material or equipment has changed hands, choose **Mark as handed over**. Add a note and files such as a weighbridge ticket or delivery note.
- **Buyer:** the inspection window starts, for the number of days agreed. Check what you received.
  - All good? Choose **Confirm receipt**. The order is complete.
  - A problem? [Open a dispute](/help/order-disputes) before the window ends.

If the window ends without a dispute, the order completes on its own. You can then rate each other.

![The Inspect and confirm card with the Confirm receipt button](/images/help/order-inspect.webp "After handover: confirm receipt, or raise a problem.")

![The Rating card on a completed order](/images/help/order-rating.webp "Once complete, rate each other.")
MD, true],
            ['exchange', 'order-disputes', 'Problems with an order and disputes',
                'What to do when something goes wrong with an agreed order, and how our team settles it.', <<<'MD'
Talk to the other side in the order chat first: most problems are solved there.

If you cannot agree, either side can open a dispute on an agreed order that is not finished: on the order, open **Something is wrong** (or **Cancel or dispute** before payment), give the reason (at least 20 characters), and choose **Open a dispute**. Add evidence in the chat, such as photos, assay results or bank statements.

![The Something is wrong section with a reason box and the Open a dispute button](/images/help/order-dispute.webp "Opening a dispute.")

Our team reviews the order, its chat and the evidence, and may ask both of you questions in the chat. Someone who is not involved in the order decides one of:

- **Completed**: the order stands.
- **Cancelled**: no money changed hands; the order ends.
- **Refunded**: the seller paid the buyer back, which our team records.

Both sides are told the decision and the reason. A cancelled or refunded order puts its quantity back on the offer.

APXTRACT does not hold the money, so we cannot move it for you. Our decision, and the record of the order, support any further step you take.
MD, true],
            ['exchange', 'order-chat-and-safety', 'Order chat, reporting and blocking',
                'How the order chat works, what our team sees, and how to report or block someone.', <<<'MD'
Each order has a chat between buyer and seller. Messages, files, voice notes and every step of the order are kept for the record and cannot be edited or deleted.

- **Attach** photos or PDFs, such as lab reports, up to {uploads.document_mb} MB each.
- **Voice note**: when it is turned on, record a message of up to {exchange.voice_max_seconds} seconds. Your browser asks to use the microphone the first time. Listen to it before you send it, or remove it.
- New messages appear by themselves while the page is open, checked every {exchange.chat_refresh_seconds} seconds.

![The order chat with system messages, both parties' messages and the message box](/images/help/order-chat.webp "The order chat.")

- **Contact details in messages** (phone numbers, emails, links) are not blocked, but our team can see them. Keep the deal in the order, where it is protected by the record.
- **Report a message** that is abusive or looks like fraud. Our team reviews it.
- **Block** someone to stop new orders between you. An open order and its chat stay, for the record.

Never pay because of a message asking you to use a different account or website. See [Paying for an order](/help/paying-for-an-order).
MD, true],
            ['listing', 'sell-on-the-exchange', 'Take orders on your offer',
                'Set up an ore, tailings or equipment listing so buyers can order it online, and handle the orders.', <<<'MD'
Ore, tailings and equipment listings can take orders. In the listing form, under the order terms, give:

- **Price and unit**, such as per tonne, and whether it is **open to negotiation**.
- **Available** quantity. It goes down as orders are agreed, and comes back if an agreed order is cancelled.
- Optionally the **smallest** and **largest order** you take.
- **Payment methods you accept**: bank transfer, card or letter of credit.

![The Trading terms card in the listing form](/images/help/listing-terms.webp "Trading terms in the listing form.")

Once the listing is live, buyers see an **Order** card. **Pause new orders** at any time without taking the listing down.

When an order arrives you are told by email and in the bell. Open it in **Dashboard → My trades** to accept, counter or decline, add your payment details once terms are agreed, confirm payments, and record the handover. See [Orders on the exchange](/help/exchange-orders).

Confirm a payment only once the money is in your account. A payment slip alone is not proof.
MD, true],
            ['listing', 'listing-checks', 'Checks on listings and required documents',
                'What our team checks before and after a listing goes live, and the documents some listings need.', <<<'MD'
Our team reviews every listing before it goes live. For some listings it also records specific checks, and each one shows on the listing with its date:

- **Identity**: who the seller is.
- **Licence**: a mining, dealer or export licence.
- **Assay**: assay results.
- **Inspection**: someone saw the material or equipment.

We never mark a listing as simply "vetted": the listing shows exactly which checks were made. If a check is withdrawn, it disappears from the listing.

![The Checks on this listing card, listing an assay and an inspection with dates](/images/help/offer-checks.webp "How checks show on a listing.")

## Required documents

Some kinds of listing need documents before you can submit them, such as an assay certificate for ore. The listing form tells you which ones, and you choose each document's kind as you upload it. Mark reports **sensitive** to show them only to signed-in visitors who accept your terms.
MD, true],
            ['network', 'find-an-expert', 'Find and hire an expert or supplier',
                'Search the network of professionals, firms and equipment suppliers, and hire them through APXTRACT.', <<<'MD'
- **[Experts](/experts)** lists professionals and firms, such as geologists, lawyers and surveyors. Filter by discipline, mineral and district.
- **[Suppliers](/suppliers)** lists firms that sell or lease equipment, with their live equipment offers.

Every profile is reviewed by our team before it goes live. A badge shows the person's verification level when identity checks are on.

![An expert's profile with the Contact or hire card](/images/help/expert-profile.webp "A profile: ask a question or hire from the card on the right.")

## Hire someone

Sign in, open a profile, and either order one of the services it offers, or choose **Hire** in the contact form and describe the work. They accept and agree a price and date with you, and the work runs as a [service order](/help/service-orders), with messages, deliveries and approval in one place.

Not sure who you need? [Book a consultation](/book) and our team can put together a shortlist for you.
MD, true],
            ['network', 'publish-your-profile', 'Publish your profile and services',
                'Create a profile as a professional, firm or equipment supplier, offer services, and get hired.', <<<'MD'
With a professional, company or supplier role (see [Ask for a role](/help/request-a-role)), open **Dashboard → My profile**.

1. Choose the kind of profile: individual professional, company, or equipment supplier.
2. Add your headline, disciplines (or for a supplier, the equipment you supply), minerals, districts you work in, experience, fees and a photo or logo.
3. **Submit for review.** Our team checks it and publishes it, or tells you what to change.

Once your profile is live, changes you save go live at once, and our team reviews them.

![The My profile screen with the profile form and its status](/images/help/profile-form.webp "Dashboard → My profile.")

## Services

Add services to your profile, each with what it includes, a price or "on quote", and a delivery time. Each service is reviewed before it shows. Changing the price or scope of a live service sends it back for review.

## Suppliers

A supplier profile shows your live equipment listings as products. Create those under **My listings**.

When someone orders a service or hires you, you are told. Accept with a price and date in **Dashboard → My service orders**. See [Service orders](/help/service-orders).
MD, true],
            ['network', 'service-orders', 'Service orders',
                'How ordered and hired work runs: acceptance, delivery, revisions, approval, closing and disputes.', <<<'MD'
A service order is any work done through APXTRACT: a package from our [services](/services), a quote, a provider's service, or someone hired from their profile. Each order has its own page in **Dashboard → My service orders**.

{steps}

1. **Submitted.** Our team, or the provider you chose, reviews what you asked for.
2. **Accepted.** They agree a price and a due date. Work starts.
3. **Delivered.** They deliver, with a note and files.
4. **Revision or approval.** Ask for a revision with comments, or approve the work. Approving asks for a rating and short feedback, and whether we may quote it publicly.
5. **Closed.** Once anything left, such as an invoice, is settled, the order is closed.

![A service order page: steps, what is asked, the timeline and the order details](/images/help/service-order.webp "A service order under way.")

Project management orders also have a workspace with milestones and weekly notes that the client can follow.

## Cancelling and disputes

You can cancel before work starts. Once work has started, either side can **open a dispute** with a reason and files. Someone on our team who is not involved decides: full refund, part refund or no refund, and both sides are told why. An order cannot be closed while a dispute is open.
MD, true],
            ['network', 'mines-register', 'The mines register',
                'Which mines are listed, what is shown, and how an owner adds or removes their mine.', <<<'MD'
The [mines register](/mines) lists mines whose owners agreed to be listed. Each shows its district and locality, its minerals, a short description, and the offers linked to it.

- The **operator's name** and the **exact location** show only if the owner agreed to share them.
- Our team adds a mine only after recording the owner's consent.

![A mine page with its minerals, district, operator and consent](/images/help/mine.webp "A mine in the register.")

## Add or remove your mine

[Contact us](/book) to add your mine. To take it down, tell us: it comes down at once, its exact coordinates are deleted, and your listings are unlinked from it.
MD, true],
            ['kyc', 'verification-levels', 'Verification levels',
                'What each verification badge means and how order limits depend on it.', <<<'MD'
When identity checks are on, your verified level shows as a badge on your offers, orders and profile:

![The Verify your identity screen showing a verified individual](/images/help/identity.webp "Your level, on Dashboard → Verify your identity.")

| Badge | What we checked |
| --- | --- |
| Verified individual | Your identity document and address |
| Verified business | The above, and your company's registration |
| Verified mineral producer | The above, and your mining or dealer licence number |
| Verified equipment supplier | A verified identity, and an equipment supplier role |
| Verified service provider | A verified identity, and a live expert or supplier profile |

## Order limits

Our team may set the largest order a person can agree at each level. If an order is over your limit, agreeing it asks you to verify further first, in **Dashboard → Verify your identity**. Businesses, producers, suppliers and service providers have no limit.
MD, true],
            ['payments', 'my-money', 'My money',
                'Where to see payments you made and received, and your invoices and receipts.', <<<'MD'
**Dashboard → My money** brings together:

- **Payments you made** on exchange orders, with their status, such as received once the seller confirms it.
- **Payments to you** as a seller.
- **Your earnings from service orders** you delivered.
- **Your invoices** and receipts for APXTRACT services, when invoicing is on.

- **Payouts to you**: money APXTRACT held for you, from buyers who paid online or clients who paid our invoice, and when it was sent. Add the bank account payouts go to under **Where payouts go**: see [Getting paid](/help/payouts).

Each line links to its order. Fees, when there are any, are explained in [Fees and commission](/help/fees-and-commission).

![The My money screen](/images/help/money.webp "Dashboard → My money.")
MD, true],
            ['team', 'team-moderation', 'Reviewing listings, profiles and services',
                'For the team: the review queues, what to check, and how to approve or send back.', <<<'MD'
Three queues, each in the dashboard menu and counted on the Overview and in the bell:

![The listing moderation queue](/images/help/team-moderation.webp "Listing moderation.")

- **Listing moderation**: listings submitted for review. Approve, or reject with a reason the seller sees. Approving tells people who follow the seller. You never review your own listing.
- **Profile review**: profiles, and provider services under the **Services** tab. Approve, or send back with a reason.
- **Listing checks**: on a listing's record, record the checks you made (identity, licence, assay, inspection) with a note, or withdraw one. Settings → Vetting sets which checks and documents each listing type and mineral group needs.

## What to look for

- Photos show what is sold; grade, quantity and location match the reports.
- The seller appears to have the right to sell (licence where needed).
- No contact details written into descriptions.

Every decision is recorded in the audit log.
MD, true],
            ['team', 'team-identity-checks', 'Reviewing identity checks',
                'For the team: how to review KYC checks, verify or reject, and what the decisions change.', <<<'MD'
**KYC checks** lists checks waiting for review. Open one to see the documents (held privately; opening one is recorded).

![The KYC checks queue](/images/help/team-kyc.webp "KYC checks.")

- **Verify** when the documents are genuine, readable and match the person or company. The person is reminded before their document expires.
- **Ask for more information** when something is missing, saying what they need to fix.
- **Reject** with a reason the person sees, such as a mismatched name. They can send a new check.

Verification sets the person's level (see the public article [Verification levels](/help/verification-levels)). Settings → Identity checks turns checks on, decides whether publishing needs them, and Settings → Exchange sets order limits by level.
MD, true],
            ['team', 'team-people-and-roles', 'People, roles and invitations',
                'For the team: role requests, users, invitations, and the roles and permissions screen.', <<<'MD'
- **Role requests**: people asking to be a lister, professional or company. Approve or decline with a reason.
- **Users**: find anyone, see how they sign in, change their roles, suspend them, or move them to the trash. Every change is recorded.
- **Invitations**: invite team members by email with a role.
- **Roles and permissions**: each role is a set of permissions; screens check permissions, never role names. A person with several roles gets the widest grant of each.

Give people the least access their work needs.
MD, true],
            ['team', 'team-sourcing-briefs', 'Sourcing briefs',
                'For the team: writing a private shortlist of experts for a client.', <<<'MD'
**Sourcing briefs** are private shortlists for one client.

1. Create a brief with the client's account email, a title and what they need.
2. Add candidates from live profiles, each with a note on why they fit.
3. **Share** the brief. Only that client sees it, in their dashboard.
4. The client accepts or turns down each candidate with a comment, and can hire an accepted one, which opens a service order.
5. Close the brief when it is done.
MD, true],
            ['team', 'team-disputes', 'Settling disputes',
                'For the team: settling exchange order and service order disputes.', <<<'MD'
You need the permission to settle disputes, and you cannot settle one you are involved in.

- **Exchange orders**: read the order, its chat and any evidence. Ask both sides questions in the chat. Decide **completed**, **cancelled** or **refunded** (the seller paid the buyer back), with a note both sides see.
- **Service orders**: decide **full refund**, **part refund** (with the amount) or **no refund**, with your reasons.

The team is also told about unusually large orders (Settings → Exchange). Every decision is recorded in the audit log.
MD, true],
            ['team', 'team-money', 'Invoices, reconciliation and reports',
                'For the team: issuing invoices, checking payments, and the reports.', <<<'MD'
- **Invoices**: when invoicing is on (Settings → Invoices), issue an invoice from a service order. Numbers run per year and are never reused. Record payments against it; a paid invoice gives a receipt. Void with a reason rather than delete.
- **Online payments**: when Settings → Online payments is on, clients can pay an invoice through Pesapal. The invoice is marked paid by itself once Pesapal confirms the money and the amount matches. A payment that cannot settle the invoice (paid twice, a voided invoice, a different amount) shows in Reconciliation; refund it from the invoice, then approve the refund in the Pesapal merchant account. Every payment, and where it stands with Pesapal, is in Dashboard → Payments: see [Payments](/help/team-payments).
- **Reconciliation**: payments that do not add up, such as confirmed payments that differ from the order total, or payments sent but not confirmed for a long time. Each stays listed until someone resolves it with a note.
- **Commission**: set in Settings → Commission (rates by kind of trade, who pays, when it is due, how it is collected). See [Commission, held payments and payouts](/help/team-commission-payouts).
- **Payouts**: money held for sellers and providers, released when their order is complete. Send each from the bank, then record it in Dashboard → Payouts.
- **Reports**: figures by month, quarter or year, including the exchange. Money figures need the finance permission. Export to CSV.

![The reports screen](/images/help/team-reports.webp "Reports.")
MD, true],
            ['team', 'team-content', 'Atlas, prices, services, pages and news',
                'For the team: keeping the public content up to date.', <<<'MD'
- **Atlas content**: each mineral's text, districts, stated resource (with its source), photo and 3D model. The geology points on the map and the cadastre link: see [Geology on the map and the cadastre](/help/team-geology-map).
- **Prices**: enter global prices with their date, basis and source, or let a feed fetch them (see [Automatic prices](/help/team-price-feeds)); stale prices are flagged on the Overview.
- **Services**: the public service pages, their packages, minerals and standards.
- **Pages and Help**: About, legal notices and this Help Center. Changes to a live page wait as a draft until published. Help articles can show live settings with codes such as `{uploads.photo_mb}`.
- **Mineral news**: write a summary in our own words with its source, or rewrite a draft imported from a news source (see [News sources](/help/team-news-sources)); it shows once someone with the publish permission publishes it.
MD, true],
            ['team', 'team-price-feeds', 'Automatic prices',
                'For the team: where prices come from by themselves, how to add a paid price service, and what to do when a feed fails.', <<<'MD'
Each mineral in **Dashboard → Prices** can have an **automatic price**: a source the site asks by itself. Every price it fetches is stored as an ordinary entry with its own date and source, so the trend, the 30-day change and the history work as before.

## The sources

- **World Bank monthly prices (free)**: the World Bank's "Pink Sheet", published early each month under a free licence. It gives the **average of the previous month** for copper, tin, gold, silver, platinum, nickel, zinc, lead, aluminium, iron ore and phosphate rock. It is on by default for copper, tin, gold, iron ore and phosphates. The site stores each month's average on the month's last day and labels it *World Bank Pink Sheet*.
- **Metals-API**, **MetalpriceAPI** and **Metals.dev**: paid services with daily or more frequent prices. Each needs an account and its API key. Metals-API also covers cobalt, lithium, tungsten and graphite.

Minerals with no source that covers them (tantalum, beryllium, rare earths and others) keep the prices your team types in, and manual quotes still replace any price for a set time.

## Turn on a paid service

1. Create an account with the service and copy its API key.
2. In **Settings → Prices**, paste the key into its field and save. Keys are stored encrypted and never shown again.
3. In **Dashboard → Prices**, open the mineral, and under **Automatic price** choose the source, type its code (the hint lists common ones, such as `XCU` for copper on Metals-API) and the factor that turns its unit into yours.
4. Choose **Fetch now** to check it works.

### Units and the factor

The services do not all quote in the same unit. Metals-API and MetalpriceAPI give most metals **per ounce** and precious metals **per troy ounce**; Metals.dev is asked in troy ounces. The factor multiplies the service's figure into your stored unit: buttons under the field fill in the common ones, such as *Ounce → tonne* (35,273.96). World Bank prices are already per tonne or per troy ounce, so their factor is 1.

## How often

The site asks the World Bank once every {prices.worldbank_hours} hours and each paid service once every {prices.api_minutes} minutes. Each request to a paid service counts against your plan, so ask less often if your plan is small. Settings → Prices can also turn every feed off at once.

## When a price counts as out of date

Prices typed in are flagged *Out of date* {prices.stale_hours} hours after their day. World Bank prices are monthly averages, so they are flagged only after 50 days, when the next month should have arrived. A feed can set its own limit in **Out of date after**.

## Prices typed in by the team

If someone types in a price for a day a feed also covers, theirs stands and the feed skips that day, unless **Feeds replace prices typed in for the same day** is on in Settings → Prices. Sample prices from the install are removed when a feed brings real ones.

## When a feed fails

The feed shows its last success and, in red, its last error, such as an expired key, a used-up plan or an unknown code. The site keeps showing the last price it had and flags it once it is out of date. Fix the key or the code and choose **Fetch now**.

If the World Bank moves its workbook, the site looks for the new link on the World Bank's Commodity Markets page by itself. If that fails too, paste the address of the "Monthly prices" Excel file into **World Bank workbook address** in Settings → Prices.
MD, true],
            ['exchange', 'protected-payment', 'Protected payment: pay online and we hold the money',
                'Pay for an order by card or bank through APXTRACT; the seller is paid only once you have what you ordered.', <<<'MD'
When online payment is on, an agreed order on ore, tailings or equipment shows **Pay online**. Mines and claims are never paid online: those stay with our team's help offline.

1. Open the order once you and the seller have agreed the terms, and choose **Pay online**. The button shows the full amount, including any fee you pay (see [Fees and commission](/help/fees-and-commission)).
2. You go to Pesapal's secure page and pay by card or bank. We never see your card details.
3. When Pesapal confirms the money arrived, the order moves on by itself to the handover. You do not need to record the payment or send proof.
4. APXTRACT holds the money. The seller is paid only after you **confirm receipt**, or when the inspection window ends without a dispute.

If something is wrong with what you receive, [open a dispute](/help/order-disputes) before the inspection window ends. While a dispute is open nobody is paid. If it is settled in your favour, we refund you through Pesapal.

If you come back from Pesapal and the order still says *Awaiting payment*, do not pay again: Pesapal sometimes takes a few minutes to confirm. You can always pay the seller directly instead, as described in [Paying for an order](/help/paying-for-an-order).
MD, true],
            ['payments', 'payouts', 'Getting paid: payouts and your bank details',
                'How sellers and providers receive money APXTRACT holds for them, and how to add the account it goes to.', <<<'MD'
APXTRACT holds money for you when a buyer pays an order online, or a client pays our invoice for work you delivered. Once the order is complete (the buyer confirmed receipt, the inspection window ended, or the client approved the work), a **payout** is created for you.

1. In **Dashboard → My money**, under **Where payouts go**, add the bank account in your name or your company's: the name on the account, the bank, the account number, and for other currencies the SWIFT code. Only you and the people who send payouts can see it, and it is stored encrypted.
2. When an order completes, you get a message saying how much will be sent and by when: within {payments.payout_days} working days.
3. Our team sends it by bank transfer and records the bank's reference. You get a message, and **Payouts to you** shows it as sent.

If commission applies and you pay it, it is kept back from the payout, and the payout shows both figures. A payout is cancelled if the order is refunded in a dispute.
MD, true],
            ['payments', 'fees-and-commission', 'Fees and commission',
                'What APXTRACT charges on trades and services, who pays it, and where you see it.', <<<'MD'
APXTRACT may charge a commission on trades on the exchange and on work ordered from experts and companies. When it does, you always see it **before you agree**: the order shows the commission, what the buyer pays and what the seller receives.

- **Rates** depend on the kind of trade: ore and minerals, tailings, equipment, or services. Our own consultations and services carry no commission, and mines and claims never do.
- **Who pays** is set by APXTRACT: the seller (taken from what they receive), the buyer (added to what they pay), or half each.
- An order keeps the rate it was agreed at. A later change never touches it.
- **How it is paid**: when you pay online, the buyer's part is included in the amount and the seller's part is kept back from the payout. Otherwise APXTRACT sends an invoice for it, which you can pay online or by bank.
- If an order is refunded in a dispute, the commission is refunded too unless the order said otherwise when it was agreed.

Questions about a charge: write in the order chat or contact us.
MD, true],
            ['team', 'team-commission-payouts', 'Commission, held payments and payouts',
                'For the team: setting commission, taking online payments for orders, and sending payouts.', <<<'MD'
## Commission (Settings → Commission)

- **Charge commission** turns it on; **Charge orders agreed from** can set a start date. Orders agreed before then are never charged.
- One rate for each kind of trade: services by experts and companies, ore and minerals, tailings, equipment. Every rate, and every override, must be between the lowest and highest rate allowed (D-26: 5% to 10%).
- **Rates for one provider or category** override the services rate: a provider's own rate first, then its category's, then the default.
- **Who pays it**, **when it is due** (payment confirmed, or order complete) and **if the order is refunded** (refund it or keep it).
- **How it is collected**: kept from the payment when APXTRACT holds it, otherwise invoiced; or always invoiced. Commission invoices need Settings → Invoices on. Pesapal cannot split a payment between accounts, so there is no automatic split.

Each order keeps the rule it was agreed under. Commission charged shows in Reports, and commission that could not be invoiced shows in Reconciliation.

## Protected payment (Settings → Online payments)

Turn on **Let buyers pay exchange orders online** once the Pesapal account works for invoices. Buyers then see **Pay online** on agreed orders for ore, tailings and equipment. The money lands in APXTRACT's Pesapal account and is held until the order is complete.

If a dispute is settled with a refund or a cancellation, the held payment appears in Reconciliation as *Money held for a refunded or cancelled order*. Open the order and choose **Refund** under Online payments, then approve the refund in the Pesapal merchant account.

## Payouts (Dashboard → Payouts)

When an order with held money completes, a payout is created for the seller or provider: what was received, less any commission kept back. It is due within {payments.payout_days} working days (Settings → Online payments).

1. Check the payee's bank details on the payout. If there are none, the payee has been asked to add them in My money.
2. Send the money by bank transfer from APXTRACT's account.
3. Choose **Record sent** and enter the bank's reference. The payee is told.

Cancel a payout only with a reason, for example when the order was refunded. Payouts not sent in time are listed in Reconciliation. Recording payouts needs the permission *Record payouts*; bank details are shown only to people who have it.
MD, true],
            ['team', 'team-payments', 'Payments: checking where a payment stands',
                'For the team: the Payments screen, and what to do when a payment is still waiting.', <<<'MD'
Dashboard → Payments shows every payment, for people with the finance permission.

## Online (Pesapal)

Each time someone presses **Pay online** on an invoice or an exchange order, a payment is started with Pesapal and listed here with our reference, the payer, the amount and what it is for.

- **Not paid yet**: the payer has not finished on Pesapal's page, or Pesapal has not confirmed it yet. We ask Pesapal when it notifies us, when the payer comes back to the site, and every 10 minutes for 3 days. **Check now** asks Pesapal straight away; **Check waiting payments with Pesapal** asks about all of them. A payment still waiting after 3 days was almost always abandoned: the payer closed the page or the card was declined before it was submitted. Nothing was taken.
- **Paid**: Pesapal confirmed the money. The invoice or order was marked paid by itself if the reference, amount and currency matched. If not, it shows **Not applied** with the reason, and is listed in Reconciliation.
- **Failed**: the card or bank refused it. The reason Pesapal gives is shown in red. The payer can try again.
- **Reversed**: Pesapal took the money back, for example after a chargeback. Check with Pesapal and the payer.

Card or account numbers are shown masked, as Pesapal gives them. **Sandbox** marks test payments made while Settings → Online payments is in sandbox mode.

If a payment stays waiting and the payer says they paid, check the Pesapal merchant dashboard for our reference. If Pesapal shows it completed, press **Check now**: it is applied as soon as Pesapal confirms it to us.

## Recorded by buyers

Bank or card payments a buyer recorded on an exchange order, with the reference they gave, and whether the seller confirmed receiving it. Payments the seller says did not arrive also show in Reconciliation.

Refunds are asked from the invoice or the order, never from this screen. See [Invoices, reconciliation and reports](/help/team-money) and [Commission, held payments and payouts](/help/team-commission-payouts).
MD, true],
            ['network', 'atlas-map', 'Reading the atlas map',
                'What the dots, triangles and squares on the map mean, where the data comes from, and how to check a licence.', <<<'MD'
The map on the [atlas](/atlas) and each mineral's page shows:

- **Circles: districts** where a mineral is recorded, at the district's rough centre. A circle never marks a deposit or a licence.
- **Triangles: mineral occurrences** and **squares: deposits**, when the team has added them from DGSM or another cited source. Select one to see the commodity, district, type, and grade or resource where the source gives them, with the source and its date.
- **Layers**: the button at the top right switches each layer on or off. Some layers come from a map server, such as a geology map; the credit at the bottom names it.

The map loads only after you allow maps, because its images come from OpenStreetMap (see [cookies](/cookies)). The districts and points are listed under the map as well.

## Licences and claims

APXTRACT does not say whether a licence is valid. To check a licence or see licensed areas, use the official register, linked under the map, on every mine and on every claim listing: {maps.cadastre_name}. Check there before you trade a claim or a mine.
MD, true],
            ['team', 'team-geology-map', 'Geology on the map and the cadastre',
                'For the team: adding cited occurrences and deposits, map-server layers, and the cadastre link.', <<<'MD'
## Points (Dashboard → Atlas content → Geology on the map)

The map shows only cited points: nothing ships with the site. Each point is an **occurrence** (a triangle) or a **deposit** (a square), with a place inside Uganda, a source and the source's date. The mineral, district, type, grade and resource are optional and show when people select the point.

- **Add a point** one at a time, or **Import a file**: a CSV with the columns `layer, name, commodity, district, type, grade, resource, latitude, longitude, source, source_date`, or GeoJSON points with the same properties (export it from QGIS or ArcGIS). Rows without a place, a source or a date are skipped and listed. A source and date given on the form fill rows that have none.
- **Replace all points** clears the layer first, for a new edition of the source.
- Untick **Show on the map** to hide a point without deleting it.

Ask DGSM (Geological Survey of Uganda) for permission and the latest data before importing; cite it as they ask.

## Map servers and the cadastre (Settings → Maps and cadastre)

- **Official mining cadastre**: the address linked from the atlas map, mines and claim listings. Uganda's is the DGSM Mining Cadastre portal. We never state licence status ourselves.
- **Geology map server** and **Licence areas map server**: optional WMS addresses with their layer names and credit, for example a DGSM or OneGeology geology layer. People switch them on from the map's layer button. Add a licence-areas layer only with the cadastre office's permission.

Map-server layers send the visitor's IP address to that server, which the privacy notice mentions.
MD, true],
            ['team', 'team-news-sources', 'News sources',
                'For the team: where news drafts come from, how to add a feed, and how to turn a draft into a news item.', <<<'MD'
**Dashboard → Mineral news** reads a list of news feeds every {news.fetch_hours} hours and adds each new, relevant article to **Awaiting review** as a draft. Nothing is published by itself.

## Turning a draft into news

1. Open a draft marked *Imported: needs a summary*. The box at the top shows what the article says, with a link to read it all.
2. Read the article, then write two or three sentences **in your own words**. A summary that repeats the article's wording is refused: we link to the source, we do not copy it.
3. Check the headline, the source (the publisher, not the feed), the date and the country, and tick the minerals. Minerals are suggested from the words in the article, so remove any that are wrong.
4. If it reports a discovery or resource, tick it and say who makes the claim.
5. **Publish**, or **Remove** a draft that is not worth publishing.

## Sources

The **News sources** card (shown when no item is open) lists each feed, when it was last read, how many drafts it brought and any error.

- **Add a source**: a name, the country it covers, and the feed address. Most news sites have one at `/feed` or `/rss`. A Google News search works as a feed: `https://news.google.com/rss/search?q=Uganda+mining`.
- **Words that make an article relevant**: an article must mention one of them. Empty uses the list in **Settings → Mineral news**; `*` takes every article, for feeds that are already a search.
- **Read now** reads one source at once. Untick **Read this source** to pause it. Removing a source keeps the items it brought in.

**Settings → Mineral news** sets how often sources are read, the oldest article to take ({news.max_age_days} days), the most drafts from one source at a time, and the default list of words.

The site ships with Google News searches for Uganda (on) and for Tanzania, Kenya and DR Congo (paused), and The Independent (Uganda).
MD, true],
            ['team', 'team-mines-register', 'Managing the mines register',
                'For the team: adding mines with consent, publishing, and withdrawing consent.', <<<'MD'
In **Mines register**:

1. Add the mine with its district, locality, minerals and a short description. Record the owner's consent (who agreed, their role, when, and how: letter, email, in person or phone), and whether they agree to show the operator name and exact location.
2. **Publish** it. A mine needs consent, a district and a mineral first.
3. Link the owner's live listings to it.

If the owner withdraws consent, choose **Withdraw consent**: the mine comes down at once, its exact coordinates are deleted, and its listings are unlinked.

![The mines register in the dashboard](/images/help/team-mines.webp "Mines register.")
MD, true],
            ['team', 'team-file-storage', 'File storage',
                'For admins: keeping uploaded files in an S3-compatible bucket instead of on the web server.', <<<'MD'
Uploads (photos, logos, order files, payment proof, KYC files, invoices' attachments) are kept on this server at first. When the site grows, or moves to more than one server, keep them in a bucket instead: **Settings → File storage**.

Any S3-compatible service works: Cloudflare R2 (no charge for downloads), Backblaze B2, Amazon S3, Wasabi, DigitalOcean Spaces or your own MinIO.

1. Create a bucket and an access key that can read and write it.
2. In **Settings → File storage**, enter the **endpoint** (empty for Amazon S3), **region** (`auto` for R2), **bucket**, **access key ID** and **secret**. Leave **Keep new files** on *On this server* for now, and save.
3. Choose **Test the bucket**. It writes a small file, reads it back and deletes it, in a private and a public folder.
4. For photos and logos to show, make the bucket's `public/` folder readable from the web (in R2 and B2, connect a domain or turn on public access), and enter that address as **Public address of the bucket**. Private files are never public: the site serves them only to people allowed to see them.
5. Set **Keep new files** to *In an S3-compatible bucket* and save. New uploads go to the bucket from now on.
6. Files uploaded before keep working from this server. To move them too, make a backup, then run `php artisan apx:storage:move --dry-run` to count them and `php artisan apx:storage:move` to move them. Each file is copied, checked, and then removed from the server.

The secret is stored encrypted and never shown again. Switching back to *On this server* sends new files to the server; files in the bucket stay there and keep working while the bucket details remain.
MD, true],
            ['team', 'team-settings', 'Settings, audit log and trash',
                'For the team: where the platform\'s settings live, and how changes are recorded and undone.', <<<'MD'
- **Settings**: every adjustable value, grouped (general, uploads, exchange, identity checks, invoices, notifications and more), each with a hint. **Email delivery** holds the mail server the platform sends through, and **Text messages** the Africa's Talking account for SMS and which updates go by text; each has a button to send a test. Passwords and API keys are stored encrypted and never shown again. Lists such as districts, standards, payment methods and document kinds are edited under Settings too.
- **Audit log**: a read-only record of every staff action and every money, identity, vetting, mines and dispute decision. Filter and export it.
- **Trash**: deleted users, consultations, listings and pages wait here for a set number of days before they are removed for good. People with the restore permission can bring them back until then.
- **Backups**: every night the database and all uploaded files are saved in one encrypted file, kept for 14 days unless your host set another period. The screen shows each backup, warns when one failed or is overdue, and has **Back up now**. The people who look after backups get an email if one fails. Downloading a backup needs its own permission, and every download is recorded.
- **File storage**: uploads are kept on this server until an admin sets an S3-compatible bucket. See [File storage](/help/team-file-storage).
- **Search**: the site searches its own database. For a large catalogue, an admin can connect a Meilisearch server in **Settings → Search**: enter its address and key, **Test the connection**, **Rebuild the index now**, then choose Meilisearch. The index is rebuilt within five minutes of any change, and at least every {search.rebuild_hours} hours. If Meilisearch stops answering, the site searches the database for five minutes and tries again.
MD, true],
        ];

        return array_map(fn ($r) => [
            'kind' => 'help', 'section' => $r[0], 'slug' => $r[1], 'title' => $r[2], 'summary' => $r[3], 'body' => $r[4],
            'published_at' => $r[5] ? Carbon::parse('2026-12-17') : null,
        ], $rows);
    }
}
