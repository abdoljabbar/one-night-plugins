const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('a scene applies status duration and DND without adding locked buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-scenes')).toBeVisible();
  const pending = page.waitForResponse((res) => res.url().includes('/scene') && res.request().method() === 'POST');
  await page.click('#team-status-scenes [data-ts-scene="deep"]');
  const res = await pending;
  const body = await res.json();
  expect(res.ok(), JSON.stringify(body)).toBeTruthy();
  await expect(page.locator('#team-status-scenes [data-ts-scene="deep"]')).toHaveAttribute('aria-pressed', 'true');
  await expect(page.locator('[data-ts-preset="deepwork"]')).toHaveAttribute('aria-pressed', 'true');
  await expect(page.locator('#team-status-dnd')).toBeChecked();
  await expect(page.locator('#team-status-minutes')).toHaveValue('120');
  await expect(page.locator('#team-status-message')).toContainText(/scene/i);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-pane-team')).toBeVisible();
  await context.close();
});
