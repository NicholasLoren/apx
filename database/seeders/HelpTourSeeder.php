<?php

namespace Database\Seeders;

use App\Enums\KycStatus;
use App\Enums\ListingStatus;
use App\Enums\ProfileStatus;
use App\Enums\Role;
use App\Models\District;
use App\Models\KycCheck;
use App\Models\Listing;
use App\Models\ListingType;
use App\Models\Mine;
use App\Models\Mineral;
use App\Models\ProviderService;
use App\Models\User;
use App\Support\Exchange\Orders;
use App\Support\Marketplace\Vetting;
use App\Support\Network\Mines;
use App\Support\Network\Profiles;
use App\Support\Settings\Settings;
use App\Support\Work\ServiceOrders;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Sample activity for the Help Center screenshots (FR-03), on top of the
 * demo data: an exchange offer with orders at each step, expert profiles
 * and a provider service, a service order, a mine, saved offers, listing
 * checks and identity checks. Every account is a demo account (.test, never
 * emailed). Built through the app's own services, so each screen shows a
 * real state. Run only by tests/Browser/help-screenshots.mjs, on a scratch
 * database: it turns identity checks and invoices on.
 */
class HelpTourSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class); // with APP_ENV=local this includes the demo accounts and listings

        $admin = User::where('email', 'admin@apxtract.test')->firstOrFail();
        $staff = User::where('email', 'staff@apxtract.test')->firstOrFail();
        $seller = User::where('email', 'lister@apxtract.test')->firstOrFail();
        $buyer = User::where('email', 'client@apxtract.test')->firstOrFail();
        $geologist = $this->account('geologist@apxtract.test', 'Grace Atim', Role::Professional);
        $firm = $this->account('firm@apxtract.test', 'Rwenzori Geoscience Ltd', Role::Company);

        $offer = $this->offer($seller);
        $this->orders($offer, $buyer, $seller);
        app(Vetting::class)->record($staff, $offer, ['kind' => 'assay', 'checked_by' => 'lab', 'checker_name' => 'Kampala assay laboratory', 'reference' => 'ASY-2612-118', 'checked_on' => now()->subDays(9)->toDateString(), 'note' => 'Composite of six samples: 1.9% Cu.']);
        app(Vetting::class)->record($staff, $offer, ['kind' => 'inspection', 'checked_on' => now()->subDays(4)->toDateString(), 'note' => 'Stockpile seen at the portal; about 100 t.']);

        DB::table('saved_offers')->insertOrIgnore(['user_id' => $buyer->id, 'listing_id' => $offer->id, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('followed_sellers')->insertOrIgnore(['user_id' => $buyer->id, 'seller_id' => $seller->id, 'created_at' => now(), 'updated_at' => now()]);

        $profile = $this->profile($geologist, 'individual', [
            'name' => 'Grace Atim', 'title' => 'Exploration geologist', 'headline' => 'Copper and cobalt exploration in the Rwenzori belt',
            'bio' => 'Twelve years mapping and sampling copper and cobalt prospects in western Uganda, from first reconnaissance to drill programmes. I write reports that banks and the Directorate accept.',
            'disciplines' => ['geologist'], 'years_experience' => 12,
        ]);
        $this->profile($firm, 'company', [
            'slug' => 'rwenzori-geoscience', 'name' => 'Rwenzori Geoscience Ltd', 'title' => 'Geological consultancy', 'headline' => 'Field mapping, sampling and resource estimates across Uganda',
            'bio' => 'A team of eight geologists and surveyors based in Kasese, working for exploration licence holders and small-scale miners since 2011.',
            'disciplines' => ['geologist', 'surveyor'], 'years_experience' => 14,
        ]);
        $service = ProviderService::create(['profile_id' => $profile->id, 'slug' => 'field-mapping', 'title' => 'Field mapping and sampling visit',
            'scope' => 'Two days on your licence: geological mapping, up to 20 rock or soil samples, and a short report with a map.',
            'deliverables' => "Geological map (PDF)\nSample list with coordinates\nShort report with next steps",
            'duration' => '2 weeks', 'price_minor' => 180000, 'currency' => 'USD', 'status' => 'published', 'submitted_at' => now()->subDays(8), 'published_at' => now()->subDays(7), 'reviewed_by' => $staff->id]);

        $work = app(ServiceOrders::class);
        $order = $work->orderProviderService($buyer, $service, 'Exploration licence near Kilembe, about 12 km². We need mapping of the old adits and samples from the waste dumps.');
        $work->accept($geologist, $order, 180000, 'USD', now()->addDays(12)->toDateString());
        $work->post($geologist, $order->fresh(), 'Thanks. I can be on site on Tuesday. Please send the licence map and any old reports you have.');

        $this->mine($admin);
        $this->kyc($buyer, $seller);

        app(Settings::class)->save(['kyc.open' => true, 'invoices.enabled' => true]);
    }

    private function account(string $email, string $name, Role $role): User
    {
        $user = User::firstOrCreate(['email' => $email], ['name' => $name, 'password' => 'password']);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->syncRoles([Role::Client->value, $role->value]);

        return $user;
    }

    private function offer(User $seller): Listing
    {
        $listing = Listing::create([
            'owner_id' => $seller->id, 'listing_type_id' => ListingType::where('slug', 'ore')->value('id'),
            'district_id' => District::where('slug', 'kasese')->value('id') ?? District::value('id'),
            'title' => 'Copper sulphide ore, 100 t stockpile',
            'body' => 'Chalcopyrite ore stockpiled at the portal of a licensed small-scale mine. Assayed by an independent laboratory; inspection on site by appointment. Buyer arranges transport from the site.',
            'price_minor' => 290000, 'currency' => 'USD', 'price_unit' => 't',
            'quantity' => 100, 'min_order' => 5, 'max_order' => 40, 'negotiable' => true,
            'payment_methods' => ['bank-transfer', 'card'], 'fulfilment' => ['collection', 'inspection'],
        ]);
        $listing->syncIntents(['sale']);
        $listing->minerals()->sync(Mineral::where('slug', 'copper')->pluck('id'));
        $listing->forceFill(['status' => ListingStatus::Approved, 'published_at' => now()->subDays(10), 'submitted_at' => now()->subDays(11)])->save();

        return $listing;
    }

    /** Three orders: waiting for payment, under inspection, completed and rated. */
    private function orders(Listing $offer, User $buyer, User $seller): void
    {
        $orders = app(Orders::class);
        $terms = ['price' => '2900', 'payment_method' => 'bank-transfer', 'handover' => 'inspection', 'inspection_days' => '3'];
        $details = "Ruwenzori Ores Ltd\nStanbic Bank Uganda, Kasese branch\nAccount 9030012345678\nUse the order reference as the payment reference.";
        $proof = fn () => UploadedFile::fake()->createWithContent('transfer-slip.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");

        // Completed and rated.
        $done = $orders->start($buyer, $offer, ['quantity' => '8'] + $terms, 'First lot for our trial run.');
        $orders->accept($seller, $done, $done->currentProposal()->id);
        $orders->setPaymentDetails($seller, $done->fresh(), $details);
        $orders->recordPayment($buyer, $done->fresh(), ['paid_on' => now()->toDateString(), 'reference' => 'FT2612130017'], [$proof()]);
        $orders->confirmPayment($seller, $done->fresh());
        $orders->fulfil($seller, $done->fresh(), 'Loaded onto your truck at the portal; weighbridge ticket attached.', []);
        $orders->confirmReceipt($buyer, $done->fresh());
        $orders->rate($buyer, $done->fresh(), 5, 'Grade matched the assay and loading was quick.');
        $orders->rate($seller, $done->fresh(), 5, 'Paid on time.');

        // Under inspection.
        $inspect = $orders->start($buyer, $offer, ['quantity' => '12'] + $terms);
        $orders->accept($seller, $inspect, $inspect->currentProposal()->id);
        $orders->setPaymentDetails($seller, $inspect->fresh(), $details);
        $orders->recordPayment($buyer, $inspect->fresh(), ['paid_on' => now()->toDateString(), 'reference' => 'FT2612170042'], [$proof()]);
        $orders->confirmPayment($seller, $inspect->fresh());
        $orders->fulfil($seller, $inspect->fresh(), 'Collected by your driver this morning, 12.1 t on the weighbridge.', []);

        // Agreed after a counteroffer, waiting for payment, with a short chat.
        $open = $orders->start($buyer, $offer, ['quantity' => '20', 'price' => '2750'] + $terms, 'Could you do 2,750 for 20 t? We can collect next week.');
        $orders->propose($seller, $open, ['quantity' => '20', 'price' => '2825'] + $terms);
        $orders->accept($buyer, $open->fresh(), $open->fresh()->currentProposal()->id);
        $orders->setPaymentDetails($seller, $open->fresh(), $details);
        $orders->post($buyer, $open->fresh(), 'Thanks. We will pay by bank transfer on Monday.');
        $orders->post($seller, $open->fresh(), 'Good. I will confirm here as soon as it arrives.');
    }

    private function profile(User $owner, string $kind, array $attrs)
    {
        $profile = app(Profiles::class)->create($owner, $kind);
        $profile->forceFill($attrs + ['status' => ProfileStatus::Published, 'published_at' => now()->subDays(20)])->save();
        $profile->districts()->sync(District::whereIn('slug', ['kasese', 'kabarole'])->pluck('id'));
        $profile->minerals()->sync(Mineral::whereIn('slug', ['copper', 'cobalt'])->pluck('id'));

        return $profile->fresh();
    }

    private function mine(User $admin): void
    {
        $mine = Mine::create(['slug' => 'nyamwamba-copper-workings', 'name' => 'Nyamwamba copper workings', 'district_id' => District::where('slug', 'kasese')->value('id') ?? District::value('id'),
            'locality' => 'Bugoye sub-county', 'summary' => 'Small-scale underground workings on an old copper adit, worked by a registered cooperative since 2019.',
            'operator' => 'Nyamwamba Miners Cooperative', 'show_operator' => true, 'latitude' => 0.2711, 'longitude' => 30.0989, 'show_coordinates' => false,
            'consent_by' => 'Cooperative chairperson', 'consent_role' => 'Chairperson', 'consent_on' => now()->subDays(14)->toDateString(), 'consent_method' => 'letter',
            'created_by' => $admin->id]);
        $mine->minerals()->sync(Mineral::where('slug', 'copper')->pluck('id'));
        app(Mines::class)->publish($admin, $mine);
    }

    /** The buyer is a verified individual; the seller's company check waits for review. */
    private function kyc(User $buyer, User $seller): void
    {
        KycCheck::create(['user_id' => $buyer->id, 'kind' => 'person', 'status' => KycStatus::Verified, 'legal_name' => $buyer->name, 'id_type' => 'national-id',
            'address_type' => 'utility-bill', 'submitted_at' => now()->subDays(5), 'decided_at' => now()->subDays(4), 'id_expires_on' => now()->addYears(4)->toDateString()]);
        $buyer->forceFill(['identity_verified_at' => now()->subDays(4)])->save();
        KycCheck::create(['user_id' => $seller->id, 'kind' => 'company', 'status' => KycStatus::Pending, 'legal_name' => $seller->name, 'id_type' => 'passport',
            'address_type' => 'bank-statement', 'company_name' => 'Ruwenzori Ores Ltd', 'registration_number' => '80020012345', 'licence_number' => 'SML 0412', 'submitted_at' => now()->subHours(20)]);
    }
}
