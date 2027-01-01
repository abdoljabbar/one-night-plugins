const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('an out-of-office handover stays off locked buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await page.locator('details.ts-ooo').evaluate((el) => {
    el.open = true;
  });
  await expect(page.locator('#team-status-ooo-handover')).toBeVisible();
  await page.locator('#team-status-ooo-cover').selectOption({ label: 'Maya' });
  await page.fill('#team-status-ooo-handover', 'Watch the deploy');
  const pending = page.waitForResponse((res) => res.url().includes('/ooo') && res.request().method() === 'POST');
  await page.click('#team-status-ooo-save');
  const res = await pending;
  expect(res.ok()).toBeTruthy();
  const me = page.locator('#team-status-panel .ts-card.ts-you');
  await expect(me.locator('.ts-card-handover')).toContainText(/Watch the deploy/i);
  await expect(page.locator('#team-status-covering')).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);

  const maya = await login(browser, 'maya');
  await maya.page.goto('/wp-admin/index.php');
  await maya.page.click('#wp-admin-bar-team-status > a');
  await expect(maya.page.locator('#team-status-covering [data-team-user]')).toBeVisible();
  await expect(maya.page.locator('#team-status-covering .ts-covering-note')).toHaveText(/Watch the deploy/i);
  await expect(maya.page.locator('[data-team-status]')).toHaveCount(6);
  await maya.context.close();

  const pendingClear = page.waitForResponse((res) => res.url().includes('/ooo') && res.request().method() === 'DELETE');
  await page.click('#team-status-ooo-clear');
  const clearRes = await pendingClear;
  expect(clearRes.ok()).toBeTruthy();
  await expect(me.locator('.ts-card-handover')).toBeHidden();
  await context.close();
});
