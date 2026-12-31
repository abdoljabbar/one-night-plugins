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

test('a 15 minute status shows a countdown', async ({ browser }) => {
  const { page, context } = await login(browser, 'maya');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await page.click('[data-team-status="lunch"]');
  await page.selectOption('#team-status-minutes', '15');
  await page.click('#team-status-save');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  const clock = page.locator('#wp-admin-bar-team-status .ts-hub-clock');
  await expect(clock).toBeVisible();
  await expect(clock).toHaveText(/m|h/);
  await page.reload();
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-minutes')).toHaveValue('15');
  await context.close();
});
