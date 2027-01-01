const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('the month board lists out of office without adding locked status buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await page.locator('details.ts-ooo').evaluate((el) => {
    el.open = true;
  });
  const pending = page.waitForResponse((res) => res.url().includes('/ooo') && res.request().method() === 'POST');
  await page.click('#team-status-ooo-save');
  const res = await pending;
  expect(res.ok()).toBeTruthy();
  await page.click('#team-status-tab-week');
  await expect(page.locator('#team-status-hub-month')).toBeVisible();
  await expect(page.locator('#team-status-hub-month .ts-month-day.is-today')).toBeVisible();
  await expect(page.locator('#team-status-hub-month .ts-month-ooo').filter({ hasText: /OOO/i }).first()).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-pane-team')).toHaveCount(1);
  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-page-month .ts-month-ooo').filter({ hasText: /OOO/i }).first()).toBeVisible();
  await context.close();
});
