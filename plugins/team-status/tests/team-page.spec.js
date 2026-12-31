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

test('the hub team list can be sorted without moving locked status buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-hub-sort')).toBeVisible();
  await expect(page.locator('#team-status-panel .ts-panel-list .ts-card').first()).toHaveClass(/ts-you/);
  await page.selectOption('#team-status-hub-sort', 'name');
  await expect(page.locator('#team-status-panel .ts-panel-list .ts-card').first()).toHaveClass(/ts-you/);
  const namesOk = await page.evaluate(() => {
    const names = Array.from(
      document.querySelectorAll('#team-status-panel .ts-panel-list .ts-card:not(.ts-you)'),
      (card) => card.getAttribute('data-ts-name') || ''
    );
    const sorted = names.slice().sort((a, b) => a.localeCompare(b));
    return names.join('\0') === sorted.join('\0');
  });
  expect(namesOk).toBe(true);
  await page.selectOption('#team-status-hub-sort', 'role');
  await expect(page.locator('#team-status-panel .ts-panel-list .ts-card').first()).toHaveClass(/ts-you/);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await context.close();
});

test('the hub opens the Team page without adding locked status buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-hub-team')).toBeVisible();
  await expect(page.locator('#team-status-hub-team')).toHaveAttribute('href', /users\.php\?page=team-status/);
  await expect(page.locator('#team-status-widget-team')).toHaveCount(1);
  await page.click('#team-status-hub-team');
  await expect(page).toHaveURL(/users\.php\?page=team-status/);
  await expect(page.locator('#team-status-grid .ts-card')).not.toHaveCount(0);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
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
