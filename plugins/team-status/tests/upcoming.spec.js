const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('coming up lists a scheduled status on the Team pane without adding locked buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await page.click('[data-team-status="lunch"]');
  await page.locator('details.ts-schedule').evaluate((el) => {
    el.open = true;
  });
  const when = await page.evaluate(() => {
    const settings = window.teamStatusSettings || {};
    const tz = settings.siteTz;
    const days = settings.weekDays || [];
    const pad = (n) => String(n).padStart(2, '0');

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

    const later = stampAt(Date.now() + 60 * 60 * 1000);
    if (days.indexOf(later.slice(0, 10)) !== -1) {
      return later;
    }
    for (let i = 0; i < days.length; i++) {
      const candidate = days[i] + 'T23:50';
      if (candidate > stampAt(Date.now())) {
        return candidate;
      }
    }
    return later;
  });
  await page.fill('#team-status-plan-at', when);
  const pending = page.waitForResponse((res) => res.url().includes('/plan') && res.request().method() === 'POST');
  await page.click('#team-status-plan-save');
  const res = await pending;
  expect(res.ok()).toBeTruthy();
  await expect(page.locator('#team-status-plan-summary')).toContainText(/Lunch/i);
  await expect(page.locator('#team-status-hub-next')).toBeVisible();
  await expect(page.locator('#team-status-hub-next .ts-upcoming-row').filter({ hasText: /Lunch/i }).first()).toBeVisible();
  await expect(page.locator('#team-status-hub-next .ts-upcoming-empty')).toBeHidden();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-pane-team')).toHaveCount(1);
  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-page-next .ts-upcoming-row').filter({ hasText: /Lunch/i }).first()).toBeVisible();
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await page.click('#team-status-tab-you');
  const pendingClear = page.waitForResponse((res) => res.url().includes('/plan') && res.request().method() === 'DELETE');
  await page.click('#team-status-plan-clear');
  const clearRes = await pendingClear;
  expect(clearRes.ok()).toBeTruthy();
  await expect(page.locator('#team-status-hub-next .ts-upcoming-row').filter({ hasText: /Lunch/i })).toHaveCount(0);
  await expect(page.locator('#team-status-hub-next .ts-upcoming-empty')).toBeVisible();
  await context.close();
});
