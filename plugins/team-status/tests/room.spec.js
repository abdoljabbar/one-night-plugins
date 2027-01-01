const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

async function clearRooms(page) {
  await page.evaluate(async () => {
    const settings = window.teamStatusSettings;
    if (!settings || !settings.roomUrl) {
      return;
    }
    await fetch(settings.roomUrl, {
      method: 'DELETE',
      credentials: 'same-origin',
      headers: { 'X-WP-Nonce': settings.nonce },
    });
  });
}

test('focus rooms mark the team without adding locked buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await clearRooms(page);
  await page.reload();
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await expect(page.locator('#team-status-pane-team')).toBeVisible();
  await expect(page.locator('#team-status-room')).toBeVisible();
  await expect(page.locator('#team-status-hub-rooms')).toBeVisible();
  await page.fill('#team-status-room', 'Launch');
  const pending = page.waitForResponse((res) => res.url().includes('/room') && res.request().method() === 'POST');
  await page.click('#team-status-room-join');
  const res = await pending;
  const body = await res.json();
  expect(res.ok(), JSON.stringify(body)).toBeTruthy();
  const me = await page.evaluate(() => String(window.teamStatusSettings.currentId));
  await expect(page.locator('#team-status-panel .ts-card[data-team-user="' + me + '"] .ts-room-badge').first()).toHaveText(/Launch/i);
  await expect(page.locator('#team-status-hub-rooms .ts-room-group[data-ts-room="Launch"] .ts-room-chip[data-team-user="' + me + '"]')).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await page.goto('/wp-admin/users.php');
  const pill = page.locator('.ts-user-pill[data-team-user="' + me + '"]');
  await expect(pill.locator('.ts-room-badge')).toHaveText(/Launch/i);
  await expect(pill.locator('.team-status-label')).not.toBeEmpty();
  await expect(pill.locator('.team-status-label')).not.toHaveText(/offline/i);
  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-page-rooms .ts-room-group[data-ts-room="Launch"]')).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await context.close();

  const maya = await login(browser, 'maya');
  await maya.page.goto('/wp-admin/index.php');
  await maya.page.click('#wp-admin-bar-team-status > a');
  await expect(maya.page.locator('#team-status-hub-rooms .ts-room-group[data-ts-room="Launch"] .ts-room-chip[data-team-user="' + me + '"]')).toBeVisible();
  await maya.page.evaluate(async () => {
    const settings = window.teamStatusSettings;
    if (settings && settings.roomUrl) {
      await fetch(settings.roomUrl, {
        method: 'DELETE',
        credentials: 'same-origin',
        headers: { 'X-WP-Nonce': settings.nonce },
      });
    }
  });
  await maya.context.close();
});
