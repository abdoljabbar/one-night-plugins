const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('checking DND shows a badge and keeps six locked buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'maya');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await page.check('#team-status-dnd');
  await page.click('#team-status-save');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  await expect(page.locator('#wp-admin-bar-team-status .ts-hub')).toHaveClass(/ts-hub-dnd/);
  const me = page.locator('#team_status_widget .ts-card', { hasText: 'Maya' });
  await expect(me.locator('.ts-dnd-badge')).toBeVisible();
  await context.close();
});

test('an idle event switches the hub to Away', async ({ browser }) => {
  const { page, context } = await login(browser, 'leo');
  await page.goto('/wp-admin/index.php');
  await page.evaluate(() => {
    document.dispatchEvent(new Event('team-status-test-idle'));
  });
  await expect(page.locator('#wp-admin-bar-team-status .ts-hub-status')).toContainText('Away');
  await context.close();
});
