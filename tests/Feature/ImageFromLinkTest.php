<?php

use App\Enums\Role;
use App\Support\Files\RemoteImage;
use App\Support\Settings\Settings;
use Illuminate\Support\Facades\Http;

// x-ui.image-upload "From a link": the server fetches a public photo for the editor.

beforeEach(function () {
    seedRoles();
    RemoteImage::$resolver = fn (string $host) => match ($host) {
        'photos.example.org' => ['93.184.216.34'],
        'inside.example.org' => ['10.0.0.5'],
        'metadata.example.org' => ['169.254.169.254'],
        default => [],
    };
});

afterEach(fn () => RemoteImage::$resolver = null);

function pngBytes(): string
{
    $img = imagecreatetruecolor(20, 10);
    ob_start();
    imagepng($img);

    return ob_get_clean();
}

it('fetches a public photo for the editor and names it after the link', function () {
    Http::fake(['photos.example.org/*' => Http::response(pngBytes(), 200, ['Content-Type' => 'image/png'])]);

    $this->actingAs(userWithRole(Role::Client))
        ->post(route('images.from-link'), ['url' => 'https://photos.example.org/ore/Cassiterite%20sample.png?w=800'])
        ->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-File-Name', rawurlencode('Cassiterite-sample.png'))
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('never fetches from this server, a private network or cloud metadata', function (string $url) {
    Http::fake();

    $this->actingAs(userWithRole(Role::Client))->post(route('images.from-link'), ['url' => $url])
        ->assertStatus(422);
    Http::assertNothingSent();
})->with([
    'loopback' => 'http://127.0.0.1/a.png',
    'private address' => 'http://192.168.1.10/a.png',
    'private name' => 'https://inside.example.org/a.png',
    'metadata' => 'http://metadata.example.org/latest/meta-data',
    'ipv6 loopback' => 'http://[::1]/a.png',
    'not the web' => 'file:///etc/passwd',
    'odd port' => 'https://photos.example.org:6379/a.png',
    'unknown host' => 'https://nowhere.example.org/a.png',
]);

it('checks where a redirect goes before following it', function () {
    Http::fake(['photos.example.org/*' => Http::response('', 302, ['Location' => 'http://inside.example.org/secret.png'])]);

    $this->actingAs(userWithRole(Role::Client))->post(route('images.from-link'), ['url' => 'https://photos.example.org/a.png'])
        ->assertStatus(422)->assertSee('Photos can only come from public websites.');
    Http::assertSentCount(1);
});

it('refuses what is not a photo, or too big', function () {
    app(Settings::class)->save(['uploads.photo_mb' => 1]);
    Http::fake([
        'photos.example.org/page' => Http::response('<html>hello</html>', 200, ['Content-Type' => 'image/png']),
        'photos.example.org/big.png' => Http::response(pngBytes().str_repeat('x', 1048576), 200),
    ]);
    $user = userWithRole(Role::Client);

    $this->actingAs($user)->post(route('images.from-link'), ['url' => 'https://photos.example.org/page'])
        ->assertStatus(422)->assertSee('not a JPEG, PNG or WebP photo');
    $this->actingAs($user)->post(route('images.from-link'), ['url' => 'https://photos.example.org/big.png'])
        ->assertStatus(422)->assertSee('bigger than 1 MB');
});

it('is for signed-in people, and only while the setting is on', function () {
    $this->post(route('images.from-link'), ['url' => 'https://photos.example.org/a.png'])->assertRedirect(route('login'));

    app(Settings::class)->save(['uploads.photo_links' => false]);
    $user = userWithRole(Role::Client);
    $this->actingAs($user)->post(route('images.from-link'), ['url' => 'https://photos.example.org/a.png'])->assertNotFound();
    expect(view('components.ui.image-upload', ['model' => 'photo'])->render())->not->toContain('Or use a photo from a link');
});
