const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('world clocks show a teammate timezone without adding locked buttons', async ({ browser }) => {
  const maya = await login(browser, 'maya');
  const jabbar = await login(browser, 'jabbar');
  await maya.page.goto('/wp-admin/index.php');
  await maya.page.click('#wp-admin-bar-team-status > a');
  await maya.page.locator('.ts-hours > summary').click();
  await maya.page.selectOption('#team-status-tz', 'Asia/Tehran');
  await maya.page.click('#team-status-save');
  await expect(maya.page.locator('#team-status-message')).not.toBeEmpty();

  await jabbar.page.goto('/wp-admin/index.php');
  await jabbar.page.click('#wp-admin-bar-team-status > a');
  await expect(jabbar.page.locator('#team-status-pane-team')).toBeVisible();
  await expect(jabbar.page.locator('#team-status-hub-world')).toBeVisible();
  await expect(jabbar.page.locator('#team-status-hub-world [data-ts-tz="Asia/Tehran"]')).toBeVisible();
  await expect(jabbar.page.locator('#team-status-hub-world [data-ts-tz="Asia/Tehran"] .ts-world-clock')).toHaveText(/\d{2}:\d{2}/);
  await expect(jabbar.page.locator('[data-team-status]')).toHaveCount(6);
  await expect(jabbar.page.locator('#team-status-sort')).toHaveCount(0);

  await jabbar.page.goto('/wp-admin/users.php?page=team-status');
  await expect(jabbar.page.locator('#team-status-page-world [data-ts-tz="Asia/Tehran"]')).toBeVisible();
  await maya.context.close();
  await jabbar.context.close();
});
