const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('the team calendar lists out of office without adding locked buttons', async ({ browser }) => {
  const maya = await login(browser, 'maya');
  await maya.page.goto('/wp-admin/index.php');
  await maya.page.evaluate(async () => {
    const settings = window.teamStatusSettings;
    if (!settings || !settings.oooUrl) {
      return;
    }
    const today = settings.siteToday;
    const until = new Date(today + 'T12:00:00Z');
    until.setUTCDate(until.getUTCDate() + 2);
    const to = until.toISOString().slice(0, 10);
    await fetch(settings.oooUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': settings.nonce,
      },
      body: JSON.stringify({ from: today, to: to, note: 'Off-site' }),
    });
  });
  await maya.context.close();

  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await page.click('#team-status-tab-week');
  await expect(page.locator('#team-status-hub-ics')).toBeVisible();
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  const ics = await page.evaluate(async () => {
    const settings = window.teamStatusSettings;
    const response = await fetch(settings.calendarUrl, {
      credentials: 'same-origin',
      headers: { 'X-WP-Nonce': settings.nonce },
    });
    const data = await response.json();
    return data && data.ics ? data.ics : '';
  });
  expect(ics).toMatch(/BEGIN:VCALENDAR/);
  expect(ics).toMatch(/BEGIN:VEVENT/);
  expect(ics).toMatch(/Maya/);
  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-ics')).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);

  await page.goto('/wp-admin/index.php');
  await page.evaluate(async () => {
    const settings = window.teamStatusSettings;
    if (settings && settings.oooUrl) {
      await fetch(settings.oooUrl, {
        method: 'DELETE',
        credentials: 'same-origin',
        headers: { 'X-WP-Nonce': settings.nonce },
      });
    }
  });
  const mayaClear = await login(browser, 'maya');
  await mayaClear.page.goto('/wp-admin/index.php');
  await mayaClear.page.evaluate(async () => {
    const settings = window.teamStatusSettings;
    if (settings && settings.oooUrl) {
      await fetch(settings.oooUrl, {
        method: 'DELETE',
        credentials: 'same-origin',
        headers: { 'X-WP-Nonce': settings.nonce },
      });
    }
  });
  await mayaClear.context.close();
  await context.close();
});
