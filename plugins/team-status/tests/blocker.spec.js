const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('blockers show a badge and a team strip without adding locked buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'maya');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await expect(page.locator('#team-status-pane-team')).toBeVisible();
  await expect(page.locator('#team-status-block')).toBeVisible();
  await expect(page.locator('#team-status-hub-blocks')).toBeVisible();
  while (await page.locator('#team-status-blocks [data-ts-block-drop]').count()) {
    const pendingDrop = page.waitForResponse((res) => res.url().includes('/block') && res.request().method() === 'POST');
    await page.locator('#team-status-blocks [data-ts-block-drop]').first().click();
    await pendingDrop;
  }
  await page.fill('#team-status-block', 'Waiting on review');
  const pending = page.waitForResponse((res) => res.url().includes('/block') && res.request().method() === 'POST');
  await page.click('#team-status-block-add');
  const res = await pending;
  const body = await res.json();
  expect(res.ok(), JSON.stringify(body)).toBeTruthy();
  const me = await page.evaluate(() => String(window.teamStatusSettings.currentId));
  await expect(page.locator('.ts-card[data-team-user="' + me + '"] .ts-block-badge').first()).toHaveText(/Blocked/i);
  await expect(page.locator('.ts-card[data-team-user="' + me + '"] .ts-card-block').first()).toHaveText(/Waiting on review/i);
  await expect(page.locator('#team-status-hub-blocks [data-team-user="' + me + '"]')).toBeVisible();
  await expect(page.locator('#team-status-blocks [data-ts-block="Waiting on review"]')).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await context.close();

  const jabbar = await login(browser, 'jabbar');
  await jabbar.page.goto('/wp-admin/users.php');
  const pill = jabbar.page.locator('tr', { hasText: 'maya@example.test' }).locator('.column-team_status .ts-user-pill');
  await expect(pill.locator('.ts-block-badge')).toBeVisible();
  await expect(pill.locator('.team-status-label')).not.toBeEmpty();
  await jabbar.page.goto('/wp-admin/users.php?page=team-status');
  await expect(jabbar.page.locator('#team-status-page-blocks [data-team-user="' + me + '"]')).toBeVisible();
  await expect(jabbar.page.locator('[data-team-status]')).toHaveCount(6);
  await jabbar.context.close();
});
