const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('need help shows a badge and a team strip without adding locked buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'maya');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await page.check('#team-status-help');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  await expect(page.locator('#wp-admin-bar-team-status .ts-hub')).toHaveClass(/ts-hub-help/);
  const me = page.locator('#team_status_widget .ts-card', { hasText: 'Maya' });
  await expect(me.locator('.ts-help-badge')).toBeVisible();
  const id = await page.evaluate(() => String(window.teamStatusSettings.currentId));
  await expect(page.locator('#team-status-hub-help [data-team-user="' + id + '"]')).toBeVisible();
  await expect(page.locator('#team-status-pane-team')).toBeVisible();
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await context.close();

  const jabbar = await login(browser, 'jabbar');
  await jabbar.page.goto('/wp-admin/users.php');
  const pill = jabbar.page.locator('tr', { hasText: 'maya@example.test' }).locator('.column-team_status .ts-user-pill');
  await expect(pill.locator('.ts-help-badge')).toBeVisible();
  await expect(pill.locator('.team-status-label')).not.toBeEmpty();
  await expect(pill.locator('.team-status-label')).not.toHaveText(/offline/i);
  await jabbar.page.goto('/wp-admin/users.php?page=team-status');
  await expect(jabbar.page.locator('#team-status-page-help [data-team-user="' + id + '"]')).toBeVisible();
  await expect(jabbar.page.locator('[data-team-status]')).toHaveCount(6);
  await jabbar.context.close();
});
