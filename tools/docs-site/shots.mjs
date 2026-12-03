// The screenshots of the docs: Boogle's real screens, from an instance seeded with the demo data.
//
//   php artisan migrate:fresh --seed --seeder=DemoSeeder && php artisan serve
//   cd tools/docs-site && npm install && node shots.mjs [--chrome=/path/to/chrome] [--server=127.0.0.1:8000] [name …]
//
// The browser opens http://boogle.example.com and Chrome resolves it to --server, so the addresses on the screens
// (the endpoint of the Installation tab, share links) read like a real installation's.
//
// Each shot is a PNG of 1440×900 at 2× in .shots/ (not committed: media.mjs turns them into docs/img/shots/*.webp),
// and boxes.json keeps where the elements the clips point at are, as fractions of the picture.
// Opening an exception marks it read: the shots run in this order, so take them on fresh demo data.

import { mkdir, readFile, writeFile } from 'node:fs/promises';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';

const here = dirname(fileURLToPath(import.meta.url));
const arg = (name, fallback) => process.argv.find((a) => a.startsWith(`--${name}=`))?.split('=').slice(1).join('=') ?? fallback;
const server = arg('server', '127.0.0.1:8000');
const base = arg('base', 'http://boogle.example.com');
const chrome = arg('chrome');
const only = process.argv.slice(2).filter((a) => !a.startsWith('--'));
const out = join(here, '.shots');
await mkdir(out, { recursive: true });

const boxesFile = join(here, 'boxes.json');
const boxes = JSON.parse(await readFile(boxesFile, 'utf8').catch(() => '{}'));

const resolve = `--host-resolver-rules=MAP ${new URL(base).hostname} ${server}`;
const browser = await chromium.launch({ ...(chrome ? { executablePath: chrome } : {}), args: ['--no-sandbox', resolve] });

async function context(theme = 'light', viewport = { width: 1440, height: 900 }, scale = 2) {
    const ctx = await browser.newContext({ viewport, deviceScaleFactor: scale, colorScheme: theme, reducedMotion: 'reduce', timezoneId: 'Europe/Rome', locale: 'en-GB' });
    await ctx.addInitScript((t) => localStorage.setItem('boogle.appearance', t), theme);
    return ctx;
}

async function signIn(page) {
    await page.goto(`${base}/login`);
    await page.fill('#email', 'admin@users.test');
    await page.fill('#password', 'password');
    await page.click('button[type=submit]');
    await page.waitForURL('**/dashboard');
}

async function settle(page) {
    await page.waitForLoadState('networkidle');
    await page.evaluate(() => document.fonts.ready);
    await page.waitForTimeout(500);
}

/** Where an element is, as [x, y, width, height] fractions of the viewport. */
async function box(page, locator) {
    const b = await locator.first().boundingBox({ timeout: 2000 }).catch(() => null);
    const v = page.viewportSize();
    return b ? [b.x / v.width, b.y / v.height, b.width / v.width, b.height / v.height].map((n) => Math.round(n * 1000) / 1000) : null;
}

async function shot(page, name, marks = {}) {
    if (only.length && !only.includes(name)) return;
    await settle(page);
    boxes[name] = {};
    for (const [key, locator] of Object.entries(marks)) boxes[name][key] = await box(page, locator);
    await page.screenshot({ path: join(out, `${name}.png`) });
    process.stdout.write(`${name} `);
}

const ctx = await context();
const page = await ctx.newPage();
await signIn(page);

// Where things are in the demo.
await page.goto(`${base}/projects`);
const projectUrl = async (title) => base + (await page.getByRole('link', { name: title, exact: true }).first().getAttribute('href')).replace(base, '');
const storefront = await projectUrl('Storefront');
const billing = await projectUrl('Billing Service');

await page.goto(`${base}/dashboard`);
await shot(page, 'dashboard', { attention: page.getByText('Needs attention'), latest: page.getByText('Latest exceptions'), search: page.getByRole('button', { name: /Search/ }) });

await page.goto(`${base}/projects`);
await shot(page, 'projects', { storefront: page.getByRole('link', { name: 'Storefront', exact: true }), billing: page.getByRole('link', { name: 'Billing Service', exact: true }), filter: page.getByPlaceholder('Filter projects…') });

await page.goto(storefront);
await shot(page, 'project-overview', { triage: page.getByRole('link', { name: /Triage open exceptions/ }), unresolved: page.getByText('Unresolved exceptions') });
await page.getByText('Response time, last 3 hours').scrollIntoViewIfNeeded();
await page.evaluate(() => window.scrollBy(0, 260));
await shot(page, 'project-uptime', { days: page.getByText('Last 30 days'), response: page.getByText('Response time, last 3 hours') });

await page.goto(billing);
await shot(page, 'project-offline', { outage: page.getByText(/Offline for/) });

await page.goto(`${storefront}/exceptions`);
await shot(page, 'exceptions', { tabs: page.getByRole('link', { name: /^Open/ }), search: page.locator('[data-shortcut=search]'), seen: page.getByRole('link', { name: '×14' }), first: page.locator('tbody tr').first() });

await page.goto(`${storefront}/exceptions?grouped=1`);
await shot(page, 'exceptions-grouped');

await page.goto(`${storefront}/exceptions`);
for (const i of [1, 2, 4]) await page.locator('tbody tr').nth(i).getByRole('checkbox').click();
await shot(page, 'exceptions-bulk', { bar: page.getByText('3 selected'), done: page.getByRole('button', { name: 'Done' }) });

await page.goto(`${base}/dashboard`);
await settle(page);
await page.keyboard.press('Control+k');
await page.getByPlaceholder(/Jump to a project/).waitFor();
await page.keyboard.type('shop', { delay: 40 });
await shot(page, 'palette', { input: page.getByPlaceholder(/Jump to a project/) });
await page.keyboard.press('Escape');

await page.goto(`${base}/search?q=checkout`);
await shot(page, 'search');

// The newest ErrorException of Storefront, opened from the Open list.
await page.goto(`${storefront}/exceptions?status=OPEN`);
await page.locator('tbody tr', { hasText: 'shipping_address' }).first().click();
await page.waitForURL('**/exceptions/*');
const exception = page.url();
await shot(page, 'exception', {
    triage: page.getByText('Triage', { exact: true }),
    fixed: page.getByRole('button', { name: /Fixed/ }),
    older: page.getByRole('link', { name: /Older/ }),
    markdown: page.getByRole('button', { name: 'Copy Markdown' }),
    prompt: page.getByRole('button', { name: 'Copy AI prompt' }),
    share: page.getByRole('button', { name: /Share link/ }),
    trace: page.getByText('Stack trace'),
});
await page.getByText('Request', { exact: true }).scrollIntoViewIfNeeded();
await page.evaluate(() => window.scrollBy(0, -80));
await shot(page, 'exception-request', { payload: page.getByText('Payload') });
await page.goto(exception);
await page.getByRole('button', { name: '+ Add a note' }).click();
await page.locator('#comment').fill('Reproduced on staging: guests skip the address step. Fix in #482.');
await shot(page, 'exception-note', { note: page.locator('#comment'), fixed: page.getByRole('button', { name: /Fixed/ }) });

await page.goto(billing);
await page.getByText(/Offline for/).click();
await page.waitForURL('**/exceptions/*');
await shot(page, 'exception-outage');

await page.goto(`${storefront}/installation`);
await shot(page, 'installation', { credentials: page.getByText('Credentials') });
await page.goto(`${storefront}/edit`);
await shot(page, 'settings');
await page.goto(`${base}/groups`);
await shot(page, 'groups');
await page.goto(`${base}/users`);
await shot(page, 'users');
await page.goto(`${base}/users/create`);
await shot(page, 'user-form');
await page.goto(`${base}/updates`);
await shot(page, 'updates');
await page.goto(`${base}/profile#notifications`);
await shot(page, 'profile-notifications');
await page.goto(`${base}/profile#security`);
await page.getByRole('button', { name: 'Set up two-factor authentication' }).click();
await page.getByText('Scan the code').waitFor();
await shot(page, 'profile-2fa');
await page.getByRole('button', { name: 'Cancel' }).click();
await page.goto(`${base}/api/docs`);
await shot(page, 'api-docs');

// A public share link.
await page.goto(exception);
await page.getByRole('button', { name: /Share link/ }).click();
await page.getByText('Anyone with the link').waitFor();
const shared = await page.locator('a[href*="/e/"]').first().getAttribute('href');
await page.goto(shared);
await shot(page, 'public');
// …and off again, so the next shots of the exception do not show it shared.
await page.goto(exception);
await page.getByRole('button', { name: /Unshare/ }).click();
await page.getByRole('button', { name: /Share link/ }).waitFor();
await ctx.close();

for (const [theme, suffix] of [['dark', '-dark']]) {
    const dark = await context(theme);
    const p = await dark.newPage();
    await signIn(p);
    await p.goto(`${base}/dashboard`);
    await shot(p, `dashboard${suffix}`);
    await p.goto(exception);
    await shot(p, `exception${suffix}`);
    await p.goto(storefront);
    await shot(p, `project-overview${suffix}`);
    await dark.close();
}

for (const theme of ['light', 'dark']) {
    const guest = await context(theme);
    const p = await guest.newPage();
    await p.goto(`${base}/login`);
    await shot(p, theme === 'light' ? 'login' : 'login-dark');
    await guest.close();
}

const phone = await context('light', { width: 390, height: 844 }, 3);
const m = await phone.newPage();
await signIn(m);
await shot(m, 'mobile-dashboard');
await m.goto(exception);
await shot(m, 'mobile-exception');
await phone.close();

await browser.close();
await writeFile(boxesFile, JSON.stringify(boxes, null, 2) + '\n');
console.log(`\n→ tools/docs-site/.shots/ (then: node media.mjs)`);
