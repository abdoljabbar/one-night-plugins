const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('driving a post and handing it off keeps six locked status buttons', async ({ browser }) => {
  const maya = await login(browser, 'maya');
  await maya.page.goto('/wp-admin/index.php');
  const created = await maya.page.evaluate(async () => {
    const statusUrl = window.teamStatusSettings.statusUrl;
    const postsUrl = statusUrl.replace('team-status/v1/status', 'wp/v2/posts');
    const res = await fetch(postsUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': window.teamStatusSettings.nonce,
      },
      body: JSON.stringify({ title: 'Editorial brief', status: 'publish' }),
    });
    const text = await res.text();
    try {
      return JSON.parse(text);
    } catch (err) {
      throw new Error('create post failed: ' + res.status + ' ' + text.slice(0, 180));
    }
  });
  expect(created.id).toBeGreaterThan(0);

  await maya.page.goto('/wp-admin/index.php');
  await maya.page.click('#wp-admin-bar-team-status > a');
  await expect(maya.page.locator('#team-status-drive')).toBeVisible();
  await expect(maya.page.locator('#team-status-inbox')).toBeVisible();
  await expect(maya.page.locator('#team-status-drive option[value="' + String(created.id) + '"]')).toHaveCount(1);

  const pendingDrive = maya.page.waitForResponse((res) => res.url().includes('/drive') && res.request().method() === 'POST');
  await maya.page.selectOption('#team-status-drive', String(created.id));
  const driveRes = await pendingDrive;
  const driveBody = await driveRes.json();
  expect(driveRes.ok(), JSON.stringify(driveBody)).toBeTruthy();

  const me = await maya.page.evaluate(() => String(window.teamStatusSettings.currentId));
  await expect(maya.page.locator('.ts-card[data-team-user="' + me + '"] .ts-card-drive').first()).toHaveText(/Driving Editorial brief/i);
  await expect(maya.page.locator('#team-status-hub-drive [data-team-user="' + me + '"]')).toBeVisible();
  await expect(maya.page.locator('[data-team-status]')).toHaveCount(6);
  await expect(maya.page.locator('#team-status-sort')).toHaveCount(0);
  await expect(maya.page.locator('#team-status-pane-team')).toBeVisible();

  const jabbarValue = await maya.page.locator('#team-status-drive-to option').evaluateAll((opts) => {
    const hit = opts.find((opt) => /jabbar/i.test((opt.textContent || '').replace(/\s+/g, ' ')));
    return hit ? String(hit.value || '') : '';
  });
  expect(jabbarValue).not.toBe('');
  await maya.page.selectOption('#team-status-drive-to', jabbarValue);
  await maya.page.fill('#team-status-drive-note', 'Finish the deck');
  const pendingHandoff = maya.page.waitForResponse((res) => res.url().includes('/handoff') && res.request().method() === 'POST');
  await maya.page.click('#team-status-drive-send');
  const handoffRes = await pendingHandoff;
  const handoffBody = await handoffRes.json();
  expect(handoffRes.ok(), JSON.stringify(handoffBody)).toBeTruthy();
  await expect(maya.page.locator('.ts-card[data-team-user="' + me + '"] .ts-card-drive').first()).toBeHidden();

  const jabbar = await login(browser, 'jabbar');
  await jabbar.page.goto('/wp-admin/index.php');
  await jabbar.page.click('#wp-admin-bar-team-status > a');
  await expect(jabbar.page.locator('#team-status-inbox')).toBeVisible();
  await expect(jabbar.page.locator('#team-status-inbox .ts-inbox-title')).toHaveText(/Editorial brief/i);
  await expect(jabbar.page.locator('#team-status-inbox .ts-inbox-note')).toHaveText(/Finish the deck/i);
  const pendingTake = jabbar.page.waitForResponse((res) => res.url().includes('/inbox') && res.request().method() === 'POST');
  await jabbar.page.click('#team-status-inbox-take');
  const takeRes = await pendingTake;
  const takeBody = await takeRes.json();
  expect(takeRes.ok(), JSON.stringify(takeBody)).toBeTruthy();
  const jabbarId = await jabbar.page.evaluate(() => String(window.teamStatusSettings.currentId));
  await expect(jabbar.page.locator('.ts-card[data-team-user="' + jabbarId + '"] .ts-card-drive').first()).toHaveText(/Driving Editorial brief/i);
  await expect(jabbar.page.locator('#team-status-hub-drive [data-team-user="' + jabbarId + '"]')).toBeVisible();
  await expect(jabbar.page.locator('[data-team-status]')).toHaveCount(6);
  await expect(jabbar.page.locator('#team-status-sort')).toHaveCount(0);
  await expect(jabbar.page.locator('#team-status-pane-team')).toBeVisible();
  await jabbar.page.goto('/wp-admin/users.php?page=team-status');
  await expect(jabbar.page.locator('#team-status-page-drive [data-team-user="' + jabbarId + '"]')).toBeVisible();

  await jabbar.page.goto('/wp-admin/index.php');
  await jabbar.page.evaluate(async () => {
    const settings = window.teamStatusSettings;
    if (!settings || !settings.driveUrl) {
      return;
    }
    await fetch(settings.driveUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': settings.nonce,
      },
      body: JSON.stringify({ post: 0 }),
    });
    if (!settings.inboxUrl) {
      return;
    }
    await fetch(settings.inboxUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': settings.nonce,
      },
      body: JSON.stringify({ on: false }),
    });
  });
  await maya.page.evaluate(async () => {
    const settings = window.teamStatusSettings;
    if (!settings || !settings.driveUrl) {
      return;
    }
    await fetch(settings.driveUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': settings.nonce,
      },
      body: JSON.stringify({ post: 0 }),
    });
  });
  await jabbar.context.close();
  await maya.context.close();
});
