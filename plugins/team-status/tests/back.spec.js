const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('a timed status shows when someone is back without adding locked buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.evaluate(async () => {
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
        status: 'lunch',
        minutes: 120,
        tz: '',
        work_from: '',
        work_to: '',
      }),
    });
  });
  await page.reload({ waitUntil: 'domcontentloaded' });
  await page.click('#wp-admin-bar-team-status > a');
  const me = await page.evaluate(() => String(window.teamStatusSettings.currentId));
  await expect(page.locator('#team_status_widget .ts-card[data-team-user="' + me + '"] .ts-card-back')).toContainText(/Back at/i);
  await expect(page.locator('#team-status-hub-back [data-team-user="' + me + '"]')).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-pane-team')).toBeVisible();
  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-page-back [data-team-user="' + me + '"]')).toBeVisible();
  await context.close();
});
