const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('each card has a last-seen slot and online cards hide it', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  const cards = page.locator('#team_status_widget .ts-card');
  await expect(cards.first().locator('.ts-card-seen')).toHaveCount(1);
  const online = page.locator('#team_status_widget .ts-card[data-online="1"] .ts-card-seen');
  if (await online.count()) {
    await expect(online.first()).toBeHidden();
  }
  const offline = page.locator('#team_status_widget .ts-card[data-online="0"] .ts-card-seen');
  if (await offline.count()) {
    await expect(offline.first()).toContainText(/Last seen/);
  }
  await context.close();
});
