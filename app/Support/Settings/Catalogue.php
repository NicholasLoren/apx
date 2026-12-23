<?php

namespace App\Support\Settings;

use App\Enums\Permission;
use App\Models\Listing;
use App\Support\Prices\Sources\WorldBank;

/**
 * Every setting an admin can change (Settings in the dashboard). Each group
 * has its own permission, so changing branding does not also allow changing
 * how long personal data is kept. Values live in the `settings` table; the
 * defaults here apply until someone saves a change.
 */
class Catalogue
{
    /** group => [label, description, permission, icon] */
    public const GROUPS = [
        'general' => ['General', 'Name, contact details, sign-up and the notice shown across the site.', Permission::SettingsGeneral, 'settings'],
        'branding' => ['Branding', 'Logo, site icon, colours and typefaces.', Permission::SettingsBranding, 'palette'],
        'formats' => ['Numbers, money and dates', 'How numbers, prices, dates and phone numbers are written and typed.', Permission::SettingsFormats, 'hash'],
        'notifications' => ['Notifications', 'Which emails are sent, and who they come from.', Permission::SettingsNotifications, 'bell'],
        'mail' => ['Email delivery', 'The mail server that sends the platform\'s emails, the address they come from, and a test email.', Permission::SettingsCommunications, 'mail'],
        'sms' => ['Text messages', 'The Africa\'s Talking account for text messages (SMS), which updates go by text, and the messages sent.', Permission::SettingsCommunications, 'message-square'],
        'uploads' => ['Uploads', 'How many files, how big, and how photos are optimised.', Permission::SettingsUploads, 'upload'],
        'storage' => ['File storage', 'Where uploaded files are kept: on this server, or in an S3-compatible bucket such as Cloudflare R2, Backblaze B2 or Amazon S3 (P0-16).', Permission::SettingsUploads, 'hard-drive'],
        'maps' => ['Maps and cadastre', 'The official mining cadastre link, and optional geology and licence layers from map servers on the atlas map (FR-24, FR-25).', Permission::SettingsGeneral, 'map'],
        'search' => ['Search', 'The site search: the built-in database search, or a Meilisearch server for faster, typo-tolerant results (FR-131, T-22).', Permission::SettingsGeneral, 'search'],
        'news' => ['Mineral news', 'Where news drafts come from: how often the sources are read, how old an article may be, and the words that make it relevant (FR-123).', Permission::NewsPublish, 'newspaper'],
        'prices' => ['Prices', 'Automatic price feeds and their keys, when a price counts as out of date, and how long manual quotes can last.', Permission::SettingsPrices, 'trending-up'],
        'exchange' => ['Exchange', 'How long buyers have to pay once terms are agreed, order limits by verification level, and alerts on large orders.', Permission::SettingsExchange, 'arrow-left-right'],
        'invoices' => ['Invoices', 'Seller details, tax and numbering on the invoices and receipts we issue for service orders (FR-81).', Permission::SettingsInvoices, 'receipt'],
        'payments' => ['Online payments', 'The Pesapal account that takes card and bank payments of invoices and exchange orders, and payouts to sellers (D-35, FR-80, FR-85).', Permission::SettingsPayments, 'credit-card'],
        'commission' => ['Commission', 'What APXTRACT earns on each trade: rates by kind of trade, who pays, when it is due and how it is collected (FR-83, D-26).', Permission::SettingsCommission, 'percent'],
        'kyc' => ['Identity checks', 'Whether people can verify their identity, and whether publishing needs it (FR-112).', Permission::SettingsKyc, 'id-card'],
        'exports' => ['Exports', 'Size limits, how long files are kept, and the heading on spreadsheets.', Permission::SettingsExports, 'download'],
        'retention' => ['Trash and data retention', 'How long deleted records and personal data are kept before they are removed for good.', Permission::SettingsRetention, 'trash-2'],
    ];

    /** @var array<string, Field>|null */
    private static ?array $fields = null;

    /** @return array<string, Field> key => field */
    public static function fields(): array
    {
        return self::$fields ??= self::build();
    }

    public static function field(string $key): ?Field
    {
        return self::fields()[$key] ?? null;
    }

    /** @return array<string, Field> */
    public static function group(string $group): array
    {
        return array_filter(self::fields(), fn (Field $f) => $f->group === $group);
    }

    /** @return array<string, mixed> key => default */
    public static function defaults(): array
    {
        return array_map(fn (Field $f) => $f->default, self::fields());
    }

    /** @return array<string, array<string, Field>> */
    private static function definitions(): array
    {
        $currencies = array_combine(array_keys(Listing::CURRENCIES), array_keys(Listing::CURRENCIES));

        return [
            'general' => [
                'site_name' => Field::text('Platform name', 'APXTRACT', 60)->required()->config('app.name')
                    ->hint(__('Shown in the header, page titles, emails and exports.')),
                'tagline' => Field::text('Tagline', 'Uganda\'s minerals, markets and experts', 120)
                    ->hint(__('Follows the name in the title of the home page.')),
                'description' => Field::textarea(__('Description for search engines'), __('Uganda\'s minerals, markets and experts in one place: a mineral atlas with prices, a moderated marketplace for ore, tailings, claims and equipment, and checked geology and governance professionals.'), 300)
                    ->hint(__('Used when a page has no description of its own. Up to 300 characters; search engines show about 155.')),
                'contact_email' => Field::email(__('Contact email'), 'hello@apxtract.com')->hint(__('Shown in the footer and in emails.')),
                'support_email' => Field::email(__('Support email'), 'support@apxtract.com')->required()
                    ->hint(__('Given to people whose account is suspended or closed.')),
                'contact_phone' => Field::phone(__('Contact phone')),
                'address' => Field::textarea(__('Postal address'), __('Kampala, Uganda'), 300),
                // T-32: the privacy contacts the privacy notice and the data export name.
                'privacy_email' => Field::email(__('Privacy contact email'), 'privacy@apxtract.com')->required()
                    ->hint(__('Where people send privacy requests and complaints. Shown in the privacy notice, the cookie notice and Help.')),
                'dpo_name' => Field::text(__('Data protection officer'), '', 120)
                    ->hint(__('Name or role, once appointed (DPPA s.6). Leave empty until then: the notice then gives only the privacy email.')),
                'dpo_email' => Field::email(__('Data protection officer email'), ''),
                'consultation_fee' => Field::text('Consultation fee', '', 120)
                    ->hint(__('Shown on the booking form, for example "First call free, then USD 50 an hour". Leave empty to say the fee is quoted before anyone confirms.')),
                'registration_open' => Field::bool(__('Let people create accounts'), true)
                    ->hint('When off, the sign-up page is closed. Invitations and Google or X sign-in for existing accounts still work.'),
                'announcement' => Field::text('Notice across the top of the site', '', 200)
                    ->hint(__('For planned maintenance or news. Leave empty to show nothing.')),
                'per_page' => Field::select('Rows per page in dashboard lists', '25', ['10' => '10', '25' => '25', '50' => '50', '100' => '100'])
                    ->hint(__('People can still change it on each list.')),
                'undo_minutes' => Field::number(__('Time to undo a delete'), 2, 1, 30, 'minutes')
                    ->hint(__('How long the "Undo" button stays after deleting from a list.')),
            ],

            'branding' => [
                'logo' => Field::image(__('Logo'), null, [64, 16])
                    ->hint('Shown in place of the crystal mark and name. PNG, JPEG or WebP with a transparent or plain background, at least 64 × 16 pixels. Saved as WebP.'),
                'logo_dark' => Field::image(__('Logo for dark mode'), null, [64, 16])->hint(__('Optional. Light lettering for the dark theme; the main logo is used if empty.')),
                'show_name' => Field::bool(__('Show the platform name beside the logo'), true),
                'favicon' => Field::image(__('Site icon (favicon)'), [1, 1], [64, 64])
                    ->hint(__('The small picture on browser tabs and phone home screens. Square, at least 64 × 64 pixels; 512 × 512 looks best.')),
                'accent' => Field::color(__('Action colour, light mode'), '#337ab7')
                    ->hint(__('Buttons and highlights. Text on it is set to white or black, whichever reads better.')),
                'accent_dark' => Field::color(__('Action colour, dark mode'), '#2563eb'),
                'font_body' => Field::font(__('Text typeface'), 'archivo')->hint(__('All typefaces are kept on this server. Visitors download only the ones in use.')),
                'font_heading' => Field::font(__('Heading typeface'), 'archivo'),
                'font_mono' => Field::font(__('Figures and code typeface'), 'plex-mono', 'mono')->hint(__('Used for prices, IDs and tables of numbers.')),
            ],

            'formats' => [
                'thousands' => Field::select('Thousands separator', ',', [',' => __('Comma: 1,250,000'), '.' => __('Full stop: 1.250.000'), ' ' => __('Space: 1 250 000'), "'" => __('Apostrophe: 1\'250\'000'), '' => __('None: 1250000')]),
                'decimal' => Field::select('Decimal separator', '.', ['.' => __('Full stop: 12.5'), ',' => __('Comma: 12,5')])
                    ->hint(__('Must differ from the thousands separator.')),
                'currency' => Field::select('Default currency', 'USD', $currencies)->hint(__('Selected first when someone sets a price.')),
                'currencies' => Field::multiselect(__('Currencies sellers can use'), ['USD', 'UGX'], $currencies, 1),
                'currency_display' => Field::select('Show prices with', 'symbol', ['symbol' => 'A symbol where there is one: $1,250', 'code' => __('The currency code: USD 1,250')]),
                'date' => Field::select('Date format', 'j M Y', ['j M Y' => __('15 Dec 2026'), 'j F Y' => __('15 December 2026'), 'd/m/Y' => '15/12/2026', 'm/d/Y' => '12/15/2026', 'Y-m-d' => '2026-12-15']),
                'time' => Field::select('Time format', 'H:i', ['H:i' => '24-hour: 14:30', 'g:i a' => '12-hour: 2:30 pm']),
                'timezone' => Field::select('Show times in', 'Africa/Kampala', array_combine(\DateTimeZone::listIdentifiers(), array_map(fn ($z) => str_replace(['_', '/'], [' ', ' / '], $z), \DateTimeZone::listIdentifiers())))
                    ->hint(__('Times are stored in UTC and shown in this timezone across the site, emails and exports.')),
                'phone_country' => Field::select('Default country for phone numbers', 'UG', Countries::options())
                    ->hint(__('Picked first in phone fields. People can choose any country.')),
                'phone_countries' => Field::multiselect(__('Countries at the top of the phone list'), ['UG', 'KE', 'TZ', 'RW', 'CD', 'SS', 'BI'], Countries::options()),
            ],

            'notifications' => [
                'from_name' => Field::text('Emails come from (name)', 'APXTRACT', 80)->required()->config('mail.from.name'),
                'reply_to' => Field::email(__('Replies go to'))->hint(__('Optional. Without it, replies go to the sending address.')),
                'signature' => Field::text('Sign-off at the end of emails', 'The APXTRACT team', 120),
                'consultation_received' => Field::bool(__('Email the team about a new consultation request'), true)
                    ->hint(__('Goes to team members who can work on every consultation.')),
                'consultation_booked' => Field::bool(__('Email clients when a consultation is booked or its time moves'), true),
                'inquiry_received' => Field::bool(__('Email sellers about a new enquiry'), true),
                'listing_decided' => Field::bool(__('Email sellers when a listing is approved or sent back'), true),
                'profile_decided' => Field::bool(__('Email professionals and companies when their profile is approved or sent back'), true),
                'profile_inquiry' => Field::bool(__('Email professionals and companies about a new enquiry or hire request'), true),
                'service_order_updated' => Field::bool(__('Email clients and whoever delivers when a service order moves on'), true)
                    ->hint(__('Submitted, accepted, delivered, revision asked, approved, closed and cancelled. Messages show in the bell only.')),
                'offer_alerts' => Field::bool(__('Email offer alerts'), true)
                    ->hint(__('A followed seller lists a new offer, or a saved offer gets cheaper or takes orders again (FR-77). They always show in the bell.')),
                'order_updated' => Field::bool(__('Email buyers and sellers when an exchange order moves on'), true)
                    ->hint(__('New orders, proposals, agreement, payment details, payments sent and confirmed, handover, completion, cancellation and disputes. Chat messages show in the bell only.')),
                'export_ready' => Field::bool(__('Email people when a big export is ready'), true)
                    ->hint(__('Exports are always listed under My exports as well. Emails that confirm an address, reset a password or invite someone are always sent.')),
            ],

            'uploads' => [
                'photos_max' => Field::number(__('Photos per listing'), 12, 1, 40),
                'photo_mb' => Field::number(__('Largest photo'), 10, 1, 25, 'MB'),
                'photo_min_width' => Field::number(__('Smallest photo width'), 640, 200, 4000, 'pixels'),
                'photo_min_height' => Field::number(__('Smallest photo height'), 480, 200, 4000, 'pixels'),
                'photo_max_side' => Field::number(__('Photos are scaled down to'), 2400, 800, 6000, __('pixels on the longest side')),
                'photo_quality' => Field::number(__('WebP quality'), 82, 40, 100, '%')->hint(__('82 keeps photos sharp at about a tenth of the size of a camera JPEG.')),
                'photo_links' => Field::bool(__('Allow photos from a link'), true)->hint(__('Signed-in people can paste the address of a photo on a public website instead of choosing a file. The server fetches it (never from this server or a private network), and they crop and adjust it before it uploads. Only add photos you have the right to use.')),
                'video_mb' => Field::number(__('Largest video'), 50, 1, 500, 'MB'),
                'document_mb' => Field::number(__('Largest report (PDF)'), 20, 1, 100, 'MB'),
                'model_mb' => Field::number(__('Largest 3D model (.glb)'), 25, 1, 200, 'MB'),
                'avatar_mb' => Field::number(__('Largest profile photo'), 5, 1, 20, 'MB'),
            ],

            // P0-16: new uploads go to the bucket while it is on; files already stored stay where they are
            // until `php artisan apx:storage:move` copies them across.
            'storage' => [
                'driver' => Field::select(__('Keep new files'), 'server', [
                    'server' => __('On this server'),
                    'bucket' => __('In an S3-compatible bucket'),
                ])->hint(__('Test the bucket below before switching. Files already uploaded stay where they are until they are moved.')),
                'endpoint' => Field::url(__('Endpoint'), '')
                    ->hint(__('Empty for Amazon S3. Cloudflare R2: https://<account id>.r2.cloudflarestorage.com. Backblaze B2: https://s3.<region>.backblazeb2.com.')),
                'region' => Field::text(__('Region'), 'auto', 40)->hint(__('"auto" for Cloudflare R2; for others, the bucket\'s region, such as eu-west-1.')),
                'bucket' => Field::text(__('Bucket'), '', 120),
                'key' => Field::text(__('Access key ID'), '', 255),
                'secret' => Field::secret(__('Secret access key')),
                'path_style' => Field::bool(__('Use path-style addresses'), false)->hint(__('On for MinIO and some other providers; off for Amazon S3, R2 and B2.')),
                'public_url' => Field::url(__('Public address of the bucket'), '')
                    ->hint(__('Where photos and logos are shown from, such as a custom domain or the r2.dev address. Private files (orders, KYC, invoices) are always served through the site.')),
                'public_acl' => Field::bool(__('Mark public files as public'), false)
                    ->hint(__('Only for providers that use object permissions (ACLs), such as Amazon S3 with ACLs on. R2 and B2 make a bucket public in their own console.')),
            ],

            // T-22: Meilisearch, optional; the database search is the default and the fallback.
            'search' => [
                'engine' => Field::select(__('Search with'), 'database', [
                    'database' => __('The database (built in)'),
                    'meilisearch' => __('Meilisearch'),
                ])->hint(__('Meilisearch is faster on large catalogues and forgives typos. If it stops answering, the site searches the database instead.')),
                'host' => Field::url(__('Meilisearch address'), '')->hint(__('Such as https://search.example.com or http://127.0.0.1:7700.')),
                'key' => Field::secret(__('API key'))->hint(__('A key that can manage the index: the master key, or an admin API key.')),
                'prefix' => Field::text(__('Index name prefix'), 'apx_', 40)->rules(['nullable', 'regex:/^[a-zA-Z0-9_-]*$/'])
                    ->hint(__('Lets staging and live share one Meilisearch server.')),
                'rebuild_hours' => Field::number(__('Rebuild the index at least every'), 6, 1, 168, __('hours'))
                    ->hint(__('It is also rebuilt within five minutes of any change to a mineral, listing, profile, service or Help page.')),
            ],

            // FR-123: the news sources themselves are listed in Dashboard → Mineral news.
            'news' => [
                'feeds_enabled' => Field::bool(__('Read the news sources'), true)
                    ->hint(__('New articles become drafts in Mineral news. Nothing is published until someone writes a summary and publishes it.')),
                'fetch_hours' => Field::number(__('Read each source every'), 6, 1, 168, __('hours')),
                'max_age_days' => Field::number(__('Skip articles older than'), 14, 1, 365, __('days')),
                'max_per_fetch' => Field::number(__('Most drafts from one source at a time'), 20, 1, 100, null),
                'keywords' => Field::textarea(__('Words that make an article relevant'), 'mining, mine, mineral, minerals, gold, copper, cobalt, tin, tungsten, wolfram, coltan, tantalum, lithium, iron ore, phosphate, graphite, rare earth, oil, quarry, DGSM, geological survey, exploration licence', 1000)
                    ->hint(__('Separated by commas. An article must mention one of them, unless a source has its own list. Google News searches already choose their topic.')),
            ],

            // FR-25: the official cadastre; FR-24: optional map-server layers (WMS) beside the cited points.
            'maps' => [
                'cadastre_url' => Field::url(__('Official mining cadastre'), 'https://dgsmportal.minerals.go.ug/')
                    ->hint(__('Linked from the atlas, mines and claim listings, so people check licences at the source. Uganda: the DGSM Mining Cadastre portal.')),
                'cadastre_name' => Field::text(__('Its name'), 'Uganda Mining Cadastre Portal (DGSM)', 120),
                'geology_wms_url' => Field::url(__('Geology map server (WMS)'), '')
                    ->hint(__('Optional. A WMS address from DGSM or OneGeology, ending before the "?". Shown as a layer people can switch on.')),
                'geology_wms_layers' => Field::text(__('Geology layer names'), '', 255)->hint(__('As the server lists them, separated by commas.')),
                'geology_attribution' => Field::text(__('Geology credit'), '', 255)->hint(__('Shown on the map, e.g. "Geology © DGSM Uganda".')),
                'licences_wms_url' => Field::url(__('Licence areas map server (WMS)'), '')
                    ->hint(__('Optional. Only with the cadastre office\'s permission. Without it, the map links to the cadastre instead.')),
                'licences_wms_layers' => Field::text(__('Licence layer names'), '', 255),
                'licences_attribution' => Field::text(__('Licence areas credit'), '', 255),
            ],

            'prices' => [
                'stale_hours' => Field::number(__('Flag a price as out of date'), 24, 1, 2160, __('hours after its day ends'))
                    ->hint(__('The site marks older prices “Out of date” instead of hiding them.')),
                'quote_max_days' => Field::number(__('Longest a manual quote can last'), 14, 1, 90, 'days')
                    ->hint(__('Every quote needs an end date no further away than this.')),
                // FR-34: automatic prices. Each mineral's feed is set in Dashboard → Prices.
                'feeds_enabled' => Field::bool(__('Fetch prices automatically'), true)
                    ->hint(__('Minerals with a feed in Dashboard → Prices get their prices from it. The rest keep the prices your team types in.')),
                'worldbank_hours' => Field::number(__('Check the World Bank every'), 24, 1, 720, __('hours'))
                    ->hint(__('The World Bank publishes monthly averages early each month. Once a day is plenty.')),
                'worldbank_url' => Field::url(__('World Bank workbook address'), WorldBank::DEFAULT_URL)
                    ->hint(__('The "Monthly prices" Excel file on the World Bank Commodity Markets page. If it moves, the site looks for the new link on that page by itself.')),
                'api_minutes' => Field::number(__('Ask paid price services every'), 60, 5, 1440, __('minutes'))
                    ->hint(__('Each request counts against your plan. 60 minutes is about 720 requests a month for each service in use.')),
                'metals_api_key' => Field::secret(__('Metals-API access key'), 200)->hint(__('From metals-api.com → Dashboard. Leave empty if you do not use it.')),
                'metalpriceapi_key' => Field::secret(__('MetalpriceAPI key'), 200)->hint(__('From metalpriceapi.com → Dashboard. Leave empty if you do not use it.')),
                'metals_dev_key' => Field::secret(__('Metals.dev API key'), 200)->hint(__('From metals.dev → Dashboard. Leave empty if you do not use it.')),
                'feed_replaces_manual' => Field::bool(__('Feeds replace prices typed in for the same day'), false)
                    ->hint(__('Off: a price your team entered stands, and the feed skips that day.')),
            ],

            'exports' => [
                'now_rows' => Field::number(__('Rows downloaded straight away'), 5000, 100, 50000, 'rows')->config('exports.now')
                    ->hint(__('Bigger exports are prepared in the background and emailed.')),
                'max_rows' => Field::number(__('Most rows in one export'), 100000, 1000, 1000000, 'rows')->config('exports.max'),
                'keep_days' => Field::number(__('Keep background exports for'), 7, 1, 90, 'days'),
                'format' => Field::select('Format chosen first', 'csv', ['csv' => 'CSV', 'xlsx' => 'Excel (.xlsx)']),
                'heading' => Field::bool(__('Start spreadsheets with a heading'), true)
                    ->hint(__('Excel files get the organisation, list name, who exported it and when, above the table. CSV files stay plain so other programs can read them.')),
                'organisation' => Field::text('Organisation in the heading', 'APXTRACT', 120),
                'note' => Field::text('Note under the heading', 'Confidential: for the named recipient only.', 200),
                'date_in_name' => Field::bool(__('Put the date in file names'), true)->hint('listings-2026-12-15.csv instead of listings.csv'),
            ],

            'exchange' => [
                'payment_days' => Field::number(__('Buyers pay within'), 5, 1, 60, __('days of agreeing terms'))
                    ->hint(__('Shown on the order as the date to pay by. After it, the seller can cancel an unpaid order.')),
                // FR-113: limits by verification level, in the default currency; 0 = no limit. They apply only while identity checks are on.
                'limit_unverified' => Field::number(__('Largest order for people not verified'), 0, 0, 100000000, null)
                    ->hint('In the default currency. 0 = no limit. Applies only while identity checks are turned on; larger orders ask the buyer or seller to verify.'),
                'limit_individual' => Field::number(__('Largest order for verified individuals'), 0, 0, 100000000, null)
                    ->hint(__('Businesses, producers, suppliers and service providers have no limit.')),
                'alert_over' => Field::number(__('Tell the team about orders over'), 0, 0, 100000000, null)
                    ->hint('In the default currency. 0 = off. People who settle disputes get a note in the dashboard.'),
                // Order chat: how live it is, and voice notes.
                'chat_refresh_seconds' => Field::number(__('Chat checks for new messages every'), 5, 2, 120, __('seconds'))
                    ->hint(__('While the order page is open and visible. Shorter feels more live but costs the server more; on shared hosting keep 5 or more.')),
                'voice_notes' => Field::bool(__('Allow voice notes in the order chat'), true)
                    ->hint(__('Buyers and sellers can record a short message in the browser. Kept with the order like any other file.')),
                'voice_max_seconds' => Field::number(__('Longest voice note'), 120, 10, 600, __('seconds')),
            ],

            // FR-130: the mail server, set by an admin instead of in .env.
            'mail' => [
                'driver' => Field::select(__('Send emails through'), 'server', [
                    'server' => __('The server\'s own settings (.env)'),
                    'smtp' => __('This mail server (SMTP)'),
                    'log' => __('Nowhere: write them to the log (testing only)'),
                ])->hint(__('Most email services (Google Workspace, Zoho, Brevo, Mailgun, Amazon SES, your host\'s mailbox) give you SMTP details: a server, port, username and password.')),
                'host' => Field::text(__('SMTP server'), '', 255)->hint(__('For example smtp.hostinger.com or smtp-relay.brevo.com.')),
                'port' => Field::text(__('Port'), '587', 5)->rules(['required', 'regex:/^[1-9][0-9]{0,4}$/']), // text: no thousands separator in 2525
                'scheme' => Field::select(__('Security'), 'smtp', [
                    'smtp' => __('STARTTLS (usually port 587)'),
                    'smtps' => __('SSL/TLS (usually port 465)'),
                ]),
                'username' => Field::text(__('Username'), '', 255),
                'password' => Field::secret(__('Password or API key')),
                'from_address' => Field::email(__('Emails come from (address)'))
                    ->hint(__('An address on a domain your mail service is allowed to send for, such as no-reply@apxtract.com. The name is set in Notifications.')),
            ],

            // FR-130: text messages through Africa's Talking, for people who add a phone number and agree.
            'sms' => [
                'enabled' => Field::bool(__('Send text messages'), false)
                    ->hint(__('When on, people can add a mobile number on their account and agree to get the updates below by text. Each message is charged to the Africa\'s Talking account.')),
                'username' => Field::text(__('Africa\'s Talking username'), '', 100)
                    ->hint(__('The app\'s username in your Africa\'s Talking account. Use "sandbox" to try it in their simulator without sending real messages.')),
                'api_key' => Field::secret(__('API key')),
                'sender_id' => Field::text(__('Sender ID'), '', 11)->rules(['nullable', 'string', 'max:11', 'regex:/^[A-Za-z0-9 ]*$/'])
                    ->hint(__('The name or short code messages come from, as approved by Africa\'s Talking (up to 11 letters or digits). Leave empty for their default.')),
                'messages' => Field::multiselect(__('Send these by text'), ['order_updated', 'service_order_updated', 'consultation_booked'], [
                    'order_updated' => __('Exchange order steps: new order, terms agreed, payment, handover, disputes'),
                    'service_order_updated' => __('Service order steps: accepted, delivered, approved, cancelled'),
                    'consultation_booked' => __('Consultation booked or moved'),
                    'inquiry_received' => __('New enquiry or hire request'),
                    'listing_decided' => __('Listing approved or sent back'),
                    'kyc_updated' => __('Identity check decided'),
                ])->hint(__('Only to people who added a number and agreed. Chat messages stay in the bell and email.')),
            ],

            // FR-80, D-35: Pesapal API 3.0. People pay on Pesapal's page; we never see card details.
            'payments' => [
                'enabled' => Field::bool(__('Let clients pay invoices online'), false)
                    ->hint(__('Adds Pay online to unpaid invoices. The invoice is marked paid when Pesapal confirms the money arrived.')),
                'environment' => Field::select(__('Pesapal account'), 'sandbox', [
                    'sandbox' => __('Sandbox: test payments, no real money'),
                    'live' => __('Live: real payments'),
                ])->hint(__('Sandbox and live accounts have different keys. Switch both together.')),
                'consumer_key' => Field::secret(__('Consumer key')),
                'consumer_secret' => Field::secret(__('Consumer secret')),
                // FR-85: the buyer pays APXTRACT; the money is held until delivery, then paid out to the seller.
                'exchange_enabled' => Field::bool(__('Let buyers pay exchange orders online'), false)
                    ->hint(__('Adds Pay online to agreed orders on ore, tailings and equipment. The money is held by APXTRACT until the buyer confirms receipt or the inspection window ends, then paid out to the seller. Mines and claims are never paid online.')),
                'payout_days' => Field::number(__('Pay sellers within'), 3, 0, 30, __('working days of release'))
                    ->hint(__('A payout not sent by then is listed in Reconciliation.')),
            ],

            // FR-83, D-26: what APXTRACT earns. Each order keeps the rule it was agreed under.
            'commission' => [
                'enabled' => Field::bool(__('Charge commission'), false)
                    ->hint(__('Turn on once legal advice confirms the rates and how they are collected. Orders agreed before then are never charged.')),
                'starts_on' => Field::text(__('Charge orders agreed from'), '', 10)->rules(['nullable', 'date_format:Y-m-d'])
                    ->hint(__('A date as 2027-01-31. Empty: from the moment commission is turned on.')),
                'min_rate' => Field::number(__('Lowest rate allowed'), 5, 0, 50, '%', 2)
                    ->hint(__('Every rate below, and every override, must be inside this range (D-26: 5% to 10%).')),
                'max_rate' => Field::number(__('Highest rate allowed'), 10, 0, 50, '%', 2),
                'rate_services' => Field::number(__('Services by experts and companies'), 10, 0, 50, '%', 2)
                    ->hint(__('Work ordered from a provider\'s profile. Our own services carry no commission.')),
                'rate_ore' => Field::number(__('Ore and minerals'), 5, 0, 50, '%', 2),
                'rate_tailings' => Field::number(__('Tailings'), 5, 0, 50, '%', 2),
                'rate_equipment' => Field::number(__('Equipment'), 5, 0, 50, '%', 2),
                'bearer' => Field::select(__('Who pays it'), 'seller', [
                    'seller' => __('The seller or provider: taken from what they receive'),
                    'buyer' => __('The buyer or client: added to what they pay'),
                    'split' => __('Half each'),
                ]),
                'due' => Field::select(__('When it is due'), 'completed', [
                    'completed' => __('When the order is complete (receipt confirmed, or the work approved)'),
                    'paid' => __('When the buyer\'s payment is confirmed'),
                ]),
                'collection' => Field::select(__('How it is collected'), 'deduct', [
                    'deduct' => __('Kept from the payment when APXTRACT holds it; invoiced otherwise'),
                    'invoice' => __('Always invoiced separately'),
                ])->hint(__('Pesapal cannot split a payment between accounts, so commission is either kept back before a payout or invoiced.')),
                'refund' => Field::select(__('If the order is refunded or cancelled'), 'refund', [
                    'refund' => __('Commission is refunded or its invoice voided'),
                    'keep' => __('Commission is kept'),
                ]),
                'invoice_days' => Field::number(__('Commission invoices due in'), 14, 0, 90, __('days')),
            ],

            'kyc' => [
                'open' => Field::bool(__('Ask people to verify their identity'), false)
                    ->hint('Shows the identity check after sign-up and on the dashboard. Turn on only once the DPIA is done and retention is agreed (docs/06-privacy.md).'),
                'enforce' => Field::bool(__('Require a verified identity to publish'), false)
                    ->hint(__('Listings, expert and company profiles, and accepting paid work need a verified identity. Needs the identity check turned on.')),
                'expiry_reminder_days' => Field::number(__('Remind people before their document expires'), 30, 1, 180, 'days'),
            ],

            'invoices' => [
                'enabled' => Field::bool(__('Issue invoices'), false)
                    ->hint(__('Turn on once our accountant confirms what an invoice must show, including whether it must go through URA EFRIS.')),
                'legal_name' => Field::text('Legal name of the seller', '', 160),
                'tin' => Field::text('Tax identification number (TIN)', '', 40),
                'address' => Field::textarea(__('Address'), '', 500),
                'bank_details' => Field::textarea(__('Bank details for payment'), '', 1000)->hint(__('Shown on each invoice: bank, account name and number, branch, SWIFT.')),
                'prefix' => Field::text('Invoice number prefix', 'INV', 10),
                'vat_rate' => Field::number(__('VAT rate'), 0, 0, 30, '%', 1)->hint(__('0 while we are not VAT-registered. Uganda\'s standard rate is 18%.')),
                'vat_label' => Field::text('Tax line label', 'VAT', 40),
                'terms_days' => Field::number(__('Payment due after'), 14, 0, 90, 'days'),
                'footer' => Field::textarea(__('Footer note'), '', 500),
            ],

            'retention' => [
                'kyc_rejected_days' => Field::number(__('Delete identity files of rejected or replaced checks after'), 90, 1, 730, 'days')
                    ->hint(__('The decision and its reason stay; the selfie and documents go. Files of a verified check stay while it is current.')),
                'trash_days' => Field::number(__('Empty the trash after'), 30, 1, 365, 'days')->config('privacy.trash_days')
                    ->hint(__('Deleted listings, users and enquiries can be restored until then.')),
                'consultations_months' => Field::number(__('Keep closed consultations for'), 24, 1, 120, 'months')->config('privacy.consultations_months'),
                'audit_network_days' => Field::number(__('Keep IP addresses in the audit log for'), 90, 7, 730, 'days')->config('privacy.audit_network_days'),
                'unverified_account_days' => Field::number(__('Remove accounts never verified after'), 30, 1, 365, 'days')->config('privacy.unverified_account_days'),
                'invitation_days' => Field::number(__('Remove old invitations after'), 90, 7, 730, 'days')->config('privacy.invitation_days'),
                'notification_days' => Field::number(__('Remove notifications after'), 180, 7, 730, 'days')->config('privacy.notification_days')
                    ->hint(__('Notifications in the bell and on the Notifications page, read or not, and the log of text messages sent.')),
            ],
        ];
    }

    private static function build(): array
    {
        $fields = [];
        foreach (self::definitions() as $group => $list) {
            foreach ($list as $name => $field) {
                $field->key = "$group.$name";
                $field->group = $group;
                $fields[$field->key] = $field;
            }
        }

        return $fields;
    }
}
