const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('typing finds an extra status and saves it without adding locked buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await expect(page.locator('#team-status-command')).toBeVisible();
  await page.fill('#team-status-command', 'vac');
  await expect(page.locator('#team-status-command-list [data-ts-command="vacation"]')).toBeVisible();
  await page.locator('#team-status-command').press('Enter');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  await expect(page.locator('#wp-admin-bar-team-status .ts-hub-status')).toContainText('Vacation');
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-pane-team')).toHaveCount(1);
  await page.fill('#team-status-command', 'lun');
  await expect(page.locator('#team-status-command-list')).toBeVisible();
  await page.keyboard.press('Escape');
  await expect(page.locator('#team-status-command')).toHaveValue('');
  await expect(page.locator('#team-status-command-list')).toBeHidden();
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await context.close();
});
