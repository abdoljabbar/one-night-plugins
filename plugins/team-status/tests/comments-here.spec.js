const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

async function beat(page) {
  await page.waitForFunction(() => window.wp && window.wp.heartbeat);
  const pending = page.waitForResponse((res) => res.url().includes('admin-ajax.php') && res.request().method() === 'POST');
  await page.evaluate(() => window.wp.heartbeat.connectNow());
  await pending;
}

test('the comments list shows who is on the parent post without adding locked status buttons', async ({ browser }) => {
  const maya = await login(browser, 'maya');
  const jabbar = await login(browser, 'jabbar');
  await maya.page.goto('/wp-admin/index.php');
  const created = await maya.page.evaluate(async () => {
    const statusUrl = window.teamStatusSettings.statusUrl;
    const postsUrl = statusUrl.replace('team-status/v1/status', 'wp/v2/posts');
    const commentsUrl = statusUrl.replace('team-status/v1/status', 'wp/v2/comments');
    const headers = {
      'Content-Type': 'application/json',
      'X-WP-Nonce': window.teamStatusSettings.nonce,
    };
    const postRes = await fetch(postsUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: headers,
      body: JSON.stringify({ title: 'Presence comment', status: 'publish' }),
    });
    const postText = await postRes.text();
    let post;
    try {
      post = JSON.parse(postText);
    } catch (err) {
      throw new Error('create post failed: ' + postRes.status + ' ' + postText.slice(0, 180));
    }
    const commentRes = await fetch(commentsUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: headers,
      body: JSON.stringify({ post: post.id, content: 'Presence list comment' }),
    });
    const commentText = await commentRes.text();
    let comment;
    try {
      comment = JSON.parse(commentText);
    } catch (err) {
      throw new Error('create comment failed: ' + commentRes.status + ' ' + commentText.slice(0, 180));
    }
    return { post: post, comment: comment };
  });
  expect(created.post.id).toBeGreaterThan(0);
  expect(created.comment.id).toBeGreaterThan(0);
  await maya.page.goto('/wp-admin/post.php?post=' + created.post.id + '&action=edit');
  await maya.page.waitForSelector('#wpadminbar');
  await beat(maya.page);

  await jabbar.page.goto('/wp-admin/edit-comments.php');
  const row = jabbar.page.locator('#the-comment-list tr', { hasText: 'Presence list comment' }).first();
  await expect(row.locator('.ts-comment-editors .ts-here-name')).toContainText(/Maya/i);
  await expect(jabbar.page.locator('[data-team-status]')).toHaveCount(6);
  await expect(jabbar.page.locator('#team-status-sort')).toHaveCount(0);

  await maya.context.close();
  await jabbar.context.close();
});
