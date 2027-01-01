const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('the week pane shows the board first without hiding strips or locked buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await page.click('#team-status-tab-week');
  await expect(page.locator('#team-status-pane-week')).toBeVisible();
  await expect(page.locator('#team-status-hub-week .ts-week-day')).toHaveCount(7);
  await expect(page.locator('#team-status-hub-week-now')).toBeVisible();
  await expect(page.locator('#team-status-hub-week-together')).toBeVisible();
  await expect(page.locator('#team-status-hub-week-around')).toBeVisible();
  await expect(page.locator('#team-status-hub-today')).toBeVisible();
  await expect(page.locator('#team-status-hub-feed')).toBeVisible();
  await expect(page.locator('#team-status-hub-days')).toBeVisible();
  await expect(page.locator('#team-status-hub-meet')).toBeVisible();
  await expect(page.locator('#team-status-hub-avail')).toBeVisible();
  await expect(page.locator('#team-status-hub-holidays')).toBeVisible();
  await expect(page.locator('#team-status-hub-month')).toBeVisible();
  await expect(page.locator('#team-status-hub-ics')).toBeVisible();
  const order = await page.evaluate(() => {
    const board = document.getElementById('team-status-hub-week');
    const today = document.getElementById('team-status-hub-today');
    if (!board || !today) {
      return false;
    }
    return Boolean(board.compareDocumentPosition(today) & Node.DOCUMENT_POSITION_FOLLOWING);
  });
  expect(order).toBe(true);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-pane-team')).toHaveCount(1);
  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-week')).toBeVisible();
  await expect(page.locator('#team-status-page-week-now')).toBeVisible();
  await expect(page.locator('#team-status-page-today')).toBeVisible();
  await expect(page.locator('#team-status-page-holidays')).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await context.close();
});
