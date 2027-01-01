const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test("today's focus keeps six locked status buttons", async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-standup')).toBeVisible();
  const pending = page.waitForResponse((res) => res.url().includes('/standup') && res.request().method() === 'POST');
  await page.fill('#team-status-standup', 'Ship the hub');
  await page.locator('#team-status-standup').press('Enter');
  const res = await pending;
  const body = await res.json();
  expect(res.ok(), JSON.stringify(body)).toBeTruthy();
  const me = await page.evaluate(() => String(window.teamStatusSettings.currentId));
  await expect(page.locator('.ts-card[data-team-user="' + me + '"] .ts-card-standup').first()).toHaveText(/Ship the hub/i);
  await expect(page.locator('#team-status-hub-standup [data-team-user="' + me + '"]')).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-pane-team')).toBeVisible();
  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-page-standup [data-team-user="' + me + '"]')).toBeVisible();
  await page.goto('/wp-admin/index.php');
  await page.evaluate(async () => {
    const settings = window.teamStatusSettings;
    if (!settings || !settings.standupUrl) {
      return;
    }
    await fetch(settings.standupUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': settings.nonce,
      },
      body: JSON.stringify({ note: '' }),
    });
  });
  await context.close();
});
