const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('a saved routine reapplies status duration and DND without adding locked buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-routines')).toBeVisible();
  await page.click('[data-team-status="lunch"]');
  await page.selectOption('#team-status-minutes', '120');
  await page.check('#team-status-dnd');
  await page.click('#team-status-save');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  const savePending = page.waitForResponse((res) => res.url().includes('/routine-save') && res.request().method() === 'POST');
  await page.click('#team-status-routines [data-ts-routine-save="0"]');
  const saved = await savePending;
  expect(saved.ok()).toBeTruthy();
  await expect(page.locator('#team-status-routines [data-ts-routine="0"]')).toBeVisible();
  await page.click('[data-team-status="around"]');
  await page.uncheck('#team-status-dnd');
  await page.selectOption('#team-status-minutes', '0');
  await page.click('#team-status-save');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  const applyPending = page.waitForResponse((res) => {
    return res.url().includes('/routine') && !res.url().includes('routine-save') && res.request().method() === 'POST';
  });
  await page.click('#team-status-routines [data-ts-routine="0"]');
  const applied = await applyPending;
  const body = await applied.json();
  expect(applied.ok(), JSON.stringify(body)).toBeTruthy();
  await expect(page.locator('[data-team-status="lunch"]')).toHaveAttribute('aria-pressed', 'true');
  await expect(page.locator('#team-status-dnd')).toBeChecked();
  await expect(page.locator('#team-status-minutes')).toHaveValue('120');
  await expect(page.locator('#team-status-message')).toContainText(/routine/i);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-pane-team')).toBeVisible();
  await context.close();
});
