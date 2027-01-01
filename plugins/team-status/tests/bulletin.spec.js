const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

async function clearBulletin(page) {
  await page.evaluate(async () => {
    const settings = window.teamStatusSettings;
    if (!settings || !settings.bulletinUrl) {
      return;
    }
    await fetch(settings.bulletinUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': settings.nonce
      },
      body: JSON.stringify({ text: '' })
    });
  });
}

test('a team note shows on the roster without adding locked buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await clearBulletin(page);
  await page.reload();
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await expect(page.locator('#team-status-pane-team')).toBeVisible();
  await expect(page.locator('#team-status-bulletin')).toBeVisible();
  await expect(page.locator('#team-status-hub-bulletin')).toBeVisible();
  await page.fill('#team-status-bulletin', 'Ship the beta');
  const pending = page.waitForResponse((res) => res.url().includes('/bulletin') && res.request().method() === 'POST');
  await page.locator('#team-status-bulletin').press('Enter');
  const res = await pending;
  const body = await res.json();
  expect(res.ok(), JSON.stringify(body)).toBeTruthy();
  await expect(page.locator('#team-status-hub-bulletin .ts-bulletin-text')).toHaveText(/Ship the beta/i);
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-page-bulletin .ts-bulletin-text')).toHaveText(/Ship the beta/i);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await context.close();

  const maya = await login(browser, 'maya');
  await maya.page.goto('/wp-admin/index.php');
  await maya.page.click('#wp-admin-bar-team-status > a');
  await expect(maya.page.locator('#team-status-hub-bulletin .ts-bulletin-text')).toHaveText(/Ship the beta/i);
  await maya.page.evaluate(async () => {
    const settings = window.teamStatusSettings;
    if (settings && settings.bulletinUrl) {
      await fetch(settings.bulletinUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-WP-Nonce': settings.nonce
        },
        body: JSON.stringify({ text: '' })
      });
    }
  });
  await maya.context.close();
});
