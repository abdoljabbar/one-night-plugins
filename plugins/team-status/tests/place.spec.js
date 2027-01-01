const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('working from keeps six locked status buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-place')).toBeVisible();
  const pending = page.waitForResponse((res) => res.url().includes('/place') && res.request().method() === 'POST');
  await page.click('#team-status-place [data-ts-place="home"]');
  const res = await pending;
  const body = await res.json();
  expect(res.ok(), JSON.stringify(body)).toBeTruthy();
  const me = await page.evaluate(() => String(window.teamStatusSettings.currentId));
  await expect(page.locator('#team-status-place [data-ts-place="home"]')).toHaveAttribute('aria-pressed', 'true');
  await expect(page.locator('.ts-card[data-team-user="' + me + '"] .ts-place-badge').first()).toHaveText(/Home/i);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-pane-team')).toBeVisible();
  await page.goto('/wp-admin/users.php');
  await expect(page.locator('.ts-user-pill[data-team-user="' + me + '"] .ts-place-badge')).toHaveText(/Home/i);
  await context.close();
});
