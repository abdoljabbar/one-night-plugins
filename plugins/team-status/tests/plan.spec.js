const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('scheduling a status keeps six locked buttons and the live status', async ({ browser }) => {
  const { page, context } = await login(browser, 'maya');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await page.click('[data-team-status="lunch"]');
  await page.locator('details.ts-schedule').evaluate((el) => {
    el.open = true;
  });
  const when = await page.evaluate(() => {
    const d = new Date(Date.now() + 3600 * 1000);
    const pad = (n) => String(n).padStart(2, '0');
    return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
  });
  await page.fill('#team-status-plan-at', when);
  await page.click('#team-status-plan-save');
  await expect(page.locator('#team-status-message')).toContainText(/scheduled/i);
  await expect(page.locator('#team-status-plan-summary')).toBeVisible();
  await expect(page.locator('#team-status-plan-summary')).toContainText(/Lunch/i);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-save')).toHaveCount(1);
  await page.click('#team-status-plan-clear');
  await expect(page.locator('#team-status-message')).toContainText(/cancelled/i);
  await expect(page.locator('#team-status-plan-summary')).toBeHidden();
  await context.close();
});
