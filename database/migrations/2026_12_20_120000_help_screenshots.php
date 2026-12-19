<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * FR-03: screenshots in the Help Center guides (public/images/help, taken by
 * tests/Browser/help-screenshots.mjs from demo data), plus small corrections.
 * An article is changed only if it still reads as shipped: edits the team made
 * in Dashboard → Pages are kept.
 */
return new class extends Migration
{
    /** slug => [as shipped, with screenshots] */
    private const UPDATES = [
        'how-apxtract-works' => [
            0 => 'APXTRACT brings Uganda\'s minerals sector into one place. Here is what each part does and where to start.

## Learn about minerals

- **[Mineral atlas](/atlas)**: every commodity in the national inventory, with where it occurs, the stated resource and its source, and the global price.
- **[Prices](/prices)**: global prices with their date and source, and local buying prices that buyers reported.
- **[Districts](/districts)** and the **[mines register](/mines)**: where minerals are found and which mines have agreed to be listed.
- **[Mineral news](/news)**: summaries of news about minerals in Uganda, each with its source.

## Buy and sell

- **[Marketplace](/marketplace)**: ore, tailings, claims, mines and equipment. Our team checks every listing before it goes live. See [List ore, tailings, a claim or equipment](/help/list-for-sale).
- **Orders**: ore, tailings and equipment offers with a price can be ordered online. Buyer and seller agree terms, then the buyer pays the seller directly by bank or card, and the order tracks each step to handover. See [Orders on the exchange](/help/exchange-orders).
- **Enquiries**: for anything else, ask the seller a question from the listing. See [Send an enquiry](/help/send-an-enquiry).

## Find people and hire them

- **[Experts](/experts)**: geologists, lawyers, surveyors and other professionals and firms whose profiles our team reviewed.
- **[Suppliers](/suppliers)**: firms that sell or lease mining equipment.
- **[Services](/services)**: work APXTRACT delivers itself, from field assessment to project management. Order a package, ask for a quote, or [book a consultation](/book).

See [Find and hire an expert](/help/find-an-expert) and [Service orders](/help/service-orders).

## Your dashboard

Everything you do lives in your [dashboard](/dashboard): your listings, orders, service orders, saved offers, payments and notifications. See [Your dashboard](/help/your-dashboard).

## Trust and safety

- Our team checks listings and profiles before they go live, and lists each check it made on the listing.
- When identity checks are on, people verify once, and a badge shows their level. See [Verification levels](/help/verification-levels).
- APXTRACT does not hold money for trades between buyers and sellers. Pay only into the account the seller gives in the order, and never because of a message elsewhere.
- Every order has a chat that is kept for the record, and our team settles disputes.

Can\'t find what you need? Use the help icon at the top of any page, or [contact us](/book).',
            1 => 'APXTRACT brings Uganda\'s minerals sector into one place. Here is what each part does and where to start.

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

Can\'t find what you need? Use the help icon at the top of any page, or [contact us](/book).',
        ],
        'your-dashboard' => [
            0 => 'Open your dashboard from **Dashboard** at the top of any page once you are signed in. The menu on the left shows only what you can use.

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

The **?** icon at the top, and **How this works** under a screen\'s title, open the article for that screen.

## Your account

Your name, password, sign-in methods and email are under your name at the top right. From there you can also [download or delete your data](/help/your-data).',
            1 => '![The dashboard overview, with the menu on the left](/images/help/dashboard.webp "Your dashboard: the menu on the left shows only what you can use.")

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

The **?** icon at the top, and **How this works** under a screen\'s title, open the article for that screen.

![A screen\'s title with the How this works link under it](/images/help/help-link.webp "Every screen links to its article.")

## Your account

Your name, password, sign-in methods and email are under your name at the top right. From there you can also [download or delete your data](/help/your-data).',
        ],
        'save-offers-and-follow-sellers' => [
            0 => 'Sign in, open an offer, and choose:

- **Save offer**: keeps it in **Dashboard → Saved**. We tell you when its price drops, or when a paused offer takes orders again.
- **Follow the seller**: we tell you when that seller\'s next offer goes live.

Alerts appear in the bell and, unless our team has turned these emails off, by email. Remove an offer or unfollow a seller from **Dashboard → Saved** or from the offer itself, at any time. Sellers are not told who saved or follows them.',
            1 => 'Sign in, open an offer, and choose:

- **Save offer**: keeps it in **Dashboard → Saved**. We tell you when its price drops, or when a paused offer takes orders again.
- **Follow the seller**: we tell you when that seller\'s next offer goes live.

![The Save offer and Follow the seller buttons on an offer](/images/help/offer-save.webp "On an offer: save it, or follow the seller.")

Alerts appear in the bell and, unless our team has turned these emails off, by email. Remove an offer or unfollow a seller from **Dashboard → Saved** or from the offer itself, at any time. Sellers are not told who saved or follows them.

![The Saved page with saved offers and followed sellers](/images/help/saved.webp "Dashboard → Saved.")',
        ],
        'exchange-orders' => [
            0 => 'Ore, tailings and equipment offers with a price can be ordered online. Each order has its own page in **Dashboard → My trades**, with a chat that keeps every step for the record.

{steps}

1. **Start an order.** On the offer, choose the quantity, payment method, how it changes hands and how many days you need to inspect it (up to 30). If the seller marked the price open to negotiation, you can propose your own.
2. **Agree terms.** The seller accepts or sends a counteroffer. Either side can counter until one accepts the terms on the table. The quantity is then set aside on the offer, and the order shows a date to pay by. You can print the agreed terms from the order.
3. **Pay the seller.** The seller adds their payment details in the order. You pay them directly, then record it in the order with its reference and proof. See [Paying for an order](/help/paying-for-an-order).
4. **Seller confirms the money arrived.** Only then does handover start. If it has not arrived, the seller says so and the order waits for payment again.
5. **Handover and inspection.** The seller records the handover. You confirm receipt, or raise a problem within the inspection days. See [Handover and inspection](/help/handover-and-inspection).
6. **Rate each other.** Once the order is complete, each side can rate the other once, from 1 to 5 stars.

## Cancelling

Before terms are agreed, either side can cancel. After agreement and before any payment is recorded, either side can cancel with a reason. If the pay-by date passes without payment, both sides are told, and the seller may cancel. Once money may have changed hands, an order cannot be cancelled: [open a dispute](/help/order-disputes) instead.

## Limits

When identity checks are on, large orders may need one or both sides to verify further first. See [Verification levels](/help/verification-levels).',
            1 => 'Ore, tailings and equipment offers with a price can be ordered online. Each order has its own page in **Dashboard → My trades**, with a chat that keeps every step for the record.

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

When identity checks are on, large orders may need one or both sides to verify further first. See [Verification levels](/help/verification-levels).',
        ],
        'paying-for-an-order' => [
            0 => 'APXTRACT does not hold the money: you pay the seller directly, by the method you agreed (bank transfer, card or letter of credit).

1. Wait for the seller\'s payment details in the order. They appear on the order page, not in an email.
2. Pay the amount shown, by the pay-by date. Use the order reference in your payment.
3. Under **When you have paid**, give the date paid, your bank or card reference, and proof such as a transfer slip.
4. The seller checks their account and confirms the money arrived. Handover starts after that.

## Stay safe

- **Pay only into the account shown in the order.** If the seller changes their details, the order warns you. Check with the seller by phone before paying to a changed account: changed account numbers are the usual way payments are stolen.
- Never pay because of a message, email or call outside the order.
- Keep your proof of payment. It is your evidence if something goes wrong.

If the seller says the money has not arrived, check with your bank, then add the details in the chat. If you cannot agree, [open a dispute](/help/order-disputes).',
            1 => 'APXTRACT does not hold the money: you pay the seller directly, by the method you agreed (bank transfer, card or letter of credit).

1. Wait for the seller\'s payment details in the order. They appear on the order page, not in an email.
2. Pay the amount shown, by the pay-by date. Use the order reference in your payment.
3. Under **When you have paid**, give the date paid, your bank or card reference, and proof such as a transfer slip.
4. The seller checks their account and confirms the money arrived. Handover starts after that.

![The Payment card: the amount, the seller\'s bank details, a warning, and the form to record a payment](/images/help/order-payment.webp "The seller\'s details, and the form to record your payment.")

## Stay safe

- **Pay only into the account shown in the order.** If the seller changes their details, the order warns you. Check with the seller by phone before paying to a changed account: changed account numbers are the usual way payments are stolen.
- Never pay because of a message, email or call outside the order.
- Keep your proof of payment. It is your evidence if something goes wrong.

If the seller says the money has not arrived, check with your bank, then add the details in the chat. If you cannot agree, [open a dispute](/help/order-disputes).',
        ],
        'handover-and-inspection' => [
            0 => 'Once the seller confirms the money arrived, they arrange handover as agreed in the terms (for example collection at site or delivery).

- **Seller:** when the material or equipment has changed hands, choose **Mark as handed over**. Add a note and files such as a weighbridge ticket or delivery note.
- **Buyer:** the inspection window starts, for the number of days agreed. Check what you received.
  - All good? Choose **Confirm receipt**. The order is complete.
  - A problem? [Open a dispute](/help/order-disputes) before the window ends.

If the window ends without a dispute, the order completes on its own. You can then rate each other.',
            1 => 'Once the seller confirms the money arrived, they arrange handover as agreed in the terms (for example collection at site or delivery).

- **Seller:** when the material or equipment has changed hands, choose **Mark as handed over**. Add a note and files such as a weighbridge ticket or delivery note.
- **Buyer:** the inspection window starts, for the number of days agreed. Check what you received.
  - All good? Choose **Confirm receipt**. The order is complete.
  - A problem? [Open a dispute](/help/order-disputes) before the window ends.

If the window ends without a dispute, the order completes on its own. You can then rate each other.

![The Inspect and confirm card with the Confirm receipt button](/images/help/order-inspect.webp "After handover: confirm receipt, or raise a problem.")

![The Rating card on a completed order](/images/help/order-rating.webp "Once complete, rate each other.")',
        ],
        'order-disputes' => [
            0 => 'Talk to the other side in the order chat first: most problems are solved there.

If you cannot agree, either side can **Open a dispute** on an agreed order that is not finished. Describe the problem (at least 20 characters) and add evidence in the chat, such as photos, assay results or bank statements.

Our team reviews the order, its chat and the evidence, and may ask both of you questions in the chat. Someone who is not involved in the order decides one of:

- **Completed**: the order stands.
- **Cancelled**: no money changed hands; the order ends.
- **Refunded**: the seller paid the buyer back, which our team records.

Both sides are told the decision and the reason. A cancelled or refunded order puts its quantity back on the offer.

APXTRACT does not hold the money, so we cannot move it for you. Our decision, and the record of the order, support any further step you take.',
            1 => 'Talk to the other side in the order chat first: most problems are solved there.

If you cannot agree, either side can open a dispute on an agreed order that is not finished: on the order, open **Something is wrong** (or **Cancel or dispute** before payment), give the reason (at least 20 characters), and choose **Open a dispute**. Add evidence in the chat, such as photos, assay results or bank statements.

![The Something is wrong section with a reason box and the Open a dispute button](/images/help/order-dispute.webp "Opening a dispute.")

Our team reviews the order, its chat and the evidence, and may ask both of you questions in the chat. Someone who is not involved in the order decides one of:

- **Completed**: the order stands.
- **Cancelled**: no money changed hands; the order ends.
- **Refunded**: the seller paid the buyer back, which our team records.

Both sides are told the decision and the reason. A cancelled or refunded order puts its quantity back on the offer.

APXTRACT does not hold the money, so we cannot move it for you. Our decision, and the record of the order, support any further step you take.',
        ],
        'order-chat-and-safety' => [
            0 => 'Each order has a chat between buyer and seller. Messages, files and every step of the order are kept for the record and cannot be edited or deleted.

- **Contact details in messages** (phone numbers, emails, links) are not blocked, but our team can see them. Keep the deal in the order, where it is protected by the record.
- **Report a message** that is abusive or looks like fraud. Our team reviews it.
- **Block** someone to stop new orders between you. An open order and its chat stay, for the record.

Never pay because of a message asking you to use a different account or website. See [Paying for an order](/help/paying-for-an-order).',
            1 => 'Each order has a chat between buyer and seller. Messages, files and every step of the order are kept for the record and cannot be edited or deleted.

![The order chat with system messages, both parties\' messages and the message box](/images/help/order-chat.webp "The order chat.")

- **Contact details in messages** (phone numbers, emails, links) are not blocked, but our team can see them. Keep the deal in the order, where it is protected by the record.
- **Report a message** that is abusive or looks like fraud. Our team reviews it.
- **Block** someone to stop new orders between you. An open order and its chat stay, for the record.

Never pay because of a message asking you to use a different account or website. See [Paying for an order](/help/paying-for-an-order).',
        ],
        'sell-on-the-exchange' => [
            0 => 'Ore, tailings and equipment listings can take orders. In the listing form, under the order terms, give:

- **Price and unit**, such as per tonne, and whether it is **open to negotiation**.
- **Available** quantity. It goes down as orders are agreed, and comes back if an agreed order is cancelled.
- Optionally the **smallest** and **largest order** you take.
- **Payment methods you accept**: bank transfer, card or letter of credit.

Once the listing is live, buyers see an **Order** card. **Pause new orders** at any time without taking the listing down.

When an order arrives you are told by email and in the bell. Open it in **Dashboard → My trades** to accept, counter or decline, add your payment details once terms are agreed, confirm payments, and record the handover. See [Orders on the exchange](/help/exchange-orders).

Confirm a payment only once the money is in your account. A payment slip alone is not proof.',
            1 => 'Ore, tailings and equipment listings can take orders. In the listing form, under the order terms, give:

- **Price and unit**, such as per tonne, and whether it is **open to negotiation**.
- **Available** quantity. It goes down as orders are agreed, and comes back if an agreed order is cancelled.
- Optionally the **smallest** and **largest order** you take.
- **Payment methods you accept**: bank transfer, card or letter of credit.

![The Trading terms card in the listing form](/images/help/listing-terms.webp "Trading terms in the listing form.")

Once the listing is live, buyers see an **Order** card. **Pause new orders** at any time without taking the listing down.

When an order arrives you are told by email and in the bell. Open it in **Dashboard → My trades** to accept, counter or decline, add your payment details once terms are agreed, confirm payments, and record the handover. See [Orders on the exchange](/help/exchange-orders).

Confirm a payment only once the money is in your account. A payment slip alone is not proof.',
        ],
        'listing-checks' => [
            0 => 'Our team reviews every listing before it goes live. For some listings it also records specific checks, and each one shows on the listing with its date:

- **Identity**: who the seller is.
- **Licence**: a mining, dealer or export licence.
- **Assay**: assay results.
- **Inspection**: someone saw the material or equipment.

We never mark a listing as simply "vetted": the listing shows exactly which checks were made. If a check is withdrawn, it disappears from the listing.

## Required documents

Some kinds of listing need documents before you can submit them, such as an assay certificate for ore. The listing form tells you which ones, and you choose each document\'s kind as you upload it. Mark reports **sensitive** to show them only to signed-in visitors who accept your terms.',
            1 => 'Our team reviews every listing before it goes live. For some listings it also records specific checks, and each one shows on the listing with its date:

- **Identity**: who the seller is.
- **Licence**: a mining, dealer or export licence.
- **Assay**: assay results.
- **Inspection**: someone saw the material or equipment.

We never mark a listing as simply "vetted": the listing shows exactly which checks were made. If a check is withdrawn, it disappears from the listing.

![The Checks on this listing card, listing an assay and an inspection with dates](/images/help/offer-checks.webp "How checks show on a listing.")

## Required documents

Some kinds of listing need documents before you can submit them, such as an assay certificate for ore. The listing form tells you which ones, and you choose each document\'s kind as you upload it. Mark reports **sensitive** to show them only to signed-in visitors who accept your terms.',
        ],
        'find-an-expert' => [
            0 => '- **[Experts](/experts)** lists professionals and firms, such as geologists, lawyers and surveyors. Filter by discipline, mineral and district.
- **[Suppliers](/suppliers)** lists firms that sell or lease equipment, with their live equipment offers.

Every profile is reviewed by our team before it goes live. A badge shows the person\'s verification level when identity checks are on.

## Hire someone

Sign in, open a profile, and either order one of the services it offers, or choose **Hire** in the contact form and describe the work. They accept and agree a price and date with you, and the work runs as a [service order](/help/service-orders), with messages, deliveries and approval in one place.

Not sure who you need? [Book a consultation](/book) and our team can put together a shortlist for you.',
            1 => '- **[Experts](/experts)** lists professionals and firms, such as geologists, lawyers and surveyors. Filter by discipline, mineral and district.
- **[Suppliers](/suppliers)** lists firms that sell or lease equipment, with their live equipment offers.

Every profile is reviewed by our team before it goes live. A badge shows the person\'s verification level when identity checks are on.

![An expert\'s profile with the Contact or hire card](/images/help/expert-profile.webp "A profile: ask a question or hire from the card on the right.")

## Hire someone

Sign in, open a profile, and either order one of the services it offers, or choose **Hire** in the contact form and describe the work. They accept and agree a price and date with you, and the work runs as a [service order](/help/service-orders), with messages, deliveries and approval in one place.

Not sure who you need? [Book a consultation](/book) and our team can put together a shortlist for you.',
        ],
        'publish-your-profile' => [
            0 => 'With a professional, company or supplier role (see [Ask for a role](/help/request-a-role)), open **Dashboard → My profile**.

1. Choose the kind of profile: individual professional, company, or equipment supplier.
2. Add your headline, disciplines (or for a supplier, the equipment you supply), minerals, districts you work in, experience, fees and a photo or logo.
3. **Submit for review.** Our team checks it and publishes it, or tells you what to change.

## Services

Add services to your profile, each with what it includes, a price or "on quote", and a delivery time. Each service is reviewed before it shows. Changing the price or scope of a live service sends it back for review.

## Suppliers

A supplier profile shows your live equipment listings as products. Create those under **My listings**.

When someone orders a service or hires you, you are told. Accept with a price and date in **Dashboard → My service orders**. See [Service orders](/help/service-orders).',
            1 => 'With a professional, company or supplier role (see [Ask for a role](/help/request-a-role)), open **Dashboard → My profile**.

1. Choose the kind of profile: individual professional, company, or equipment supplier.
2. Add your headline, disciplines (or for a supplier, the equipment you supply), minerals, districts you work in, experience, fees and a photo or logo.
3. **Submit for review.** Our team checks it and publishes it, or tells you what to change.

Once your profile is live, changes you save go live at once, and our team reviews them.

![The My profile screen with the profile form and its status](/images/help/profile-form.webp "Dashboard → My profile.")

## Services

Add services to your profile, each with what it includes, a price or "on quote", and a delivery time. Each service is reviewed before it shows. Changing the price or scope of a live service sends it back for review.

## Suppliers

A supplier profile shows your live equipment listings as products. Create those under **My listings**.

When someone orders a service or hires you, you are told. Accept with a price and date in **Dashboard → My service orders**. See [Service orders](/help/service-orders).',
        ],
        'service-orders' => [
            0 => 'A service order is any work done through APXTRACT: a package from our [services](/services), a quote, a provider\'s service, or someone hired from their profile. Each order has its own page in **Dashboard → My service orders**.

{steps}

1. **Submitted.** Our team, or the provider you chose, reviews what you asked for.
2. **Accepted.** They agree a price and a due date. Work starts.
3. **Delivered.** They deliver, with a note and files.
4. **Revision or approval.** Ask for a revision with comments, or approve the work. Approving asks for a rating and short feedback, and whether we may quote it publicly.
5. **Closed.** Once anything left, such as an invoice, is settled, the order is closed.

Project management orders also have a workspace with milestones and weekly notes that the client can follow.

## Cancelling and disputes

You can cancel before work starts. Once work has started, either side can **open a dispute** with a reason and files. Someone on our team who is not involved decides: full refund, part refund or no refund, and both sides are told why. An order cannot be closed while a dispute is open.',
            1 => 'A service order is any work done through APXTRACT: a package from our [services](/services), a quote, a provider\'s service, or someone hired from their profile. Each order has its own page in **Dashboard → My service orders**.

{steps}

1. **Submitted.** Our team, or the provider you chose, reviews what you asked for.
2. **Accepted.** They agree a price and a due date. Work starts.
3. **Delivered.** They deliver, with a note and files.
4. **Revision or approval.** Ask for a revision with comments, or approve the work. Approving asks for a rating and short feedback, and whether we may quote it publicly.
5. **Closed.** Once anything left, such as an invoice, is settled, the order is closed.

![A service order page: steps, what is asked, the timeline and the order details](/images/help/service-order.webp "A service order under way.")

Project management orders also have a workspace with milestones and weekly notes that the client can follow.

## Cancelling and disputes

You can cancel before work starts. Once work has started, either side can **open a dispute** with a reason and files. Someone on our team who is not involved decides: full refund, part refund or no refund, and both sides are told why. An order cannot be closed while a dispute is open.',
        ],
        'mines-register' => [
            0 => 'The [mines register](/mines) lists mines whose owners agreed to be listed. Each shows its district, minerals and mining method, and the offers linked to it.

- The **operator\'s name** and the **exact location** show only if the owner agreed to share them.
- Our team adds a mine only after recording the owner\'s consent.

## Add or remove your mine

[Contact us](/book) to add your mine. To take it down, tell us: it comes down at once, its exact coordinates are deleted, and your listings are unlinked from it.',
            1 => 'The [mines register](/mines) lists mines whose owners agreed to be listed. Each shows its district and locality, its minerals, a short description, and the offers linked to it.

- The **operator\'s name** and the **exact location** show only if the owner agreed to share them.
- Our team adds a mine only after recording the owner\'s consent.

![A mine page with its minerals, district, operator and consent](/images/help/mine.webp "A mine in the register.")

## Add or remove your mine

[Contact us](/book) to add your mine. To take it down, tell us: it comes down at once, its exact coordinates are deleted, and your listings are unlinked from it.',
        ],
        'verification-levels' => [
            0 => 'When identity checks are on, your verified level shows as a badge on your offers, orders and profile:

| Badge | What we checked |
| --- | --- |
| Verified individual | Your identity document and address |
| Verified business | The above, and your company\'s registration |
| Verified mineral producer | The above, and your mining or dealer licence number |
| Verified equipment supplier | A verified identity, and an equipment supplier role |
| Verified service provider | A verified identity, and a live expert or supplier profile |

## Order limits

Our team may set the largest order a person can agree at each level. If an order is over your limit, agreeing it asks you to verify further first, in **Dashboard → Verify your identity**. Businesses, producers, suppliers and service providers have no limit.',
            1 => 'When identity checks are on, your verified level shows as a badge on your offers, orders and profile:

![The Verify your identity screen showing a verified individual](/images/help/identity.webp "Your level, on Dashboard → Verify your identity.")

| Badge | What we checked |
| --- | --- |
| Verified individual | Your identity document and address |
| Verified business | The above, and your company\'s registration |
| Verified mineral producer | The above, and your mining or dealer licence number |
| Verified equipment supplier | A verified identity, and an equipment supplier role |
| Verified service provider | A verified identity, and a live expert or supplier profile |

## Order limits

Our team may set the largest order a person can agree at each level. If an order is over your limit, agreeing it asks you to verify further first, in **Dashboard → Verify your identity**. Businesses, producers, suppliers and service providers have no limit.',
        ],
        'my-money' => [
            0 => '**Dashboard → My money** brings together:

- **Payments you made** on exchange orders, with their status: sent, confirmed by the seller, or refunded.
- **Payments to you** as a seller.
- **Your earnings from service orders** you delivered.
- **Your invoices** and receipts for APXTRACT services, when invoicing is on.

Each line links to its order. APXTRACT does not hold money for trades between buyers and sellers, so there is no balance to withdraw.',
            1 => '**Dashboard → My money** brings together:

- **Payments you made** on exchange orders, with their status, such as received once the seller confirms it.
- **Payments to you** as a seller.
- **Your earnings from service orders** you delivered.
- **Your invoices** and receipts for APXTRACT services, when invoicing is on.

Each line links to its order. APXTRACT does not hold money for trades between buyers and sellers, so there is no balance to withdraw.

![The My money screen](/images/help/money.webp "Dashboard → My money.")',
        ],
        'team-moderation' => [
            0 => 'Three queues, each in the dashboard menu and counted on the Overview and in the bell:

- **Listing moderation**: listings submitted for review. Approve, or reject with a reason the seller sees. Approving tells people who follow the seller. You never review your own listing.
- **Profile review**: profiles, and provider services under the **Services** tab. Approve, or send back with a reason.
- **Listing checks**: on a listing\'s record, record the checks you made (identity, licence, assay, inspection) with a note, or withdraw one. Settings → Vetting sets which checks and documents each listing type and mineral group needs.

## What to look for

- Photos show what is sold; grade, quantity and location match the reports.
- The seller appears to have the right to sell (licence where needed).
- No contact details written into descriptions.

Every decision is recorded in the audit log.',
            1 => 'Three queues, each in the dashboard menu and counted on the Overview and in the bell:

![The listing moderation queue](/images/help/team-moderation.webp "Listing moderation.")

- **Listing moderation**: listings submitted for review. Approve, or reject with a reason the seller sees. Approving tells people who follow the seller. You never review your own listing.
- **Profile review**: profiles, and provider services under the **Services** tab. Approve, or send back with a reason.
- **Listing checks**: on a listing\'s record, record the checks you made (identity, licence, assay, inspection) with a note, or withdraw one. Settings → Vetting sets which checks and documents each listing type and mineral group needs.

## What to look for

- Photos show what is sold; grade, quantity and location match the reports.
- The seller appears to have the right to sell (licence where needed).
- No contact details written into descriptions.

Every decision is recorded in the audit log.',
        ],
        'team-identity-checks' => [
            0 => '**KYC checks** lists checks waiting for review. Open one to see the documents (held privately; opening one is recorded).

- **Verify** when the documents are genuine, readable and match the person or company. The person is reminded before their document expires.
- **Ask for more information** when something is missing, saying what they need to fix.
- **Reject** with a reason the person sees, such as a mismatched name. They can send a new check.

Verification sets the person\'s level (see the public article [Verification levels](/help/verification-levels)). Settings → Identity checks turns checks on, decides whether publishing needs them, and Settings → Exchange sets order limits by level.',
            1 => '**KYC checks** lists checks waiting for review. Open one to see the documents (held privately; opening one is recorded).

![The KYC checks queue](/images/help/team-kyc.webp "KYC checks.")

- **Verify** when the documents are genuine, readable and match the person or company. The person is reminded before their document expires.
- **Ask for more information** when something is missing, saying what they need to fix.
- **Reject** with a reason the person sees, such as a mismatched name. They can send a new check.

Verification sets the person\'s level (see the public article [Verification levels](/help/verification-levels)). Settings → Identity checks turns checks on, decides whether publishing needs them, and Settings → Exchange sets order limits by level.',
        ],
        'team-money' => [
            0 => '- **Invoices**: when invoicing is on (Settings → Invoices), issue an invoice from a service order. Numbers run per year and are never reused. Record payments against it; a paid invoice gives a receipt. Void with a reason rather than delete.
- **Reconciliation**: payments that do not add up, such as confirmed payments that differ from the order total, or payments sent but not confirmed for a long time. Each stays listed until someone resolves it with a note.
- **Reports**: figures by month, quarter or year, including the exchange. Money figures need the finance permission. Export to CSV.',
            1 => '- **Invoices**: when invoicing is on (Settings → Invoices), issue an invoice from a service order. Numbers run per year and are never reused. Record payments against it; a paid invoice gives a receipt. Void with a reason rather than delete.
- **Reconciliation**: payments that do not add up, such as confirmed payments that differ from the order total, or payments sent but not confirmed for a long time. Each stays listed until someone resolves it with a note.
- **Reports**: figures by month, quarter or year, including the exchange. Money figures need the finance permission. Export to CSV.

![The reports screen](/images/help/team-reports.webp "Reports.")',
        ],
        'team-mines-register' => [
            0 => 'In **Mines register**:

1. Add the mine with its district, minerals and method. Record the owner\'s consent, and whether they agree to show the operator name and exact location.
2. **Publish** it. A mine needs consent, a district and a mineral first.
3. Link the owner\'s live listings to it.

If the owner withdraws consent, choose **Withdraw consent**: the mine comes down at once, its exact coordinates are deleted, and its listings are unlinked.',
            1 => 'In **Mines register**:

1. Add the mine with its district, locality, minerals and a short description. Record the owner\'s consent (who agreed, their role, when, and how: letter, email, in person or phone), and whether they agree to show the operator name and exact location.
2. **Publish** it. A mine needs consent, a district and a mineral first.
3. Link the owner\'s live listings to it.

If the owner withdraws consent, choose **Withdraw consent**: the mine comes down at once, its exact coordinates are deleted, and its listings are unlinked.

![The mines register in the dashboard](/images/help/team-mines.webp "Mines register.")',
        ],
    ];

    public function up(): void
    {
        foreach (self::UPDATES as $slug => [$old, $new]) {
            DB::table('pages')->where('slug', $slug)->where('body', $old)->update(['body' => $new]);
        }
    }

    public function down(): void
    {
        foreach (self::UPDATES as $slug => [$old, $new]) {
            DB::table('pages')->where('slug', $slug)->where('body', $new)->update(['body' => $old]);
        }
    }
};
