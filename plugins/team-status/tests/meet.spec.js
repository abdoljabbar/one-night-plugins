const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

async function saveHours(page, from, to) {
  await page.goto('/wp-admin/index.php');
  await page.evaluate(async ({ from, to }) => {
    const settings = window.teamStatusSettings;
    if (!settings || !settings.statusUrl) {
      return;
    }
    if (settings.oooUrl) {
      await fetch(settings.oooUrl, {
        method: 'DELETE',
        credentials: 'same-origin',
        headers: { 'X-WP-Nonce': settings.nonce },
      });
    }
    const days = Array.isArray(settings.holidays) ? settings.holidays.slice() : [];
    for (const day of days) {
      if (settings.holidaysUrl) {
        await fetch(settings.holidaysUrl + '?day=' + encodeURIComponent(day), {
          method: 'DELETE',
          credentials: 'same-origin',
          headers: { 'X-WP-Nonce': settings.nonce },
        });
      }
    }
    await fetch(settings.statusUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': settings.nonce,
      },
      body: JSON.stringify({
        status: 'around',
        dnd: false,
        tz: '',
        work_from: from,
        work_to: to,
      }),
    });
    if (settings.hoursDaysUrl) {
      await fetch(settings.hoursDaysUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-WP-Nonce': settings.nonce,
        },
        body: JSON.stringify({ days: {} }),
      });
    }
  }, { from, to });
}

test('shared hours this week mark each day without adding locked buttons', async ({ browser }) => {
  const maya = await login(browser, 'maya');
  await saveHours(maya.page, '09:00', '17:00');
  await maya.context.close();

  const leo = await login(browser, 'leo');
  await saveHours(leo.page, '', '');
  await leo.context.close();

  const { page, context } = await login(browser, 'jabbar');
  await saveHours(page, '12:00', '20:00');
  await page.reload({ waitUntil: 'domcontentloaded' });
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await page.click('#team-status-tab-week');
  const strip = page.locator('#team-status-hub-meet');
  await expect(strip).toBeVisible();
  await expect(strip.locator('.ts-meet-day')).toHaveCount(7);
  const today = await page.evaluate(() => String(window.teamStatusSettings.siteToday || ''));
  const todayCol = strip.locator('.ts-meet-day[data-ts-day="' + today + '"]');
  await expect(todayCol.locator('.ts-meet-range')).toHaveText(/12:00/);
  await expect(todayCol.locator('.ts-meet-range')).toHaveText(/17:00/);
  await expect(todayCol.locator('.ts-meet-band')).toBeVisible();
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-pane-team')).toHaveCount(1);

  const picked = await page.evaluate(() => {
    const settings = window.teamStatusSettings || {};
    const days = Array.isArray(settings.weekDays) ? settings.weekDays : [];
    const siteToday = settings.siteToday || '';
    return days.find((day) => day !== siteToday) || days[0] || '';
  });
  expect(picked).toMatch(/^\d{4}-\d{2}-\d{2}$/);
  const pending = page.waitForResponse((res) => res.url().includes('/holidays') && res.request().method() === 'POST');
  await page.fill('#team-status-hub-holiday-day', picked);
  await page.click('#team-status-hub-holiday-add');
  expect((await pending).ok()).toBeTruthy();
  await expect(strip.locator('.ts-meet-day[data-ts-day="' + picked + '"] .ts-meet-range')).toBeHidden();
  await expect(todayCol.locator('.ts-meet-range')).toHaveText(/12:00/);

  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-page-meet .ts-meet-day')).toHaveCount(7);
  await expect(page.locator('#team-status-page-meet .ts-meet-day[data-ts-day="' + today + '"] .ts-meet-range')).toHaveText(/12:00/);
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
