const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('a scheduled status lands on the week board without adding locked status buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await page.click('[data-team-status="lunch"]');
  await page.locator('details.ts-schedule').evaluate((el) => {
    el.open = true;
  });
  const when = await page.evaluate(() => {
    const days = (window.teamStatusSettings && window.teamStatusSettings.weekDays) || [];
    const pad = (n) => String(n).padStart(2, '0');
    const now = Date.now() + 60 * 1000;
    for (let i = 0; i < days.length; i++) {
      const candidate = days[i] + 'T23:50';
      if (new Date(candidate).getTime() > now) {
        return candidate;
      }
    }
    const d = new Date(now + 3600 * 1000);
    return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
  });
  await page.fill('#team-status-plan-at', when);
  const pending = page.waitForResponse((res) => res.url().includes('/plan') && res.request().method() === 'POST');
  await page.click('#team-status-plan-save');
  const res = await pending;
  expect(res.ok()).toBeTruthy();
  await expect(page.locator('#team-status-plan-summary')).toContainText(/Lunch/i);
  await page.click('#team-status-tab-week');
  await expect(page.locator('#team-status-pane-week')).toBeVisible();
  await expect(page.locator('#team-status-hub-week .ts-week-plan').filter({ hasText: /Lunch/i }).first()).toBeVisible();
  await expect(page.locator('#team-status-hub-week .ts-plan-badge').first()).toContainText(/Scheduled/i);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-pane-team')).toHaveCount(1);
  await page.click('#team-status-tab-you');
  const pendingClear = page.waitForResponse((res) => res.url().includes('/plan') && res.request().method() === 'DELETE');
  await page.click('#team-status-plan-clear');
  const clearRes = await pendingClear;
  expect(clearRes.ok()).toBeTruthy();
  await page.click('#team-status-tab-week');
  await expect(page.locator('#team-status-hub-week .ts-week-plan').filter({ hasText: /Lunch/i })).toHaveCount(0);
  await context.close();
});
