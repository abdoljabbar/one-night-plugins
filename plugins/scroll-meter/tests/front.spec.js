const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

async function openSmTab(page, tab) {
  await page.locator('#scroll-meter-tabs [data-sm-tab="' + tab + '"]').click();
  await expect(page.locator('#scroll-meter-tabs [data-sm-tab="' + tab + '"]')).toHaveClass(/is-on/);
}

async function tallPostUrl(page) {
  const res = await page.request.get('/index.php?rest_route=/wp/v2/posts&slug=scroll-meter-tall-tale');
  const posts = await res.json();
  if (!Array.isArray(posts) || !posts[0] || !posts[0].link) {
    throw new Error('seed post missing');
  }
  return posts[0].link;
}

async function labPostUrl(page) {
  const res = await page.request.get('/index.php?rest_route=/wp/v2/posts&slug=scroll-meter-lab-note');
  const posts = await res.json();
  if (!Array.isArray(posts) || !posts[0] || !posts[0].link) {
    throw new Error('lab seed post missing');
  }
  return posts[0].link;
}

async function milePostUrl(page) {
  const res = await page.request.get('/index.php?rest_route=/wp/v2/posts&slug=scroll-meter-mile-note');
  const posts = await res.json();
  if (!Array.isArray(posts) || !posts[0] || !posts[0].link) {
    throw new Error('mile seed post missing');
  }
  return posts[0].link;
}

async function privatePostUrl(page) {
  const res = await page.request.get('/index.php?rest_route=/wp/v2/posts&slug=scroll-meter-private-note');
  const posts = await res.json();
  if (!Array.isArray(posts) || !posts[0] || !posts[0].link) {
    throw new Error('paused seed post missing');
  }
  return posts[0].link;
}

test('guests get the tracker and no toast by default', async ({ browser }) => {
  const context = await browser.newContext();
  const page = await context.newPage();
  await page.goto(await tallPostUrl(page), { waitUntil: 'domcontentloaded' });
  await expect(page.locator('#scroll-meter-js')).toHaveCount(1);
  await expect(page.locator('#scroll-meter-toast')).toHaveCount(0);
  await expect(page.locator('#scroll-meter-progress')).toHaveCount(0);
  await expect(page.locator('#scroll-meter-tall')).toHaveCount(0);
  await expect(page.locator('#scroll-meter-miles')).toHaveCount(0);
  await expect(page.locator('#scroll-meter-mile')).toHaveCount(0);
  await page.evaluate(() => window.scrollTo(0, 2400));
  await page.waitForTimeout(500);
  await expect(page.locator('#scroll-meter-toast')).toHaveCount(0);
  await context.close();
});

test('administrators are not tracked on the front end', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto(await tallPostUrl(page), { waitUntil: 'domcontentloaded' });
  await expect(page.locator('#scroll-meter-js')).toHaveCount(0);
  await context.close();
});

test('mile notes appear as the visitor crosses a depth without injecting html', async ({ browser }) => {
  const context = await browser.newContext();
  const page = await context.newPage();
  await page.goto(await milePostUrl(page), { waitUntil: 'domcontentloaded' });
  await expect(page.locator('#scroll-meter-js')).toHaveCount(1);
  await expect(page.locator('#scroll-meter-mile')).toHaveCount(0);
  await page.evaluate(() => {
    var root = document.documentElement;
    window.scrollTo(0, root.scrollHeight);
    window.dispatchEvent(new Event('scroll'));
  });
  await expect(page.locator('#scroll-meter-mile')).toBeVisible({ timeout: 5000 });
  await expect(page.locator('#scroll-meter-mile')).toHaveText('You walked the whole mile.');
  await expect(page.locator('#scroll-meter-mile script')).toHaveCount(0);
  await context.close();
});

test('a reading experiment shows one lead without injecting html', async ({ browser }) => {
  const context = await browser.newContext();
  const page = await context.newPage();
  await page.goto(await labPostUrl(page), { waitUntil: 'domcontentloaded' });
  await expect(page.locator('#scroll-meter-lab')).toBeVisible();
  await expect(page.locator('#scroll-meter-lab .scroll-meter-lab-copy')).toHaveCount(1);
  await expect(page.locator('#scroll-meter-lab .scroll-meter-lab-copy')).toHaveText(/Alpha lead stays on the ridge\.|Beta lead walks the longer valley\./);
  await expect(page.locator('#scroll-meter-lab script')).toHaveCount(0);
  await context.close();
});

test('a paused post does not load the tracker', async ({ browser }) => {
  const context = await browser.newContext();
  const page = await context.newPage();
  await page.goto(await privatePostUrl(page), { waitUntil: 'domcontentloaded' });
  await expect(page.locator('#scroll-meter-js')).toHaveCount(0);
  await page.goto(await tallPostUrl(page), { waitUntil: 'domcontentloaded' });
  await expect(page.locator('#scroll-meter-js')).toHaveCount(1);
  await context.close();
});

test('Do Not Track skips the tracker script', async ({ browser }) => {
  const context = await browser.newContext({ extraHTTPHeaders: { DNT: '1' } });
  const page = await context.newPage();
  await page.goto(await tallPostUrl(page), { waitUntil: 'domcontentloaded' });
  await expect(page.locator('#scroll-meter-js')).toHaveCount(0);
  await context.close();
});

test('turning the toast on shows a session distance note', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=scroll-meter');
  await openSmTab(page, 'share');
  await page.check('#scroll-meter-toast');
  await page.click('#scroll-meter-save');
  await expect(page.locator('.sm-flash')).toBeVisible();
  await context.close();

  const guest = await browser.newContext();
  const view = await guest.newPage();
  await view.goto(await tallPostUrl(view), { waitUntil: 'domcontentloaded' });
  await expect(view.locator('#scroll-meter-js')).toHaveCount(1);
  await view.evaluate(() => window.scrollTo(0, 4000));
  await expect(view.locator('#scroll-meter-toast')).toBeVisible({ timeout: 5000 });
  await expect(view.locator('#scroll-meter-toast')).not.toHaveText('');
  await guest.close();

  const reset = await login(browser, 'jabbar');
  await reset.page.goto('/wp-admin/admin.php?page=scroll-meter');
  await openSmTab(reset.page, 'share');
  await reset.page.uncheck('#scroll-meter-toast');
  await reset.page.click('#scroll-meter-save');
  await expect(reset.page.locator('.sm-flash')).toBeVisible();
  await reset.context.close();
});

test('turning reading progress on draws a bar, even with Do Not Track', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=scroll-meter');
  await openSmTab(page, 'share');
  await page.check('#scroll-meter-reading');
  await page.click('#scroll-meter-save');
  await expect(page.locator('.sm-flash')).toBeVisible();
  await context.close();

  const guest = await browser.newContext({ extraHTTPHeaders: { DNT: '1' } });
  const view = await guest.newPage();
  await view.goto(await tallPostUrl(view), { waitUntil: 'domcontentloaded' });
  await expect(view.locator('#scroll-meter-js')).toHaveCount(1);
  await expect(view.locator('#scroll-meter-progress')).toBeVisible();
  await expect(view.locator('#scroll-meter-progress [data-sm-tick="25"]')).toBeVisible();
  await expect(view.locator('#scroll-meter-progress [data-sm-tick="50"]')).toBeVisible();
  await expect(view.locator('#scroll-meter-remain')).toBeVisible();
  await expect(view.locator('#scroll-meter-remain')).toHaveText(/cm| m|km|ending/i);
  await expect(view.locator('#scroll-meter-heads')).toBeVisible();
  await expect(view.locator('#scroll-meter-heads [data-sm-head="0"]')).toHaveText('The first ridge');
  await expect(view.locator('#scroll-meter-heads [data-sm-head="1"]')).toHaveText('The last valley');
  await view.evaluate(() => window.scrollTo(0, 4000));
  await expect(view.locator('[data-sm-progress-fill]')).not.toHaveCSS('width', '0px');
  await guest.close();

  const reset = await login(browser, 'jabbar');
  await reset.page.goto('/wp-admin/admin.php?page=scroll-meter');
  await openSmTab(reset.page, 'share');
  await reset.page.uncheck('#scroll-meter-reading');
  await reset.page.click('#scroll-meter-save');
  await expect(reset.page.locator('.sm-flash')).toBeVisible();
  await reset.context.close();
});

test('a local continue button restores the last scroll without a beacon', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=scroll-meter');
  await openSmTab(page, 'share');
  await page.check('#scroll-meter-reading');
  await page.click('#scroll-meter-save');
  await expect(page.locator('.sm-flash')).toBeVisible();
  await context.close();

  const guest = await browser.newContext({ extraHTTPHeaders: { DNT: '1' } });
  const view = await guest.newPage();
  await view.goto(await tallPostUrl(view), { waitUntil: 'domcontentloaded' });
  await view.evaluate(() => window.scrollTo(0, 4000));
  await expect(view.locator('[data-sm-progress-fill]')).not.toHaveCSS('width', '0px');
  await view.reload({ waitUntil: 'domcontentloaded' });
  await view.evaluate(() => window.scrollTo(0, 0));
  await expect(view.locator('#scroll-meter-resume')).toBeVisible({ timeout: 5000 });
  await expect(view.locator('#scroll-meter-resume-note')).toHaveText(/cm| m|km/i);
  await view.click('#scroll-meter-resume-go');
  await expect.poll(async () => view.evaluate(() => window.scrollY)).toBeGreaterThan(800);
  await guest.close();

  const reset = await login(browser, 'jabbar');
  await reset.page.goto('/wp-admin/admin.php?page=scroll-meter');
  await openSmTab(reset.page, 'share');
  await reset.page.uncheck('#scroll-meter-reading');
  await reset.page.click('#scroll-meter-save');
  await expect(reset.page.locator('.sm-flash')).toBeVisible();
  await reset.context.close();
});

test('a heading jump scrolls the page without a beacon', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=scroll-meter');
  await openSmTab(page, 'share');
  await page.check('#scroll-meter-reading');
  await page.click('#scroll-meter-save');
  await expect(page.locator('.sm-flash')).toBeVisible();
  await context.close();

  const guest = await browser.newContext({ extraHTTPHeaders: { DNT: '1' } });
  const view = await guest.newPage();
  await view.goto(await tallPostUrl(view), { waitUntil: 'domcontentloaded' });
  await expect(view.locator('#scroll-meter-heads [data-sm-head="1"]')).toBeVisible();
  const before = await view.evaluate(() => window.scrollY);
  await view.click('#scroll-meter-heads [data-sm-head="1"]');
  await expect.poll(async () => view.evaluate(() => window.scrollY)).toBeGreaterThan(before + 400);
  await expect(view.locator('#scroll-meter-heads [data-sm-head="1"]')).toHaveAttribute('aria-current', 'true');
  await expect(view.locator('#scroll-meter-heads script')).toHaveCount(0);
  await guest.close();

  const reset = await login(browser, 'jabbar');
  await reset.page.goto('/wp-admin/admin.php?page=scroll-meter');
  await openSmTab(reset.page, 'share');
  await reset.page.uncheck('#scroll-meter-reading');
  await reset.page.click('#scroll-meter-save');
  await expect(reset.page.locator('.sm-flash')).toBeVisible();
  await reset.context.close();
});

test('turning post mileage on names stored totals, even with Do Not Track', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=scroll-meter');
  await openSmTab(page, 'share');
  await page.check('#scroll-meter-badge');
  await page.click('#scroll-meter-save');
  await expect(page.locator('.sm-flash')).toBeVisible();
  await context.close();

  const guest = await browser.newContext({ extraHTTPHeaders: { DNT: '1' } });
  const view = await guest.newPage();
  await view.goto(await tallPostUrl(view), { waitUntil: 'domcontentloaded' });
  await expect(view.locator('#scroll-meter-js')).toHaveCount(0);
  await expect(view.locator('#scroll-meter-miles')).toBeVisible();
  await expect(view.locator('#scroll-meter-miles')).toHaveText(/cm| m|km|sofa/i);
  await guest.close();

  const reset = await login(browser, 'jabbar');
  await reset.page.goto('/wp-admin/admin.php?page=scroll-meter');
  await openSmTab(reset.page, 'share');
  await reset.page.uncheck('#scroll-meter-badge');
  await reset.page.click('#scroll-meter-save');
  await expect(reset.page.locator('.sm-flash')).toBeVisible();
  await reset.context.close();
});

test('turning article height on names the page in CSS meters, even with Do Not Track', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=scroll-meter');
  await openSmTab(page, 'share');
  await page.check('#scroll-meter-tall');
  await page.click('#scroll-meter-save');
  await expect(page.locator('.sm-flash')).toBeVisible();
  await context.close();

  const guest = await browser.newContext({ extraHTTPHeaders: { DNT: '1' } });
  const view = await guest.newPage();
  await view.goto(await tallPostUrl(view), { waitUntil: 'domcontentloaded' });
  await expect(view.locator('#scroll-meter-js')).toHaveCount(1);
  await expect(view.locator('#scroll-meter-tall')).toBeVisible();
  await expect(view.locator('#scroll-meter-tall')).toHaveText(/cm| m|km/i);
  await guest.close();

  const reset = await login(browser, 'jabbar');
  await reset.page.goto('/wp-admin/admin.php?page=scroll-meter');
  await openSmTab(reset.page, 'share');
  await reset.page.uncheck('#scroll-meter-tall');
  await reset.page.click('#scroll-meter-save');
  await expect(reset.page.locator('.sm-flash')).toBeVisible();
  await reset.context.close();
});
