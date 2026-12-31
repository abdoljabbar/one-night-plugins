const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('the hub week board shows seven days without adding locked status buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'maya');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await expect(page.locator('#team-status-tab-week')).toBeVisible();
  await page.click('[data-team-status="lunch"]');
  await page.click('#team-status-save');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  await page.click('#team-status-tab-week');
  await expect(page.locator('#team-status-pane-week')).toBeVisible();
  await expect(page.locator('#team-status-hub-week .ts-week-day')).toHaveCount(7);
  await expect(page.locator('#team-status-hub-week .ts-week-dow')).toHaveCount(7);
  await expect(page.locator('#team-status-hub-week .ts-week-num')).toHaveCount(7);
  await expect(page.locator('#team-status-hub-week .ts-week-event').filter({ hasText: /Lunch/i }).first()).toBeVisible();
  const dayBox = await page.locator('#team-status-hub-week .ts-week-day').first().boundingBox();
  expect(dayBox && dayBox.height).toBeGreaterThan(140);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await context.close();
});

test('the team page week board has seven days', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-week')).toBeVisible();
  await expect(page.locator('#team-status-week .ts-week-day')).toHaveCount(7);
  await expect(page.locator('#team-status-hub-week .ts-week-day')).toHaveCount(7);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await context.close();
});
