const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('working hours land on the week board without adding locked status buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await page.locator('details.ts-hours').evaluate((el) => {
    el.open = true;
  });
  await page.fill('#team-status-work-from', '09:00');
  await page.fill('#team-status-work-to', '17:00');
  await page.click('#team-status-save');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  await page.click('#team-status-tab-week');
  await expect(page.locator('#team-status-pane-week')).toBeVisible();
  const mine = page.locator('#team-status-hub-week .ts-week-hours').filter({ hasText: /Jabbar/i });
  await expect(mine).toHaveCount(7);
  await expect(mine.first().locator('.ts-week-hours-range')).toHaveText(/09:00/);
  await expect(mine.first().locator('.ts-week-hours-track .ts-day-hours').first()).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-pane-team')).toHaveCount(1);
  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-week .ts-week-hours').filter({ hasText: /Jabbar/i })).toHaveCount(7);
  await context.close();
});
