const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

async function clearHolidays(page) {
  await page.evaluate(async () => {
    const settings = window.teamStatusSettings;
    if (!settings || !settings.holidaysUrl) {
      return;
    }
    const days = Array.isArray(settings.holidays) ? settings.holidays.slice() : [];
    for (const day of days) {
      await fetch(settings.holidaysUrl + '?day=' + encodeURIComponent(day), {
        method: 'DELETE',
        credentials: 'same-origin',
        headers: { 'X-WP-Nonce': settings.nonce },
      });
    }
  });
}

test('team holidays mark the week board without adding locked buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await clearHolidays(page);
  const picked = await page.evaluate(() => {
    const settings = window.teamStatusSettings || {};
    const days = Array.isArray(settings.weekDays) ? settings.weekDays : [];
    const today = settings.siteToday || '';
    return days.find((day) => day !== today) || days[0] || '';
  });
  expect(picked).toMatch(/^\d{4}-\d{2}-\d{2}$/);
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await page.click('#team-status-tab-week');
  await expect(page.locator('#team-status-hub-holidays')).toBeVisible();
  await page.fill('#team-status-hub-holiday-day', picked);
  const pending = page.waitForResponse((res) => res.url().includes('/holidays') && res.request().method() === 'POST');
  await page.click('#team-status-hub-holiday-add');
  const res = await pending;
  expect(res.ok()).toBeTruthy();
  await expect(page.locator('#team-status-hub-holidays .ts-holiday-chip[data-ts-day="' + picked + '"]')).toBeVisible();
  await expect(page.locator('#team-status-hub-week .ts-week-day[data-ts-day="' + picked + '"]')).toHaveClass(/is-holiday/);
  await expect(page.locator('#team-status-hub-week .ts-week-day[data-ts-day="' + picked + '"] .ts-week-holiday')).toBeVisible();
  await expect(page.locator('#team-status-hub-month .ts-month-day[data-ts-day="' + picked + '"]')).toHaveClass(/is-holiday/);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-pane-team')).toHaveCount(1);
  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-page-holidays .ts-holiday-chip[data-ts-day="' + picked + '"]')).toBeVisible();
  await expect(page.locator('#team-status-week .ts-week-day[data-ts-day="' + picked + '"]')).toHaveClass(/is-holiday/);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);

  await page.goto('/wp-admin/index.php');
  await page.evaluate(async (day) => {
    const settings = window.teamStatusSettings;
    if (settings && settings.holidaysUrl && day) {
      await fetch(settings.holidaysUrl + '?day=' + encodeURIComponent(day), {
        method: 'DELETE',
        credentials: 'same-origin',
        headers: { 'X-WP-Nonce': settings.nonce },
      });
    }
  }, picked);
  await context.close();
});
