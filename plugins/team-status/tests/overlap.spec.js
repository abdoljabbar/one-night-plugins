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

test('shared hours show the overlapping window without adding locked buttons', async ({ browser }) => {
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
  const strip = page.locator('#team-status-hub-overlap');
  await expect(strip.locator('.ts-overlap-range')).toHaveText(/12:00/);
  await expect(strip.locator('.ts-overlap-range')).toHaveText(/17:00/);
  await expect(strip.locator('.ts-overlap-band')).toBeVisible();
  const me = await page.evaluate(() => String(window.teamStatusSettings.currentId));
  await expect(strip.locator('[data-team-user="' + me + '"]')).toBeVisible();
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-pane-team')).toBeVisible();
  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-page-overlap .ts-overlap-range')).toHaveText(/12:00/);
  await expect(page.locator('#team-status-page-overlap [data-team-user="' + me + '"]')).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await context.close();
});
