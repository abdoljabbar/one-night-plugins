const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('reacting to a teammate keeps six locked status buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  const cheerUrl = await page.evaluate(() => window.teamStatusSettings && window.teamStatusSettings.cheerUrl);
  expect(cheerUrl).toMatch(/cheer/);
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  const card = page.locator('#team-status-panel .ts-card[data-ts-name="Maya"]');
  await expect(card).toBeVisible();
  await card.locator('.ts-cheer-toggle').click();
  await expect(card.locator('[data-ts-cheer="thumb"]')).toBeVisible();
  const pending = page.waitForResponse((res) => res.url().includes('cheer') && res.request().method() === 'POST');
  await card.locator('[data-ts-cheer="thumb"]').click();
  const res = await pending;
  const body = await res.json();
  expect(res.ok(), JSON.stringify(body)).toBeTruthy();
  await expect(card.locator('.ts-cheers .ts-cheer').first()).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await context.close();
});
