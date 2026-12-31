const { test, expect } = require('../../../tools/node_modules/@playwright/test');

async function login(browser, user) {
  const context = await browser.newContext();
  const page = await context.newPage();
  await page.goto('/wp-login.php');
  await page.fill('#user_login', user);
  await page.fill('#user_pass', 'vibe');
  await page.click('#wp-submit');
  await page.waitForURL(/wp-admin/);
  return { context, page };
}

test('the team page grid can be searched', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-grid .ts-card')).not.toHaveCount(0);
  await expect(page.locator('#team-status-grid .ts-card', { hasText: 'Maya' })).toBeVisible();
  await page.fill('#team-status-search', 'zzzz-no-match');
  await expect(page.locator('#team-status-grid .ts-card:not([hidden])')).toHaveCount(0);
  await page.fill('#team-status-search', 'Maya');
  await expect(page.locator('#team-status-grid .ts-card:not([hidden])')).toHaveCount(1);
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
