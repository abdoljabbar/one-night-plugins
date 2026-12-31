const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('an out-of-office cover keeps six locked status buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await page.locator('details.ts-ooo').evaluate((el) => {
    el.open = true;
  });
  await expect(page.locator('#team-status-ooo-cover')).toBeVisible();
  await page.locator('#team-status-ooo-cover').selectOption({ label: 'Maya' });
  const pending = page.waitForResponse((res) => res.url().includes('/ooo') && res.request().method() === 'POST');
  await page.click('#team-status-ooo-save');
  const res = await pending;
  expect(res.ok()).toBeTruthy();
  const me = page.locator('#team-status-panel .ts-card.ts-you');
  await expect(me.locator('.ts-cover')).toContainText(/Covered by Maya/i);
  const maya = page.locator('#team-status-panel .ts-card[data-ts-name="Maya"]');
  await expect(maya.locator('.ts-cover')).toContainText(/Covering/i);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-pane-team')).toBeVisible();
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-ooo-cover')).toHaveCount(1);
  const pendingClear = page.waitForResponse((res) => res.url().includes('/ooo') && res.request().method() === 'DELETE');
  await page.click('#team-status-ooo-clear');
  const clearRes = await pendingClear;
  expect(clearRes.ok()).toBeTruthy();
  await expect(me.locator('.ts-cover')).toBeHidden();
  await context.close();
});
