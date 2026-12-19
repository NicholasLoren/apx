// Browser smoke test (P0-17), run in CI against `php artisan serve`:
//  - every public page and the sign-in screens load with no console errors and
//    no axe WCAG 2.2 AA violations, in light and dark;
//  - signed in as the seeded admin, every dashboard screen in the menu passes axe;
//  - on a 390px touch screen (NFR-01), no page is wider than the screen and
//    every control is a 44px touch target (text links: 44px tall).
//   node tests/Browser/smoke.mjs http://127.0.0.1:8000
// Locally, CHROMIUM_PATH can point at an installed Chromium.
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { chromium } from 'playwright';

const base = process.argv[2] ?? 'http://127.0.0.1:8000';
const axe = readFileSync(createRequire(import.meta.url).resolve('axe-core/axe.min.js'), 'utf8');
const pages = ['/', '/atlas', '/atlas/copper', '/prices', '/districts', '/marketplace', '/marketplace/copper-sulphide-ore-40-t-lot', '/services', '/services/esg', '/experts',
    '/suppliers', '/mines', '/news', '/help', '/help/listing-media', '/search?q=copper', '/specimens', '/book', '/about', '/standards', '/privacy', '/cookies', '/terms',
    '/login', '/register', '/forgot-password'];
const consent = { name: 'apx_consent', value: encodeURIComponent(JSON.stringify({ v: 2, analytics: false, marketing: false, maps: false, at: 'ci' })), url: base };
const rules = ['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa', 'best-practice'];

const browser = await chromium.launch(process.env.CHROMIUM_PATH ? { executablePath: process.env.CHROMIUM_PATH } : {});
const failures = [];

async function axeCheck(page, label) {
    await page.addScriptTag({ content: axe });
    const violations = await page.evaluate(async (rules) =>
        (await window.axe.run(document, { runOnly: rules })).violations
            .map((v) => `${v.id} (${v.nodes.length}): ${v.nodes[0]?.target.join(' ')} ${v.nodes[0]?.any[0]?.message ?? ''}`), rules);
    violations.forEach((v) => failures.push(`${label}: ${v}`));
}

// NFR-01 at 390px. Mobile browsers widen the layout to fit wide content, so compare with 390, not innerWidth.
async function touchCheck(page, label) {
    const problems = await page.evaluate(() => {
        const out = [];
        const scrolls = (el) => {
            for (let p = el.parentElement; p && p !== document.body; p = p.parentElement) {
                if (['auto', 'scroll', 'hidden', 'clip'].includes(getComputedStyle(p).overflowX)) return true;
            }
            return false;
        };
        const wide = [...document.body.querySelectorAll('*')].find((el) => {
            const r = el.getBoundingClientRect();
            return r.width && r.right > 391 && getComputedStyle(el).position !== 'fixed' && !el.closest('.fixed') && !scrolls(el);
        });
        if (wide) out.push(`wider than the screen: ${wide.tagName.toLowerCase()}.${[...wide.classList].slice(0, 4).join('.')}`);
        for (const el of document.querySelectorAll('button, a, input:not([type=hidden]), select, textarea, [role=button], summary')) {
            const b = el.getBoundingClientRect();
            const cs = getComputedStyle(el);
            if (b.width <= 1 || b.height <= 1 || cs.visibility === 'hidden') continue; // hidden or visually hidden
            if (el.tagName === 'A' && cs.display === 'inline') continue; // links inside sentences
            if (['checkbox', 'radio'].includes(el.type) && (el.closest('label')?.getBoundingClientRect().height ?? 0) >= 43.5) continue;
            const size = el.tagName === 'A' ? b.height : Math.min(b.width, b.height);
            if (size < 43.5) out.push(`small touch target ${Math.round(b.width)}×${Math.round(b.height)}: ${el.tagName.toLowerCase()} "${(el.innerText || el.getAttribute('aria-label') || el.id || '').trim().slice(0, 40)}"`);
        }
        return out.slice(0, 5);
    });
    problems.forEach((p) => failures.push(`${label}: ${p}`));
}

async function signIn(page) {
    await page.goto(base + '/login');
    await page.fill('#email', 'admin@apxtract.test');
    await page.fill('#password', 'password');
    await Promise.all([page.waitForURL('**/dashboard'), page.click('button[type=submit]')]);
    // Every screen the admin's menu offers, so new screens are checked without listing them here.
    return [...new Set(await page.$$eval('a[href*="/dashboard"]', (as) => as.map((a) => new URL(a.href).pathname)))]
        .filter((p) => !/export|logout|print/.test(p));
}

for (const scheme of ['light', 'dark']) {
    const context = await browser.newContext({ colorScheme: scheme, viewport: { width: 1280, height: 900 } });
    await context.addCookies([consent]);
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', (e) => errors.push(e.message));
    page.on('console', (m) => m.type() === 'error' && errors.push(m.text()));

    for (const path of pages) {
        if (scheme === 'dark') await page.addInitScript(() => localStorage.setItem('apx-theme', 'dark'));
        const response = await page.goto(base + path, { waitUntil: 'networkidle' });
        if (response.status() !== 200) failures.push(`${scheme} ${path}: HTTP ${response.status()}`);
        await page.waitForTimeout(800);
        await axeCheck(page, `${scheme} ${path}`);
        errors.splice(0).forEach((e) => failures.push(`${scheme} ${path}: console: ${e}`));
    }
    await context.close();
}

// Sign in as the seeded admin and open every dashboard screen.
let screens = [];
{
    const context = await browser.newContext({ viewport: { width: 1280, height: 900 } });
    await context.addCookies([consent]);
    const page = await context.newPage();
    screens = await signIn(page);
    for (const path of screens) {
        const response = await page.goto(base + path, { waitUntil: 'networkidle' });
        if (response.status() !== 200) failures.push(`dashboard ${path}: HTTP ${response.status()}`);
        await axeCheck(page, `dashboard ${path}`);
    }
    await context.close();
}

// A 390px touch screen: public pages, then the dashboard.
{
    const context = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });
    await context.addCookies([consent]);
    const page = await context.newPage();
    for (const path of pages) {
        await page.goto(base + path, { waitUntil: 'networkidle' });
        await axeCheck(page, `390px ${path}`);
        await touchCheck(page, `390px ${path}`);
    }
    for (const path of await signIn(page)) {
        await page.goto(base + path, { waitUntil: 'networkidle' });
        await axeCheck(page, `390px ${path}`);
        await touchCheck(page, `390px ${path}`);
    }
    await context.close();
}

await browser.close();

if (failures.length) {
    console.error(`Smoke test failed (${failures.length}):\n` + failures.map((f) => ` - ${f}`).join('\n'));
    process.exit(1);
}
console.log(`Smoke test passed: ${pages.length} pages in light and dark, ${screens.length} dashboard screens, and all of them at 390px.`);
