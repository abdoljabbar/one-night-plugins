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

test('the users column shows DND without replacing the stored status', async ({ browser }) => {
  const maya = await login(browser, 'maya');
  await maya.page.goto('/wp-admin/index.php');
  await maya.page.click('#wp-admin-bar-team-status > a');
  await maya.page.check('#team-status-dnd');
  await maya.page.click('#team-status-save');
  await expect(maya.page.locator('#team-status-message')).not.toBeEmpty();
  await maya.context.close();

  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/users.php');
  const pill = page.locator('tr', { hasText: 'maya@example.test' }).locator('.column-team_status .ts-user-pill');
  await expect(pill.locator('.ts-dnd-badge')).toBeVisible();
  await expect(pill.locator('.team-status-label')).not.toBeEmpty();
  await expect(pill.locator('.team-status-label')).not.toHaveText(/offline/i);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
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
