const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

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
