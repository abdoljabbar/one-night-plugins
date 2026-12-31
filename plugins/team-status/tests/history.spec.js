const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('saving a new status lists the previous one under Recent', async ({ browser }) => {
  const { page, context } = await login(browser, 'maya');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await page.click('[data-team-status="focus"]');
  await page.fill('#team-status-note', 'Deep work');
  await page.click('#team-status-save');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  await page.click('[data-team-status="shipping"]');
  await page.fill('#team-status-note', 'v1 tonight');
  await page.click('#team-status-save');
  await expect(page.locator('#team-status-history [data-ts-history-key="focus"]')).toBeVisible();
  await expect(page.locator('#team-status-history [data-ts-history-key="focus"]')).toContainText('Deep work');
  await context.close();
});

test('clicking a recent row restores that status', async ({ browser }) => {
  const { page, context } = await login(browser, 'leo');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await page.click('[data-team-status="lunch"]');
  await page.fill('#team-status-note', 'Pizza');
  await page.click('#team-status-save');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  await page.click('[data-team-status="call"]');
  await page.fill('#team-status-note', 'Standup');
  await page.click('#team-status-save');
  const recent = page.locator('#team-status-history [data-ts-history-key="lunch"]');
  await expect(recent).toBeVisible();
  await recent.click();
  await expect(page.locator('#wp-admin-bar-team-status .ts-hub-status')).toContainText('Lunch');
  await expect(page.locator('[data-team-status="lunch"]')).toHaveAttribute('aria-pressed', 'true');
  await context.close();
});
