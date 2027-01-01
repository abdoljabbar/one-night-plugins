const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('the status pane keeps save next to the status without hiding controls', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-pane-you')).toBeVisible();
  await expect(page.locator('#team-status-save')).toBeVisible();
  await expect(page.locator('#team-status-you-now')).toBeVisible();
  await expect(page.locator('#team-status-you-away')).toBeVisible();
  await expect(page.locator('#team-status-you-work')).toBeVisible();
  await expect(page.locator('#team-status-scenes')).toBeVisible();
  await expect(page.locator('#team-status-dnd')).toBeVisible();
  await expect(page.locator('#team-status-place')).toBeVisible();
  await expect(page.locator('#team-status-covering')).toBeVisible();
  const order = await page.evaluate(() => {
    const save = document.getElementById('team-status-save');
    const place = document.getElementById('team-status-place');
    if (!save || !place) {
      return false;
    }
    return Boolean(save.compareDocumentPosition(place) & Node.DOCUMENT_POSITION_FOLLOWING);
  });
  expect(order).toBe(true);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-pane-team')).toBeVisible();
  await context.close();
});
