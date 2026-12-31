const { test, expect } = require('../../../tools/node_modules/@playwright/test');

async function login(browser, user) {
  const context = await browser.newContext();
  const page = await context.newPage();
  await page.goto('/wp-login.php');
  await page.fill('#user_login', user);
  await page.fill('#user_pass', 'vibe');
  await page.click('#wp-submit');
  await page.waitForURL(/wp-admin/);
  return { context, page };
}

async function beat(page) {
  await page.waitForFunction(() => window.wp && window.wp.heartbeat);
  const pending = page.waitForResponse((res) => res.url().includes('admin-ajax.php') && res.request().method() === 'POST');
  await page.evaluate(() => window.wp.heartbeat.connectNow());
  await pending;
}

test('a colleague sees which post someone is editing', async ({ browser }) => {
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
      body: JSON.stringify({ title: 'Who is editing', status: 'draft' }),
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

  await jabbar.page.goto('/wp-admin/index.php');
  await beat(jabbar.page);
  const card = jabbar.page.locator('#team_status_widget .ts-card', { hasText: 'Maya' });
  await expect(card.locator('.ts-card-editing')).toContainText('Who is editing');
  await expect(jabbar.page.locator('[data-team-status]')).toHaveCount(6);

  await maya.context.close();
  await jabbar.context.close();
});
