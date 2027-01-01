const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('where we work groups teammates without adding locked buttons', async ({ browser }) => {
  const maya = await login(browser, 'maya');
  await maya.page.goto('/wp-admin/index.php');
  await maya.page.click('#wp-admin-bar-team-status > a');
  const pendingMaya = maya.page.waitForResponse((res) => res.url().includes('/place') && res.request().method() === 'POST');
  await maya.page.click('#team-status-place [data-ts-place="home"]');
  expect((await pendingMaya).ok()).toBeTruthy();
  const mayaId = await maya.page.evaluate(() => String(window.teamStatusSettings.currentId));
  await maya.context.close();

  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  const pending = page.waitForResponse((res) => res.url().includes('/place') && res.request().method() === 'POST');
  await page.click('#team-status-place [data-ts-place="office"]');
  expect((await pending).ok()).toBeTruthy();
  await expect(page.locator('#team-status-pane-team')).toBeVisible();
  await expect(page.locator('#team-status-hub-where')).toBeVisible();
  const me = await page.evaluate(() => String(window.teamStatusSettings.currentId));
  await expect(page.locator('#team-status-hub-where [data-ts-place="home"] [data-team-user="' + mayaId + '"]')).toBeVisible();
  await expect(page.locator('#team-status-hub-where [data-ts-place="office"] [data-team-user="' + me + '"]')).toBeVisible();
  await expect(page.locator('#team-status-hub-where [data-ts-place="home"] .ts-where-count')).toHaveText('1');
  await expect(page.locator('#team-status-hub-where [data-ts-place="office"] .ts-where-count')).toHaveText('1');
  await expect(page.locator('#team-status-hub-where [data-ts-place]')).toHaveCount(4);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);

  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-page-where [data-ts-place="home"] [data-team-user="' + mayaId + '"]')).toBeVisible();
  await expect(page.locator('#team-status-page-where [data-ts-place="office"] [data-team-user="' + me + '"]')).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await context.close();
});
