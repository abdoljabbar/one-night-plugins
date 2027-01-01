const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('skills filter the roster without adding locked buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await expect(page.locator('#team-status-pane-team')).toBeVisible();
  await expect(page.locator('#team-status-skills')).toBeVisible();
  await expect(page.locator('#team-status-hub-skills')).toBeVisible();
  const pending = page.waitForResponse((res) => res.url().includes('/skill') && res.request().method() === 'POST');
  await page.click('#team-status-skills [data-ts-skill="php"]');
  const res = await pending;
  const body = await res.json();
  expect(res.ok(), JSON.stringify(body)).toBeTruthy();
  const me = await page.evaluate(() => String(window.teamStatusSettings.currentId));
  await expect(page.locator('#team-status-skills [data-ts-skill="php"]')).toHaveAttribute('aria-pressed', 'true');
  await expect(page.locator('.ts-card[data-team-user="' + me + '"] .ts-skill-badge').first()).toHaveText(/PHP/i);
  await expect(page.locator('.ts-card[data-team-user="' + me + '"]').first()).toHaveAttribute('data-ts-skills', /(?:^|\s)php(?:\s|$)/);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await page.locator('#team-status-hub-skills [data-ts-skill-chip="php"]').click();
  await expect(page.locator('#team-status-hub-skills [data-ts-skill-chip="php"]')).toHaveAttribute('aria-pressed', 'true');
  const visible = page.locator('#team-status-panel .ts-panel-list .ts-card:not([hidden])');
  const count = await visible.count();
  expect(count).toBeGreaterThan(0);
  for (let i = 0; i < count; i += 1) {
    await expect(visible.nth(i)).toHaveAttribute('data-ts-skills', /(?:^|\s)php(?:\s|$)/);
  }
  await page.goto('/wp-admin/users.php');
  await expect(page.locator('.ts-user-pill[data-team-user="' + me + '"] .ts-skill-badge')).toHaveText(/PHP/i);
  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-page-skills')).toBeVisible();
  await page.locator('#team-status-page-skills [data-ts-skill-chip="php"]').click();
  const pageCards = page.locator('#team-status-grid .ts-card:not([hidden])');
  const pageCount = await pageCards.count();
  expect(pageCount).toBeGreaterThan(0);
  for (let i = 0; i < pageCount; i += 1) {
    await expect(pageCards.nth(i)).toHaveAttribute('data-ts-skills', /(?:^|\s)php(?:\s|$)/);
  }
  await expect(page.locator('#team-status-panel [data-team-status]')).toHaveCount(6);
  await context.close();
});
