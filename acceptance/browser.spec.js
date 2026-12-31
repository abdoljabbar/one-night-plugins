const { test, expect } = require('../tools/node_modules/@playwright/test');

const phase = Number(process.env.PHASE);

async function login(browser, user, options = {}) {
  const context = await browser.newContext(options);
  const page = await context.newPage();
  const errors = [];
  page.on('pageerror', (error) => errors.push(error.message));
  await page.goto('/wp-login.php');
  await page.fill('#user_login', user);
  await page.fill('#user_pass', 'vibe');
  await page.click('#wp-submit');
  await page.waitForURL(/wp-admin/);
  return { page, errors };
}

async function save(page, status, note) {
  await page.click('#wp-admin-bar-team-status > a');
  await page.click(`[data-team-status="${status}"]`);
  await page.fill('#team-status-note', note);
  await page.click('#team-status-save');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
}

// WordPress may swap an emoji for an image, so read the alt text as well.
const expectEmoji = (locator, emoji) => expect.poll(() => locator.evaluate((element) =>
  element.textContent + [...element.querySelectorAll('img')].map((image) => image.alt).join(''))).toContain(emoji);

const row = (page, name) => page.locator('#team_status_widget [data-team-user]', { hasText: name });

test('phase 4: pick a status and see it everywhere', async ({ browser }) => {
  const { page, errors } = await login(browser, 'maya');
  await page.goto('/wp-admin/index.php');
  const link = page.locator('#wp-admin-bar-team-status > a');
  const panel = page.locator('#team-status-panel');

  await expect(panel).toBeHidden();
  await link.focus();
  await page.keyboard.press('Enter');
  await expect(panel).toBeVisible();
  await expect(link).toHaveAttribute('aria-expanded', 'true');
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.getByLabel(/.+/).and(page.locator('#team-status-note'))).toHaveAttribute('maxlength', '60');
  await page.keyboard.press('Escape');
  await expect(panel).toBeHidden();
  await expect(link).toBeFocused();

  await save(page, 'focus', '<img src=x onerror=alert(1)>Deep work');
  await expectEmoji(link, '🔥');
  await expect(page.locator('[data-team-status="focus"]')).toHaveAttribute('aria-pressed', 'true');

  await page.reload();
  await expectEmoji(link, '🔥');
  await expect(row(page, 'Maya')).toHaveAttribute('data-online', '1');
  await expect(row(page, 'Maya')).toContainText('Deep work');
  await expect(row(page, 'Leo')).toHaveAttribute('data-online', '0');
  await expectEmoji(row(page, 'Leo'), '😴');
  await expect(page.locator('#team_status_widget img[src="x"]')).toHaveCount(0);
  expect(errors).toEqual([]);

  const admin = await login(browser, 'jabbar');
  await admin.page.goto('/wp-admin/users.php');
  await expectEmoji(admin.page.locator('tr', { hasText: 'maya@example.test' }).locator('.column-team_status'), '🔥');
});

test('phase 4: a subscriber sees nothing', async ({ browser }) => {
  const { page } = await login(browser, 'sam');
  await page.goto('/wp-admin/index.php');
  await expect(page.locator('#wp-admin-bar-team-status, #team-status-panel, #team_status_widget')).toHaveCount(0);
  await expect(page.locator('script[src*="team-status"]')).toHaveCount(0);
});

test('phase 5: a colleague sees changes without a reload', async ({ browser }) => {
  test.skip(phase < 5);
  const jabbar = await login(browser, 'jabbar');
  const maya = await login(browser, 'maya');
  await jabbar.page.goto('/wp-admin/index.php');
  await jabbar.page.evaluate(() => { window.notReloaded = true; });
  const beat = () => jabbar.page.evaluate(() => window.wp.heartbeat.connectNow());

  await save(maya.page, 'brb', 'Tea <b>time</b>');
  await beat();
  await expectEmoji(row(jabbar.page, 'Maya'), '☕');
  await expect(row(jabbar.page, 'Maya')).toContainText('Tea time');

  await maya.page.goto(await maya.page.locator('#wp-admin-bar-logout a').getAttribute('href'));
  await beat();
  await expectEmoji(row(jabbar.page, 'Maya'), '😴');
  await expect(row(jabbar.page, 'Maya')).toHaveAttribute('data-online', '0');
  expect(await jabbar.page.evaluate(() => window.notReloaded)).toBe(true);
  expect(jabbar.errors).toEqual([]);
});

test('phase 5: the panel fits a phone, in both directions', async ({ browser }) => {
  test.skip(phase < 5);
  const { page } = await login(browser, 'maya', { viewport: { width: 390, height: 844 } });
  for (const dir of ['ltr', 'rtl']) {
    await page.goto('/wp-admin/index.php');
    await page.evaluate((value) => { document.documentElement.dir = value; }, dir);
    await page.click('#wp-admin-bar-team-status > a');
    const box = await page.locator('#team-status-panel').boundingBox();
    expect(box.x).toBeGreaterThanOrEqual(0);
    expect(box.x + box.width).toBeLessThanOrEqual(390);
  }
});
