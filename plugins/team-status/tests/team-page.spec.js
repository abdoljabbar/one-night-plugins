const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('the team page grid can be searched', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-grid .ts-card')).not.toHaveCount(0);
  await expect(page.locator('#team-status-grid .ts-card', { hasText: 'Maya' })).toBeVisible();
  await page.fill('#team-status-search', 'zzzz-no-match');
  await expect(page.locator('#team-status-grid .ts-card:not([hidden])')).toHaveCount(0);
  await expect(page.locator('#team-status-empty')).toBeVisible();
  await page.fill('#team-status-search', 'Maya');
  await expect(page.locator('#team-status-grid .ts-card:not([hidden])')).toHaveCount(1);
  await expect(page.locator('#team-status-empty')).toBeHidden();
  await expect(page.locator('#team-status-empty')).toHaveAttribute('role', 'status');
  await context.close();
});

test('the hub team list can be filtered', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel .ts-panel-list .ts-card')).not.toHaveCount(0);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await page.fill('#team-status-filter', 'zzzz-no-match');
  await expect(page.locator('#team-status-panel .ts-panel-list .ts-card:not([hidden])')).toHaveCount(0);
  await expect(page.locator('#team-status-panel-empty')).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await page.fill('#team-status-filter', 'Maya');
  await expect(page.locator('#team-status-panel .ts-panel-list .ts-card:not([hidden])')).toHaveCount(1);
  await expect(page.locator('#team-status-panel-empty')).toBeHidden();
  await expect(page.locator('#team-status-panel-empty')).toHaveAttribute('role', 'status');
  await context.close();
});

test('Escape clears the hub filter before closing the panel', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await page.fill('#team-status-filter', 'zzzz-no-match');
  await expect(page.locator('#team-status-panel-empty')).toBeVisible();
  await page.keyboard.press('Escape');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await expect(page.locator('#team-status-filter')).toHaveValue('');
  await expect(page.locator('#team-status-panel-empty')).toBeHidden();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await page.keyboard.press('Escape');
  await expect(page.locator('#team-status-panel')).toBeHidden();
  await expect(page.locator('#wp-admin-bar-team-status > a')).toBeFocused();
  await context.close();
});

test('Alt+Shift+S toggles the hub panel', async ({ browser }) => {
  const { page, context } = await login(browser, 'maya');
  await page.goto('/wp-admin/index.php');
  const panel = page.locator('#team-status-panel');
  await expect(panel).toBeHidden();
  await page.keyboard.press('Alt+Shift+S');
  await expect(panel).toBeVisible();
  await page.keyboard.press('Alt+Shift+S');
  await expect(panel).toBeHidden();
  await context.close();
});

test('a subscriber does not get a team page', async ({ browser }) => {
  const { page, context } = await login(browser, 'sam');
  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-grid')).toHaveCount(0);
  await context.close();
});
