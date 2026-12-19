// Screenshots for the Help Center articles (FR-03), taken from the running app
// with demo data only, and saved as WebP in public/images/help/.
//
// Run against a scratch database seeded with HelpTourSeeder (it turns identity
// checks and invoices on, so never point it at a real database):
//   touch /tmp/tour.sqlite
//   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=/tmp/tour.sqlite php artisan migrate:fresh --seeder=HelpTourSeeder
//   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=/tmp/tour.sqlite php artisan serve --port=8766
//   npm run build && node tests/Browser/help-screenshots.mjs http://127.0.0.1:8766
// (Move public/hot aside while it runs, so pages use the built assets.)
// Locally, CHROMIUM_PATH can point at an installed Chromium.
import { execFileSync } from 'node:child_process';
import { mkdirSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { chromium } from 'playwright';

const base = process.argv[2] ?? 'http://127.0.0.1:8766';
const out = new URL('../../public/images/help/', import.meta.url).pathname;
const tmp = join(tmpdir(), 'apx-help-shots');
mkdirSync(out, { recursive: true });
mkdirSync(tmp, { recursive: true });

const browser = await chromium.launch(process.env.CHROMIUM_PATH ? { executablePath: process.env.CHROMIUM_PATH } : {});
const consent = { name: 'apx_consent', value: encodeURIComponent(JSON.stringify({ v: 2, analytics: false, marketing: false, maps: false, at: 'help' })), url: base };
const taken = [];

async function session(email) {
    const context = await browser.newContext({ viewport: { width: 1280, height: 800 }, colorScheme: 'light', reducedMotion: 'reduce' });
    await context.addCookies([consent]);
    const page = await context.newPage();
    if (email) {
        await page.goto(base + '/login');
        await page.fill('#email', email);
        await page.fill('#password', 'password');
        await Promise.all([page.waitForURL('**/dashboard'), page.click('button[type=submit]')]);
    }
    return page;
}

async function open(page, path) {
    await page.goto(base + path, { waitUntil: 'networkidle' });
    await page.addStyleTag({ content: '*, *::before, *::after { animation: none !important; transition: none !important; caret-color: transparent !important; }' });
    await page.waitForTimeout(300);
}

/** The card whose heading is `title`. */
const card = (page, title) => page.locator(`:is(h2, h3):text-is("${title}")`).first().locator('xpath=ancestor::*[contains(@class, "shadow-panel")][1]');

/** Save a PNG of the viewport, an element, or a clip as public/images/help/<name>.webp. */
async function shot(page, name, target = null) {
    const png = join(tmp, `${name}.png`);
    if (!target) {
        await page.screenshot({ path: png });
    } else {
        // Sticky bars would be drawn over the element: let them scroll away.
        await page.evaluate(() => document.querySelectorAll('body *').forEach((el) => {
            if (getComputedStyle(el).position === 'sticky') el.style.position = 'static';
        }));
        await target.scrollIntoViewIfNeeded();
        await target.screenshot({ path: png });
    }
    execFileSync('php', ['-r', '$i = imagecreatefrompng($argv[1]); imagepalettetotruecolor($i); imagewebp($i, $argv[2], 82);', png, join(out, `${name}.webp`)]);
    taken.push(name);
}

/** The link to the first order whose row shows `status`. */
async function orderWith(page, status) {
    await open(page, '/dashboard/orders?show=all');
    const paths = [...new Set((await page.$$eval('a[href*="/dashboard/orders/"]', (as) => as.map((a) => new URL(a.href).pathname)))
        .filter((p) => /^\/dashboard\/orders\/[^/]+$/.test(p)))];
    for (const path of paths) {
        await open(page, path);
        if (await page.locator('[aria-current="step"]', { hasText: status }).count()) return path;
    }
    throw new Error(`No order at "${status}" among ${paths.length}`);
}

const offer = '/marketplace/copper-sulphide-ore-100-t-stockpile';

// Visitors.
{
    const page = await session(null);
    await open(page, '/marketplace');
    await shot(page, 'marketplace');
    await open(page, offer);
    await shot(page, 'offer-checks', card(page, 'Checks on this listing'));
    await open(page, '/experts');
    await shot(page, 'experts');
    await open(page, '/experts/grace-atim');
    await shot(page, 'expert-profile');
    await open(page, '/mines/nyamwamba-copper-workings');
    await shot(page, 'mine');
    await page.context().close();
}

// The buyer.
{
    const page = await session('client@apxtract.test');
    await open(page, '/dashboard');
    await shot(page, 'dashboard');
    await open(page, offer);
    await shot(page, 'offer-save', page.locator('aside > div').first());
    await shot(page, 'offer-order', card(page, 'Order'));
    await open(page, '/dashboard/saved');
    await shot(page, 'saved', page.locator('main'));

    const waiting = await orderWith(page, 'Awaiting payment');
    await open(page, waiting);
    await shot(page, 'order');
    await shot(page, 'order-payment', card(page, 'Payment'));
    await shot(page, 'order-chat', page.locator('section[aria-labelledby="chat-h"]'));

    const inspecting = await orderWith(page, 'Under inspection');
    await open(page, inspecting);
    await shot(page, 'order-inspect', card(page, 'Inspect and confirm'));
    const trouble = page.locator('details', { has: page.locator('summary', { hasText: 'Something is wrong' }) });
    await trouble.locator('summary').click();
    await shot(page, 'order-dispute', trouble);

    const done = await orderWith(page, 'Completed');
    await open(page, done);
    await shot(page, 'order-rating', card(page, 'Rating'));

    await open(page, '/dashboard/orders');
    await shot(page, 'help-link', page.locator('main h1').locator('xpath=ancestor::div[contains(@class, "flex-wrap")][1]'));
    await open(page, '/dashboard/service-orders');
    const serviceOrder = (await page.$$eval('a[href*="/dashboard/service-orders/"]', (as) => as.map((a) => new URL(a.href).pathname))).find((p) => /\/service-orders\/(?!(create|new)$)[^/]+$/.test(p));
    await open(page, serviceOrder);
    await shot(page, 'service-order');
    await open(page, '/dashboard/identity');
    await shot(page, 'identity', page.locator('main'));
    await open(page, '/dashboard/money');
    await shot(page, 'money', page.locator('main'));
    await page.context().close();
}

// The seller.
{
    const page = await session('lister@apxtract.test');
    await open(page, offer);
    await page.locator('a[href*="/dashboard/listings/"]').first().click();
    await page.waitForLoadState('networkidle');
    const edit = page.locator('a[href$="/edit"]').first();
    if (await edit.count()) {
        await edit.click();
        await page.waitForLoadState('networkidle');
    }
    await shot(page, 'listing-terms', card(page, 'Trading terms'));
    await page.context().close();
}

// A professional.
{
    const page = await session('geologist@apxtract.test');
    await open(page, '/dashboard/profile');
    await shot(page, 'profile-form');
    await page.context().close();
}

// The team.
{
    const page = await session('admin@apxtract.test');
    for (const [name, path] of [['team-moderation', '/dashboard/moderation'], ['team-kyc', '/dashboard/kyc'], ['team-mines', '/dashboard/mines'], ['team-reports', '/dashboard/reports']]) {
        await open(page, path);
        await shot(page, name);
    }
    await page.context().close();
}

await browser.close();
rmSync(tmp, { recursive: true, force: true });
console.log(`Saved ${taken.length} screenshots to public/images/help: ${taken.join(', ')}`);
