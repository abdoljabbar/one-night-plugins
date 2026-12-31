const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('each card has a last-seen slot and online cards hide it', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  const cards = page.locator('#team_status_widget .ts-card');
  await expect(cards.first().locator('.ts-card-seen')).toHaveCount(1);
  const online = page.locator('#team_status_widget .ts-card[data-online="1"] .ts-card-seen');
  if (await online.count()) {
    await expect(online.first()).toBeHidden();
  }
  const offline = page.locator('#team_status_widget .ts-card[data-online="0"] .ts-card-seen');
  if (await offline.count()) {
    await expect(offline.first()).toContainText(/Last seen/);
  }
  await context.close();
});

test('the users column shows last seen without replacing the stored status', async ({ browser }) => {
  const maya = await login(browser, 'maya');
  await maya.page.goto('/wp-admin/index.php');
  await maya.page.goto(await maya.page.locator('#wp-admin-bar-logout a').getAttribute('href'));
  await maya.page.waitForURL(/wp-login/, { timeout: 20000 });
  await maya.context.close();

  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/users.php');
  const row = page.locator('tr', { hasText: 'maya@example.test' });
  const pill = row.locator('.column-team_status .ts-user-pill');
  await expect(pill.locator('.team-status-label')).not.toBeEmpty();
  await expect(pill.locator('.team-status-label')).not.toHaveText(/offline/i);
  await expect(row.locator('.column-team_status .ts-user-seen')).toBeVisible();
  await expect(row.locator('.column-team_status .ts-user-seen')).toContainText(/Last seen/);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await context.close();
});
