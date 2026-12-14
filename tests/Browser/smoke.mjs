// Browser smoke test (P0-17), run in CI against `php artisan serve`:
// every public page and the sign-in screens load with no console errors and
// no axe WCAG 2.2 AA violations, and a sign-in reaches the dashboard.
//   node tests/Browser/smoke.mjs http://127.0.0.1:8000
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { chromium } from 'playwright';

const base = process.argv[2] ?? 'http://127.0.0.1:8000';
const axe = readFileSync(createRequire(import.meta.url).resolve('axe-core/axe.min.js'), 'utf8');
const pages = ['/', '/atlas', '/atlas/copper', '/prices', '/districts', '/marketplace', '/marketplace/copper-sulphide-ore-40-t-lot', '/services', '/experts',
    '/specimens', '/book', '/about', '/privacy', '/cookies', '/terms', '/login', '/register', '/forgot-password'];

const browser = await chromium.launch();
const failures = [];

for (const scheme of ['light', 'dark']) {
    const context = await browser.newContext({ colorScheme: scheme, viewport: { width: 1280, height: 900 } });
    await context.addCookies([{ name: 'apx_consent', value: encodeURIComponent(JSON.stringify({ v: 1, analytics: false, marketing: false, at: 'ci' })), url: base }]);
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', (e) => errors.push(e.message));
    page.on('console', (m) => m.type() === 'error' && errors.push(m.text()));

    for (const path of pages) {
        if (scheme === 'dark') await page.addInitScript(() => localStorage.setItem('apx-theme', 'dark'));
        const response = await page.goto(base + path, { waitUntil: 'networkidle' });
        if (response.status() !== 200) failures.push(`${scheme} ${path}: HTTP ${response.status()}`);
        await page.waitForTimeout(800);
        await page.addScriptTag({ content: axe });
        const violations = await page.evaluate(async () =>
            (await window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa', 'best-practice'] })).violations
                .map((v) => `${v.id} (${v.nodes.length}): ${v.nodes[0]?.target.join(' ')}`));
        violations.forEach((v) => failures.push(`${scheme} ${path}: ${v}`));
        errors.splice(0).forEach((e) => failures.push(`${scheme} ${path}: console: ${e}`));
    }
    await context.close();
}

// Sign in as the seeded admin and open the dashboard screens.
const context = await browser.newContext();
const page = await context.newPage();
await page.goto(base + '/login');
await page.fill('#email', 'admin@apxtract.test');
await page.fill('#password', 'password');
await Promise.all([page.waitForURL('**/dashboard'), page.click('button[type=submit]')]);
for (const path of ['/dashboard', '/dashboard/users', '/dashboard/consultations', '/dashboard/role-requests', '/dashboard/invitations', '/dashboard/roles', '/dashboard/audit', '/dashboard/trash', '/dashboard/listings', '/dashboard/moderation', '/dashboard/listings/new']) {
    const response = await page.goto(base + path, { waitUntil: 'networkidle' });
    if (response.status() !== 200) failures.push(`dashboard ${path}: HTTP ${response.status()}`);
    await page.addScriptTag({ content: axe });
    const violations = await page.evaluate(async () =>
        (await window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa', 'best-practice'] })).violations
            .map((v) => `${v.id} (${v.nodes.length}): ${v.nodes[0]?.target.join(' ')} ${v.nodes[0]?.any[0]?.message ?? ''}`));
    violations.forEach((v) => failures.push(`dashboard ${path}: ${v}`));
}

await browser.close();

if (failures.length) {
    console.error(`Smoke test failed (${failures.length}):\n` + failures.map((f) => ` - ${f}`).join('\n'));
    process.exit(1);
}
console.log(`Smoke test passed: ${pages.length} pages in light and dark, and the dashboard.`);
