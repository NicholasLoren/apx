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

APXTRACT, Kampala, Uganda, is the controller of the personal data described here. Contact us about privacy at [{contact.privacy}](mailto:{contact.privacy}).

## What we collect and why

| When | What | Why, and our legal basis |
|---|---|---|
| You create an account | Name, email, password (stored only as a secure hash), roles, two-factor settings if you turn them on | To run your account and keep it secure. Basis: contract. |
| You sign in with Google or X | Your name, the email the provider shares with us, and the provider's id for your account. We do not receive your provider password, and we keep no access tokens or profile photo. | To create your account and sign you in. Basis: contract. |
| You request a consultation | Name, work email, the service and professional you chose, your project details, the time you would like, and whether to meet online or in person (with the district) | To answer your request and prepare a quote. Basis: steps you asked for before a contract. |
| You take certain actions | An audit record of what was done, when, by which account, with IP address and browser type | Security and accountability for publishing, verification, prices, payments and role changes. Basis: legitimate interests in running a secure, trustworthy marketplace. |
| You use the site | A session cookie and a security token (see [cookies](/cookies)) | To keep you signed in and protect forms. Strictly necessary. |

When the marketplace, payments and identity checks (KYC) open, this notice will be updated before any new data is collected. We do not sell personal data, and we do not use it for advertising.

## Who we share it with

- APXTRACT staff who need it for their work, with access limited by role.
- Service providers who host and run the platform for us (hosting, file storage, email delivery), under contracts that require them to protect it. We will name them here once they are chosen.
- Google or X, only if you choose to sign in with them: they learn that you used their account to sign in to APXTRACT, under their own privacy policies.
- The OpenStreetMap Foundation, only if you allow maps: its tile servers receive your IP address and browser details when the atlas map loads, under its own privacy policy.
- Authorities, where the law requires it.

If personal data is stored or processed outside Uganda, we will say where and use safeguards the law requires.

## How long we keep it

- **Accounts:** until you delete your account. Accounts whose email is never verified are deleted after {privacy.unverified_account_days} days.
- **Consultation requests:** anonymised {privacy.consultations_months} months after their last update, or at once if you delete your account.
- **Audit records:** kept for accountability, but the IP address and browser details are removed after {privacy.audit_network_days} days.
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

1. Give your name and work email.
2. Choose what you need. On a service page this is already chosen for you.
3. Choose the kind of professional you need, if you know.
4. Describe the project: the mineral, the district and what you want to achieve.
5. Pick a date and time, and whether to meet online or in person. This is a request: your time is fixed once we confirm it.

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
- **Photos**: JPEG, PNG or WebP, up to {uploads.photos_max} per listing, each up to {uploads.photo_mb} MB and at least {uploads.photo_min_width} × {uploads.photo_min_height} pixels. You can crop and adjust each one as you add it. The first photo is the cover.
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
Before a listing can be submitted for review, sellers and the firms they list for will need to pass an identity check (KYC). Drafting a listing does not need one.

You will be asked for an identity document and, for a firm, its registration and mining or dealer licence. Our team reviews the documents and tells you the result. Documents are stored privately and seen only by the staff who check them.

This article will be completed when identity checks open.
MD, false],
            ['payments', 'paying-for-services', 'Paying for services',
                'How deposits, invoices and receipts will work for APXTRACT services.', <<<'MD'
Payments for APXTRACT services will be made in your dashboard against an accepted quote, with an invoice and a receipt for each payment.

APXTRACT does not hold money for private deals between buyers and sellers on the marketplace.

This article will be completed when online payments open. Until then, the quote you accept explains how to pay.
MD, false],
        ];

        return array_map(fn ($r) => [
            'kind' => 'help', 'section' => $r[0], 'slug' => $r[1], 'title' => $r[2], 'summary' => $r[3], 'body' => $r[4],
            'published_at' => $r[5] ? Carbon::parse('2026-12-17') : null,
        ], $rows);
    }
}
