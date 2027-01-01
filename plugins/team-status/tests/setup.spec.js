const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('first-run setup walks through status hours and place without hiding locked buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.evaluate(async () => {
    const settings = window.teamStatusSettings;
    if (!settings) {
      return;
    }
    const headers = {
      'Content-Type': 'application/json',
      'X-WP-Nonce': settings.nonce,
    };
    if (settings.placeUrl) {
      await fetch(settings.placeUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: headers,
        body: JSON.stringify({ place: '' }),
      });
    }
    if (settings.statusUrl) {
      await fetch(settings.statusUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: headers,
        body: JSON.stringify({
          status: 'around',
          note: '',
          minutes: 0,
          tz: '',
          work_from: '',
          work_to: '',
        }),
      });
    }
    if (settings.setupUrl) {
      await fetch(settings.setupUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: headers,
        body: JSON.stringify({ on: false }),
      });
    }
  });
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-setup')).toBeVisible();
  await expect(page.locator('#team-status-setup-status')).toBeVisible();
  await expect(page.locator('#team-status-setup-hours')).toBeVisible();
  await expect(page.locator('#team-status-setup-place')).toBeVisible();
  await expect(page.locator('#team-status-save')).toBeVisible();
  await expect(page.locator('#team-status-covering')).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-pane-team')).toBeVisible();

  await page.click('#team-status-setup-status');
  await page.click('[data-team-status="lunch"]');
  await page.click('#team-status-save');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  await expect(page.locator('[data-ts-setup="status"]')).toHaveClass(/is-done/);

  await page.click('#team-status-setup-hours');
  await expect(page.locator('#team-status-tz')).toBeVisible();
  await page.selectOption('#team-status-tz', 'UTC');
  await page.fill('#team-status-work-from', '09:00');
  await page.fill('#team-status-work-to', '17:00');
  await page.click('#team-status-save');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  await expect(page.locator('[data-ts-setup="hours"]')).toHaveClass(/is-done/);

  await page.click('#team-status-setup-place');
  const pendingPlace = page.waitForResponse((res) => res.url().includes('/place') && res.request().method() === 'POST');
  await page.click('#team-status-place [data-ts-place="home"]');
  const placeRes = await pendingPlace;
  expect(placeRes.ok()).toBeTruthy();
  await expect(page.locator('[data-ts-setup="place"]')).toHaveClass(/is-done/);
  await expect(page.locator('#team-status-setup-done')).toBeVisible();
  await expect(page.locator('#team-status-setup-skip')).toBeHidden();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-pane-team')).toBeVisible();
  await context.close();
});
