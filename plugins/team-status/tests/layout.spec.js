const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('the team pane shows people first without hiding boards or locked buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-pane-team')).toBeVisible();
  await expect(page.locator('#team-status-panel .ts-panel-list .ts-card')).not.toHaveCount(0);
  await expect(page.locator('#team-status-hub-now')).toBeVisible();
  await expect(page.locator('#team-status-hub-together')).toBeVisible();
  await expect(page.locator('#team-status-hub-around')).toBeVisible();
  await expect(page.locator('#team-status-hub-help')).toBeVisible();
  await expect(page.locator('#team-status-hub-skills')).toBeVisible();
  await expect(page.locator('#team-status-hub-where')).toBeVisible();
  const order = await page.evaluate(() => {
    const list = document.querySelector('#team-status-panel .ts-panel-list');
    const help = document.getElementById('team-status-hub-help');
    if (!list || !help) {
      return false;
    }
    return Boolean(list.compareDocumentPosition(help) & Node.DOCUMENT_POSITION_FOLLOWING);
  });
  expect(order).toBe(true);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-page-now')).toBeVisible();
  await expect(page.locator('#team-status-page-help')).toBeVisible();
  await expect(page.locator('#team-status-grid .ts-card')).not.toHaveCount(0);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await context.close();
});
