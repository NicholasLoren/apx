<?php

use App\Enums\Role;
use Database\Seeders\MineralsSeeder;
use Database\Seeders\TaxonomySeeder;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/*
 * NFR-08: no secrets in HTML, Livewire state or the JS and CSS bundles.
 * Every secret the app reads is set to a marker; every page without route
 * parameters is then rendered for a visitor and for an admin (Livewire state
 * is embedded in the page as wire:snapshot), and none may contain a marker.
 */

const SECRET_MARKER = 'SeCrEtMaRkEr';

function plantSecrets(): array
{
    $secrets = [
        'app.key' => 'base64:'.base64_encode(SECRET_MARKER.'app-key-0000000000'),
        'database.connections.mysql.password' => SECRET_MARKER.'db',
        'mail.mailers.smtp.password' => SECRET_MARKER.'smtp',
        'services.postmark.key' => SECRET_MARKER.'postmark',
        'services.resend.key' => SECRET_MARKER.'resend',
        'services.ses.secret' => SECRET_MARKER.'ses',
        'services.google.client_secret' => SECRET_MARKER.'google',
        'services.x.client_secret' => SECRET_MARKER.'x',
        'services.slack.notifications.bot_user_oauth_token' => SECRET_MARKER.'slack',
        'filesystems.disks.s3.secret' => SECRET_MARKER.'s3',
    ];
    foreach ($secrets as $key => $value) {
        if ($key !== 'app.key') { // the app key is used for encryption: keep it valid
            config([$key => $value]);
        }
    }

    return array_values(array_filter($secrets, fn ($v) => str_starts_with($v, SECRET_MARKER)));
}

/** GET routes with no parameters, minus downloads and auth callbacks. */
function plainPages(string $prefix = ''): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($r) => in_array('GET', $r->methods()) && ! $r->parameterNames() && str_starts_with($r->uri(), $prefix))
        ->map(fn ($r) => '/'.ltrim($r->uri(), '/'))
        ->reject(fn ($u) => Str::contains($u, ['export', 'download', 'callback', 'redirect', 'logout', 'livewire', '_ignition', 'up', 'sanctum', 'storage', 'print', 'feed', 'sitemap', 'robots']))
        ->unique()->values()->all();
}

beforeEach(function () {
    seedRoles();
    app(TaxonomySeeder::class)->run();
    app(MineralsSeeder::class)->run();
});

it('puts no secret in any page or Livewire state, for visitors or admins (NFR-08)', function () {
    $secrets = plantSecrets();
    $admin = userWithRole(Role::Admin);
    $checked = 0;

    foreach (['guest' => null, 'admin' => $admin] as $who => $user) {
        foreach (plainPages() as $uri) {
            $user ? $this->actingAs($user) : auth()->forgetGuards();
            $response = $this->get($uri);
            if ($response->status() !== 200 || ! str_contains((string) $response->headers->get('Content-Type'), 'html')) {
                continue;
            }
            $html = $response->getContent();
            foreach ($secrets as $secret) {
                expect(str_contains($html, $secret))->toBeFalse("$uri ($who) shows a secret");
            }
            expect($html)->not->toContain(SECRET_MARKER, "$uri ($who) shows a secret")
                ->and($html)->not->toContain(config('app.key'), "$uri ($who) shows the app key");
            $checked++;
        }
    }

    expect($checked)->toBeGreaterThan(40); // the walk really covered the site
});

it('ships no keys or tokens in the built JS and CSS (NFR-08)', function () {
    $patterns = [
        'app key' => '/base64:[A-Za-z0-9+\/]{40,}={0,2}/',
        'private key' => '/-----BEGIN [A-Z ]*PRIVATE KEY-----/',
        'AWS key' => '/AKIA[0-9A-Z]{16}/',
        'Slack token' => '/xox[abprs]-[0-9A-Za-z-]{10,}/',
        'Stripe live key' => '/[sr]k_live_[0-9A-Za-z]{16,}/',
        'Google OAuth secret' => '/GOCSPX-[0-9A-Za-z_-]{20,}/',
        'Resend key' => '/\bre_[0-9A-Za-z]{8}_[0-9A-Za-z]{16,}/',
    ];
    $files = collect(File::allFiles(public_path('build')))->filter(fn ($f) => in_array($f->getExtension(), ['js', 'css', 'json', 'map']));
    expect($files)->not->toBeEmpty();

    foreach ($files as $file) {
        $text = $file->getContents();
        foreach ($patterns as $what => $pattern) {
            expect(preg_match($pattern, $text))->toBe(0, "{$file->getRelativePathname()} contains what looks like a $what");
        }
    }
    // Only VITE_ variables reach the bundle; none of them may be a secret.
    preg_match_all('/^(VITE_\w+)=/m', (string) file_get_contents(base_path('.env.example')), $vite);
    foreach ($vite[1] as $name) {
        expect($name)->not->toMatch('/SECRET|KEY|TOKEN|PASSWORD/i');
    }
});
