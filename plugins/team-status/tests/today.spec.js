const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('today briefing lists a scheduled status without adding locked status buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await page.click('[data-team-status="lunch"]');
  await page.locator('details.ts-schedule').evaluate((el) => {
    el.open = true;
  });
  // datetime-local is a wall clock. Compare “still today?” in the site timezone, not the browser’s.
  const when = await page.evaluate(() => {
    const pad = (n) => String(n).padStart(2, '0');
    const settings = window.teamStatusSettings || {};
    const tz = settings.siteTz;
    const nowMs = Date.now() + 60 * 1000;

    function stampAt(ms) {
      try {
        const map = {};
        new Intl.DateTimeFormat('en-CA', {
          timeZone: tz || undefined,
          year: 'numeric',
          month: '2-digit',
          day: '2-digit',
          hour: '2-digit',
          minute: '2-digit',
          hour12: false
        }).formatToParts(new Date(ms)).forEach((part) => {
          map[part.type] = part.value;
        });
        const hour = map.hour === '24' ? '00' : map.hour;
        return map.year + '-' + map.month + '-' + map.day + 'T' + hour + ':' + map.minute;
      } catch (err) {
        const d = new Date(ms);
        return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
      }
    }

    const nowStamp = stampAt(nowMs);
    const siteToday = settings.siteToday || nowStamp.slice(0, 10);
    const tonight = siteToday + 'T23:50';
    if (tonight > nowStamp) {
      return tonight;
    }
    const later = stampAt(nowMs + 5 * 60 * 1000);
    if (later.slice(0, 10) === siteToday) {
      return later;
    }
    return tonight;
  });
  await page.fill('#team-status-plan-at', when);
  const pending = page.waitForResponse((res) => res.url().includes('/plan') && res.request().method() === 'POST');
  await page.click('#team-status-plan-save');
  const res = await pending;
  expect(res.ok()).toBeTruthy();
  await expect(page.locator('#team-status-plan-summary')).toContainText(/Lunch/i);
  await page.click('#team-status-tab-week');
  await expect(page.locator('#team-status-pane-week')).toBeVisible();
  await expect(page.locator('#team-status-hub-today')).toBeVisible();
  await expect(page.locator('#team-status-hub-today .ts-today-online')).toContainText(/online/i);
  await expect(page.locator('#team-status-hub-today .ts-today-plan').filter({ hasText: /Lunch/i }).first()).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-pane-team')).toHaveCount(1);
  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-page-today .ts-today-plan').filter({ hasText: /Lunch/i }).first()).toBeVisible();
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await page.click('#team-status-tab-you');
  const pendingClear = page.waitForResponse((res) => res.url().includes('/plan') && res.request().method() === 'DELETE');
  await page.click('#team-status-plan-clear');
  const clearRes = await pendingClear;
  expect(clearRes.ok()).toBeTruthy();
  await page.click('#team-status-tab-week');
  await expect(page.locator('#team-status-hub-today .ts-today-plan').filter({ hasText: /Lunch/i })).toHaveCount(0);
  await context.close();
});
