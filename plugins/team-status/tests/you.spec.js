const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('your own card stays first in the hub and on the team page', async ({ browser }) => {
  const jabbar = await login(browser, 'jabbar');
  await jabbar.page.goto('/wp-admin/index.php');
  const { page, context } = await login(browser, 'maya');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel .ts-panel-list .ts-card').first()).toHaveClass(/ts-you/);
  await expect(page.locator('#team_status_widget .ts-card').first()).toHaveClass(/ts-you/);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);

  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-grid .ts-card').first()).toHaveClass(/ts-you/);
  await page.selectOption('#team-status-sort', 'name');
  await expect(page.locator('#team-status-grid .ts-card').first()).toHaveClass(/ts-you/);
  await page.selectOption('#team-status-sort', 'role');
  await expect(page.locator('#team-status-grid .ts-card').first()).toHaveClass(/ts-you/);

  await context.close();
  await jabbar.context.close();
});
