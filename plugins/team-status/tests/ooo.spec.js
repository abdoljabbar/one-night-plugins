const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('out of office dates keep six locked status buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  const oooUrl = await page.evaluate(() => window.teamStatusSettings && window.teamStatusSettings.oooUrl);
  expect(oooUrl).toMatch(/ooo/);
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await page.locator('details.ts-ooo').evaluate((el) => {
    el.open = true;
  });
  const pending = page.waitForResponse((res) => res.url().includes('/ooo') && res.request().method() === 'POST');
  await page.click('#team-status-ooo-save');
  const res = await pending;
  const body = await res.json();
  expect(res.ok(), JSON.stringify(body)).toBeTruthy();
  await expect(page.locator('#team-status-ooo-summary')).toBeVisible();
  await expect(page.locator('#team-status-ooo-summary')).toContainText(/Out/i);
  const me = page.locator('#team-status-panel .ts-card.ts-you');
  await expect(me).toHaveAttribute('data-ts-ooo', '1');
  await expect(me.locator('.ts-ooo-badge')).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-pane-team')).toBeVisible();
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-panel details.ts-ooo')).toHaveCount(1);
  const pendingClear = page.waitForResponse((res) => res.url().includes('/ooo') && res.request().method() === 'DELETE');
  await page.click('#team-status-ooo-clear');
  const clearRes = await pendingClear;
  expect(clearRes.ok()).toBeTruthy();
  await expect(page.locator('#team-status-ooo-summary')).toBeHidden();
  await expect(me.locator('.ts-ooo-badge')).toBeHidden();
  await page.click('#team-status-close');
  await expect(page.locator('#team-status-panel')).toBeHidden();
  await context.close();
});
