<?php

namespace Database\Seeders;

use App\Enums\ConsultationStatus;
use App\Enums\ListingStatus;
use App\Enums\Role;
use App\Models\Consultation;
use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\RoleRequest;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo work for the queues (part of DemoSeeder): consultations in every state,
 * enquiries on the demo listings, and a role request. People and companies
 * are made up; every address ends in .test, so nothing is emailed. Each part
 * is skipped if it already ran.
 */
class DemoWorkSeeder extends Seeder
{
    /** name, service, details, status, days ago, booked in days (null = not booked), demo client's own */
    private const CONSULTATIONS = [
        ['Amina Nakato', 'geology', 'We hold an exploration licence near Kilembe and need a sampling plan for copper-cobalt before a JV partner visits in March.', 'new', 0, null, false],
        ['Joseph Okello', 'compliance', 'Our small-scale mining licence in Busia expires in April. We need help with the renewal and the environmental paperwork.', 'new', 1, null, false],
        ['Grace Atim', 'project-management', 'Looking for a project manager to oversee a 6-month tin processing upgrade at our plant in Ntungamo.', 'qualified', 3, null, false],
        ['Demo Client', 'geology', 'Second opinion on an assay report for a gold claim in Mubende before we make an offer.', 'booked', 5, 4, true],
        ['Samuel Mugisha', 'expert-sourcing', 'We need a metallurgist for three weeks to review tungsten recovery at a concentrator in Kabale.', 'booked', 6, 9, false],
        ['Ruth Namubiru', 'compliance', 'Guidance on export permits for a first shipment of vermiculite from Manafwa.', 'completed', 21, null, false],
        ['Peter Ssempijja', 'geology', 'Desk study for limestone near Tororo; we decided to wait a year.', 'lost', 30, null, false],
    ];

    /** name, email, phone, message, listing title */
    private const INQUIRIES = [
        ['Daniel Kato', 'daniel.kato@buyer.test', '+256 772 123456', 'Is the 40 t lot still available? We would like to inspect it next week and see the full assay report.', 'Copper sulphide ore, 40 t lot'],
        ['Mercy Achieng', 'mercy@tinworks.test', null, 'Interested in the tailings as a joint venture. What grade did the most recent sampling show across the pile?', 'Cassiterite tailings, 120 t'],
        ['Demo Client', 'client@apxtract.test', null, 'Can you deliver the concentrate to Kampala, and what is the price for the full 8 t?', 'Wolframite concentrate, 8 t'],
    ];

    public function run(): void
    {
        $this->consultations();
        $this->inquiries();
        $this->roleRequest();
    }

    private function consultations(): void
    {
        if (Consultation::withTrashed()->where('source', 'demo')->exists()) {
            return;
        }
        $client = User::firstWhere('email', 'client@apxtract.test');
        $staff = User::firstWhere('email', 'staff@apxtract.test');

        foreach (self::CONSULTATIONS as [$name, $service, $details, $status, $daysAgo, $bookedIn, $own]) {
            $at = now()->subDays($daysAgo)->setTime(9 + $daysAgo % 6, 15);
            $email = $own ? 'client@apxtract.test' : str($name)->lower()->replace(' ', '.').'@example.test';
            $c = Consultation::create(['user_id' => $own ? $client?->id : null, 'name' => $name, 'email' => $email, 'service' => $service, 'details' => $details, 'source' => 'demo']);
            $c->forceFill([
                'status' => ConsultationStatus::from($status),
                'assigned_to' => $status === 'new' ? null : $staff?->id,
                'booked_for' => $bookedIn === null ? null : now()->addDays($bookedIn)->setTime(10, 0),
                'notes' => $status === 'new' ? null : 'Called back the same day.',
                'created_at' => $at,
                'updated_at' => $at,
            ])->save();
        }
    }

    private function inquiries(): void
    {
        $client = User::firstWhere('email', 'client@apxtract.test');
        foreach (self::INQUIRIES as $i => [$name, $email, $phone, $body, $title]) {
            $listing = Listing::where('title', $title)->where('status', ListingStatus::Approved)->first();
            if (! $listing || $listing->inquiries()->withTrashed()->exists()) {
                continue;
            }
            $inquiry = new Inquiry(['user_id' => $email === 'client@apxtract.test' ? $client?->id : null, 'name' => $name, 'email' => $email, 'phone' => $phone, 'body' => $body]);
            $inquiry->subject()->associate($listing);
            $inquiry->forceFill(['verified_at' => now()->subHours(20 - $i * 5), 'created_at' => now()->subHours(20 - $i * 5)])->save();
        }
    }

    private function roleRequest(): void
    {
        $client = User::firstWhere('email', 'client@apxtract.test');
        if (! $client || RoleRequest::where('user_id', $client->id)->exists()) {
            return;
        }
        RoleRequest::create(['user_id' => $client->id, 'role' => Role::Professional->value,
            'note' => 'I am a field geologist with ten years in the Karamoja and Kigezi belts and would like to offer site visits.']);
    }
}
