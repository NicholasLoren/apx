<?php

use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\Dashboard\BackupDownloadController;
use App\Http\Controllers\Dashboard\ConsultationFileController;
use App\Http\Controllers\Dashboard\ExportDownloadController;
use App\Http\Controllers\Dashboard\ImageFromLinkController;
use App\Http\Controllers\Dashboard\KycFileController;
use App\Http\Controllers\Dashboard\OrderFileController;
use App\Http\Controllers\Dashboard\OverviewController;
use App\Http\Controllers\Dashboard\ServiceOrderFileController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\Payments\PesapalController;
use App\Http\Controllers\Site\AtlasController;
use App\Http\Controllers\Site\DistrictController;
use App\Http\Controllers\Site\ExchangeController;
use App\Http\Controllers\Site\ExpertController;
use App\Http\Controllers\Site\MarketplaceController;
use App\Http\Controllers\Site\NewsController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\SearchController;
use App\Http\Controllers\Site\ServiceController;
use App\Livewire\Dashboard\Settings;
use App\Models\Consultation;
use App\Models\Invoice;
use App\Models\Listing;
use App\Models\Mine;
use App\Models\Order;
use App\Models\Service;
use App\Models\ServiceOrder;
use App\Models\SourcingBrief;
use App\Models\User;
use App\Support\Auditor;
use App\Support\Finance\Invoices;
use App\Support\Lists\Lists;
use App\Support\Reports\Reports;
use App\Support\Settings\Catalogue as SettingsCatalogue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
| Public pages are server-rendered Blade; interactive parts are Livewire.
| Areas are grouped as in docs/04-technology-stack.md §8. Everyone signs in
| to one dashboard that follows their permissions (D-11); queues at /horizon
| (Admin only).
*/

Route::view('/', 'pages.home')->name('home');

// Public pages (NFR-11). Sample content until each module lands; see HomeContent.
Route::get('/atlas', [AtlasController::class, 'index'])->name('atlas.index');
Route::get('/atlas/{slug}', [AtlasController::class, 'show'])->name('atlas.show');
Route::get('/prices', [AtlasController::class, 'prices'])->name('prices');
Route::get('/districts', [DistrictController::class, 'index'])->name('districts.index');
Route::get('/districts/{district:slug}', [DistrictController::class, 'show'])->name('districts.show');
Route::get('/marketplace', [MarketplaceController::class, 'index'])->name('marketplace.index');
Route::get('/marketplace/{slug}', [MarketplaceController::class, 'show'])->name('marketplace.show');
Route::match(['get', 'post'], '/marketplace/{slug}/documents/{uuid}', [MarketplaceController::class, 'document'])
    ->middleware('throttle:30,1')->name('listings.document');
Route::get('/enquiries/{inquiry}/confirm', [MarketplaceController::class, 'confirmInquiry'])
    ->middleware(['signed', 'throttle:10,1'])->name('inquiries.confirm');
Route::get('/news', NewsController::class)->name('news');
// P2P exchange (docs/09-p2p-exchange.md, step A): offers to buy from, and how to sell.
Route::get('/exchange', [ExchangeController::class, 'index'])->name('exchange.index');
Route::get('/exchange/sell', [ExchangeController::class, 'sell'])->name('exchange.sell');
Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
Route::get('/services/{family}', [ServiceController::class, 'family'])->whereIn('family', array_keys(Service::FAMILIES))->name('services.family');
Route::permanentRedirect('/services/exploration-and-geology', '/services/core'); // sample pages before the catalogue (FR-10)
Route::permanentRedirect('/services/licensing-and-compliance', '/services/governance');
Route::get('/services/{slug}', [ServiceController::class, 'show'])->name('services.show');
Route::get('/search', SearchController::class)->middleware('throttle:60,1')->name('search');
Route::view('/experts', 'pages.experts')->name('experts');
Route::view('/suppliers', 'pages.suppliers')->name('suppliers');
Route::view('/mines', 'pages.mines.index')->name('mines.index');
Route::get('/mines/{mine:slug}', function (Mine $mine) { // FR-47: public only with recorded consent
    abort_unless($mine->isPublic(), 404);
    $mine->load('district', 'minerals');

    return view('pages.mines.show', ['mine' => $mine, 'listings' => $mine->listings()->published()->with('type', 'district', 'media')->latest('published_at')->limit(12)->get()]);
})->name('mines.show');
Route::get('/experts/{profile}', [ExpertController::class, 'show'])->name('experts.show');
Route::get('/experts/{profile}/services/{slug}', [ExpertController::class, 'service'])->name('experts.service');
Route::view('/specimens', 'pages.specimens')->name('specimens');
Route::view('/book', 'pages.book')->name('book');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/standards', [PageController::class, 'page'])->defaults('slug', 'standards')->name('standards');
Route::get('/help', [PageController::class, 'help'])->name('help.index');
Route::get('/help/{slug}', [PageController::class, 'article'])->name('help.show');

// Legal notices (GDPR, Uganda DPPA 2019), edited in Dashboard → Pages. Drafts until legal review (T-31).
Route::get('/privacy', [PageController::class, 'legal'])->defaults('slug', 'privacy')->name('privacy');
Route::get('/cookies', [PageController::class, 'legal'])->defaults('slug', 'cookies')->name('cookies');
Route::get('/terms', [PageController::class, 'legal'])->defaults('slug', 'terms')->name('terms');

// Sign in, sign up or connect with Google or X (D-18). Signed-in users connect.
Route::middleware('throttle:20,1')->group(function () {
    Route::get('/auth/{provider}/redirect', [SocialAuthController::class, 'redirect'])->name('social.redirect');
    Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])->name('social.callback');
});
Route::delete('/auth/{provider}', [SocialAuthController::class, 'disconnect'])->middleware('auth')->name('social.disconnect');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/account', fn () => view('pages.account', ['user' => auth()->user()]))->name('account');
    // The image editor's "From a link": fetches a public photo to edit before upload.
    Route::post('/images/from-link', ImageFromLinkController::class)->middleware('throttle:20,1')->name('images.from-link');

    // One dashboard for everyone; menu and screens follow permissions (D-11).
    Route::get('/dashboard', OverviewController::class)->name('dashboard');
    Route::view('/dashboard/consultations', 'dashboard.consultations')->name('dashboard.consultations'); // own or all: checked inside
    Route::view('/dashboard/listings', 'dashboard.listings')->name('dashboard.listings'); // own or all: checked inside
    Route::get('/dashboard/listings/new', fn () => view('dashboard.listing-form', ['listing' => null]))->middleware('can:listings.create')->name('dashboard.listings.create');
    Route::get('/dashboard/listings/{listing}', fn (Listing $listing) => view('dashboard.listing', ['listing' => $listing]))->name('dashboard.listings.show'); // owner or all: checked inside
    Route::get('/dashboard/listings/{listing}/edit', fn (Listing $listing) => view('dashboard.listing-form', ['listing' => $listing]))->name('dashboard.listings.edit'); // owner or all: checked inside
    Route::get('/dashboard/users/{user}', fn (User $user) => view('dashboard.user', ['user' => $user]))->name('dashboard.users.show'); // own or all: checked inside
    Route::get('/dashboard/consultations/{consultation}', fn (Consultation $consultation) => view('dashboard.consultation', ['consultation' => $consultation]))->name('dashboard.consultations.show'); // own or all: checked inside
    Route::get('/dashboard/consultations/{consultation}/files/{uuid}', ConsultationFileController::class)->middleware('throttle:120,1')->name('dashboard.consultations.file');
    Route::view('/dashboard/moderation', 'dashboard.moderation')->middleware('can:listings.moderate')->name('dashboard.moderation');
    Route::view('/dashboard/role-requests', 'dashboard.role-requests')->middleware('can:roleRequests.decide')->name('dashboard.role-requests');
    Route::view('/dashboard/users', 'dashboard.users')->middleware('can:users.browse')->name('dashboard.users');
    Route::view('/dashboard/audit', 'dashboard.audit-log')->middleware('can:audit.browse')->name('dashboard.audit');
    Route::view('/dashboard/trash', 'dashboard.trash')->name('dashboard.trash'); // per-type restore grants: checked inside
    Route::view('/dashboard/roles', 'dashboard.roles')->middleware('can:roles.browse')->name('dashboard.roles');
    Route::view('/dashboard/invitations', 'dashboard.invitations')->middleware('can:invitations.browse')->name('dashboard.invitations');
    Route::view('/dashboard/exports', 'dashboard.exports')->name('dashboard.exports'); // each person sees only their own
    Route::view('/dashboard/notifications', 'dashboard.notifications')->name('dashboard.notifications'); // each person sees only their own
    Route::get('/dashboard/notifications/{id}', function (string $id) {
        // From the bell: mark one of the person's own notifications read, then follow it (links are built with route()).
        $notification = auth()->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();
        $url = $notification->data['url'] ?? null;

        return redirect()->to($url && str_starts_with($url, url('/')) ? $url : route('dashboard.notifications'));
    })->name('dashboard.notifications.open');
    // The professional network (FR-50 to FR-53): your own profile; staff review. Checked inside.
    Route::view('/dashboard/profile', 'dashboard.profile')->name('dashboard.profile');
    Route::view('/dashboard/profile-review', 'dashboard.profile-review')->middleware('can:profiles.moderate')->name('dashboard.profile-review');
    // Identity checks (FR-112): people send their own; KYC officers decide. Checked inside.
    Route::view('/dashboard/identity', 'dashboard.identity')->name('dashboard.identity');
    Route::view('/dashboard/kyc', 'dashboard.kyc')->middleware('can:kyc.browse')->name('dashboard.kyc');
    Route::get('/dashboard/kyc/files/{file}', KycFileController::class)->middleware('throttle:60,1')->name('dashboard.kyc.file');
    // Service orders (FR-62, FR-70, FR-71): clients, whoever delivers and the team; checked inside.
    Route::view('/dashboard/service-orders', 'dashboard.service-orders')->name('dashboard.service-orders');
    Route::view('/dashboard/service-orders/new', 'dashboard.new-service-order')->name('dashboard.service-orders.create');
    Route::get('/dashboard/service-orders/{order}', fn (ServiceOrder $order) => view('dashboard.service-order', ['order' => $order]))->name('dashboard.service-orders.show');
    Route::get('/dashboard/service-orders/{order}/files/{uuid}', ServiceOrderFileController::class)->middleware('throttle:120,1')->name('dashboard.service-orders.file');
    // Exchange orders (FR-73 to FR-76): parties see their own, staff with the all grant every one; checked inside.
    Route::view('/dashboard/orders', 'dashboard.orders')->name('dashboard.orders');
    Route::get('/dashboard/orders/{order}', fn (Order $order) => view('dashboard.order', ['order' => $order]))->name('dashboard.orders.show');
    Route::get('/dashboard/orders/{order}/agreement', [OrderFileController::class, 'agreement'])->name('dashboard.orders.agreement');
    Route::get('/dashboard/orders/{order}/files/{uuid}', [OrderFileController::class, 'file'])->middleware('throttle:120,1')->name('dashboard.orders.file');
    Route::view('/dashboard/atlas', 'dashboard.atlas')->name('dashboard.atlas'); // minerals.browse: checked inside
    Route::view('/dashboard/atlas/geology', 'dashboard.geology')->name('dashboard.geology'); // FR-24, minerals.browse: checked inside
    // Settings: each section and each dropdown list has its own page. The bare addresses (and old ?tab= / ?list= links) open the first one the person may see.
    Route::get('/dashboard/settings', function (Request $request) {
        $groups = Settings::visibleGroups($user = auth()->user());
        if ($groups) {
            return redirect()->route('dashboard.settings.group', in_array($request->query('tab'), $groups, true) ? $request->query('tab') : $groups[0]);
        }
        abort_unless(Lists::visibleTo($user), 403);

        return redirect()->route('dashboard.settings.list', array_key_first(Lists::LISTS));
    })->name('dashboard.settings');
    Route::view('/dashboard/reports', 'dashboard.reports')->middleware('can:reports.view')->name('dashboard.reports'); // FR-124
    Route::view('/dashboard/backups', 'dashboard.backups')->middleware('can:system.backups')->name('dashboard.backups'); // NFR-07
    Route::get('/dashboard/reports/export', function (Request $request, Reports $reports, Auditor $auditor) {
        [$from, $to] = App\Livewire\Dashboard\Reports::range((string) $request->query('from'), (string) $request->query('to'));
        $money = $request->user()->can('finance.view');
        $rows = $reports->table($reports->build((string) $request->query('grain', 'month'), $from, $to, $money));
        $auditor->record('reports.exported', null, ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'money' => $money]);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($v) => preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v, $row));
            }
            fclose($out);
        }, 'apxtract-report-'.$from->toDateString().'-to-'.$to->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    })->middleware(['can:reports.view', 'throttle:20,1'])->name('dashboard.reports.export');
    Route::view('/dashboard/saved', 'dashboard.saved')->name('dashboard.saved'); // FR-77
    Route::view('/dashboard/money', 'dashboard.money')->name('dashboard.money'); // FR-84: everyone, their own
    Route::view('/dashboard/reconciliation', 'dashboard.reconciliation')->middleware('can:finance.view')->name('dashboard.reconciliation');
    Route::view('/dashboard/payments', 'dashboard.payments')->middleware('can:finance.view')->name('dashboard.payments'); // FR-80, FR-85
    Route::view('/dashboard/payouts', 'dashboard.payouts')->middleware('can:finance.view')->name('dashboard.payouts'); // FR-84, FR-85
    Route::view('/dashboard/invoices', 'dashboard.invoices.index')->name('dashboard.invoices'); // FR-81: finance sees all, a client their own
    Route::get('/dashboard/invoices/{invoice:number}', fn (Invoice $invoice) => view('dashboard.invoices.show', ['invoice' => $invoice]))->name('dashboard.invoices.show');
    Route::get('/dashboard/invoices/{invoice:number}/print', function (Invoice $invoice) {
        abort_unless(Invoices::canSee(auth()->user(), $invoice), 403);

        return view('dashboard.invoices.print', ['invoice' => $invoice->load('order')]);
    })->name('dashboard.invoices.print');
    Route::get('/dashboard/service-orders/{order}/invoice', fn (ServiceOrder $order) => view('dashboard.invoices.create', ['order' => $order]))->middleware('can:invoices.issue')->name('dashboard.service-orders.invoice');
    Route::view('/dashboard/sourcing', 'dashboard.sourcing-briefs')->name('dashboard.sourcing'); // FR-101: team or the client, checked inside
    Route::get('/dashboard/sourcing/{brief:reference}', fn (SourcingBrief $brief) => view('dashboard.sourcing-brief', ['brief' => $brief]))->name('dashboard.sourcing.show');
    Route::view('/dashboard/mines', 'dashboard.mines')->name('dashboard.mines'); // mines.browse: checked inside
    Route::view('/dashboard/settings/districts', 'dashboard.districts')->middleware('can:settings.lists')->name('dashboard.settings.districts'); // FR-120
    Route::view('/dashboard/settings/vetting', 'dashboard.vetting-rules')->middleware('can:settings.lists')->name('dashboard.settings.vetting'); // FR-46
    Route::get('/dashboard/settings/lists', function (Request $request) {
        abort_unless(Lists::visibleTo(auth()->user()), 403);

        return redirect()->route('dashboard.settings.list', Lists::exists((string) $request->query('list')) ? $request->query('list') : array_key_first(Lists::LISTS));
    })->name('dashboard.settings.lists');
    Route::get('/dashboard/settings/lists/{list}', fn (string $list) => view('dashboard.settings-lists', ['list' => $list]))
        ->whereIn('list', array_keys(Lists::LISTS))->name('dashboard.settings.list'); // settings.view or settings.lists: checked inside
    Route::get('/dashboard/settings/{group}', fn (string $group) => view('dashboard.settings', ['group' => $group]))
        ->whereIn('group', array_keys(SettingsCatalogue::GROUPS))->name('dashboard.settings.group'); // settings.view or the group's permission: checked inside
    Route::view('/dashboard/prices', 'dashboard.prices')->name('dashboard.prices'); // prices.browse: checked inside
    Route::view('/dashboard/services', 'dashboard.services')->name('dashboard.services'); // services.browse: checked inside
    Route::view('/dashboard/pages', 'dashboard.pages')->name('dashboard.pages'); // pages.browse: checked inside
    Route::view('/dashboard/news', 'dashboard.news')->name('dashboard.news'); // news.browse: checked inside
    Route::get('/dashboard/exports/{export}/download', ExportDownloadController::class)->name('dashboard.exports.download');
    Route::get('/dashboard/backups/{backup}/download', BackupDownloadController::class)->name('dashboard.backups.download'); // system.backupsDownload: checked inside
});

// FR-80, D-35: Pesapal sends people back here and notifies us here. Open to guests: each looks the
// payment up and asks Pesapal for its status, so nothing sent to them is trusted.
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/payments/pesapal/return', [PesapalController::class, 'return'])->name('payments.pesapal.return');
    Route::get('/payments/pesapal/ipn', [PesapalController::class, 'ipn'])->name('payments.pesapal.ipn');
});

// Invitations (D-08): open to guests; accepting adds the role or creates the account.
Route::middleware('throttle:20,1')->group(function () {
    Route::get('/invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');
    Route::post('/invitations/{token}', [InvitationController::class, 'accept'])->name('invitations.accept');
});

// APX UI reference: open locally and on staging; staff-only in production.
Route::get('/styleguide', fn () => view('pages.styleguide'))
    ->middleware('styleguide')
    ->name('styleguide');
