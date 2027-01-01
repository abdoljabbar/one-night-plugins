const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('squads filter the roster without adding locked buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await expect(page.locator('#team-status-pane-team')).toBeVisible();
  await expect(page.locator('#team-status-squad')).toBeVisible();
  await expect(page.locator('#team-status-hub-squads')).toBeVisible();
  const pending = page.waitForResponse((res) => res.url().includes('/squad') && res.request().method() === 'POST');
  await page.click('#team-status-squad [data-ts-squad="eng"]');
  const res = await pending;
  const body = await res.json();
  expect(res.ok(), JSON.stringify(body)).toBeTruthy();
  const me = await page.evaluate(() => String(window.teamStatusSettings.currentId));
  await expect(page.locator('#team-status-squad [data-ts-squad="eng"]')).toHaveAttribute('aria-pressed', 'true');
  await expect(page.locator('.ts-card[data-team-user="' + me + '"] .ts-squad-badge').first()).toHaveText(/Engineering/i);
  await expect(page.locator('.ts-card[data-team-user="' + me + '"]').first()).toHaveAttribute('data-ts-squad', 'eng');
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await page.locator('#team-status-hub-squads [data-ts-squad-chip="eng"]').click();
  await expect(page.locator('#team-status-hub-squads [data-ts-squad-chip="eng"]')).toHaveAttribute('aria-pressed', 'true');
  const visible = page.locator('#team-status-panel .ts-panel-list .ts-card:not([hidden])');
  const count = await visible.count();
  expect(count).toBeGreaterThan(0);
  for (let i = 0; i < count; i += 1) {
    await expect(visible.nth(i)).toHaveAttribute('data-ts-squad', 'eng');
  }
  await page.goto('/wp-admin/users.php');
  await expect(page.locator('.ts-user-pill[data-team-user="' + me + '"] .ts-squad-badge')).toHaveText(/Engineering/i);
  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-page-squads')).toBeVisible();
  await page.locator('#team-status-page-squads [data-ts-squad-chip="eng"]').click();
  const pageCards = page.locator('#team-status-grid .ts-card:not([hidden])');
  const pageCount = await pageCards.count();
  expect(pageCount).toBeGreaterThan(0);
  for (let i = 0; i < pageCount; i += 1) {
    await expect(pageCards.nth(i)).toHaveAttribute('data-ts-squad', 'eng');
  }
  await expect(page.locator('#team-status-panel [data-team-status]')).toHaveCount(6);
  await context.close();
});
