const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('the week feed lists a status change without adding locked buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await page.click('[data-team-status="lunch"]');
  await page.click('#team-status-save');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  await page.click('#team-status-tab-week');
  await expect(page.locator('#team-status-hub-feed')).toBeVisible();
  await expect(page.locator('#team-status-hub-feed .ts-feed-row').filter({ hasText: /Lunch/i }).first()).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-page-feed .ts-feed-row').filter({ hasText: /Lunch/i }).first()).toBeVisible();
  await context.close();
});
