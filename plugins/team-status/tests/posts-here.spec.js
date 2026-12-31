const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

async function beat(page) {
  await page.waitForFunction(() => window.wp && window.wp.heartbeat);
  const pending = page.waitForResponse((res) => res.url().includes('admin-ajax.php') && res.request().method() === 'POST');
  await page.evaluate(() => window.wp.heartbeat.connectNow());
  await pending;
}

test('the posts list shows who is on a post without adding locked status buttons', async ({ browser }) => {
  const maya = await login(browser, 'maya');
  const jabbar = await login(browser, 'jabbar');
  await maya.page.goto('/wp-admin/index.php');
  const post = await maya.page.evaluate(async () => {
    const statusUrl = window.teamStatusSettings.statusUrl;
    const postsUrl = statusUrl.replace('team-status/v1/status', 'wp/v2/posts');
    const res = await fetch(postsUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': window.teamStatusSettings.nonce,
      },
      body: JSON.stringify({ title: 'Presence list', status: 'publish' }),
    });
    const text = await res.text();
    try {
      return JSON.parse(text);
    } catch (err) {
      throw new Error('create post failed: ' + res.status + ' ' + text.slice(0, 180));
    }
  });
  expect(post.id).toBeGreaterThan(0);
  await maya.page.goto('/wp-admin/post.php?post=' + post.id + '&action=edit');
  await maya.page.waitForSelector('#wpadminbar');
  await beat(maya.page);

  await jabbar.page.goto('/wp-admin/edit.php');
  const row = jabbar.page.locator('#the-list tr', { hasText: 'Presence list' }).first();
  await expect(row.locator('.ts-post-editors .ts-here-name')).toContainText(/Maya/i);
  await expect(jabbar.page.locator('[data-team-status]')).toHaveCount(6);
  await expect(jabbar.page.locator('#team-status-sort')).toHaveCount(0);

  await maya.context.close();
  await jabbar.context.close();
});
