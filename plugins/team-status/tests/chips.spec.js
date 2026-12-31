const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('hub and Team page chips filter the roster without adding locked buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await expect(page.locator('#team-status-pane-team')).toHaveCount(1);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);

  const chips = page.locator('#team-status-hub-chips');
  await expect(chips).toBeVisible();
  await expect(chips.locator('[data-ts-chip="all"]')).toHaveAttribute('aria-pressed', 'true');
  await expect(chips.locator('[data-team-status]')).toHaveCount(0);

  await page.click('[data-team-status="lunch"]');
  await page.click('#team-status-save');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  await expect(chips.locator('[data-ts-chip="label:Lunch"]')).toBeVisible();
  await chips.locator('[data-ts-chip="label:Lunch"]').click();
  await expect(chips.locator('[data-ts-chip="label:Lunch"]')).toHaveAttribute('aria-pressed', 'true');

  const lunchCards = page.locator('#team-status-panel .ts-panel-list .ts-card:not([hidden])');
  await expect(lunchCards).not.toHaveCount(0);
  const lunchCount = await lunchCards.count();
  for (let i = 0; i < lunchCount; i += 1) {
    await expect(lunchCards.nth(i).locator('.team-status-label')).toHaveText('Lunch');
  }

  await chips.locator('[data-ts-chip="online"]').click();
  const onlineCards = page.locator('#team-status-panel .ts-panel-list .ts-card:not([hidden])');
  const onlineCount = await onlineCards.count();
  expect(onlineCount).toBeGreaterThan(0);
  for (let i = 0; i < onlineCount; i += 1) {
    await expect(onlineCards.nth(i)).toHaveAttribute('data-online', '1');
  }
  await expect(page.locator('[data-team-status]')).toHaveCount(6);

  await page.goto('/wp-admin/users.php?page=team-status');
  const pageChips = page.locator('#team-status-page-chips');
  await expect(pageChips).toBeVisible();
  await expect(page.locator('#team-status-sort')).toHaveCount(1);
  await expect(page.locator('#team-status-grid [data-team-status]')).toHaveCount(0);
  await pageChips.locator('[data-ts-chip="label:Lunch"]').click();
  const pageCards = page.locator('#team-status-grid .ts-card:not([hidden])');
  const pageCount = await pageCards.count();
  expect(pageCount).toBeGreaterThan(0);
  for (let i = 0; i < pageCount; i += 1) {
    await expect(pageCards.nth(i).locator('.team-status-label')).toHaveText('Lunch');
  }
  await expect(page.locator('#team-status-panel [data-team-status]')).toHaveCount(6);
  await context.close();
});
