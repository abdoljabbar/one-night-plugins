const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('who is in this week marks days off without adding locked buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await page.locator('details.ts-hours').evaluate((el) => {
    el.open = true;
  });
  await page.fill('#team-status-work-from', '09:00');
  await page.fill('#team-status-work-to', '17:00');
  await page.uncheck('#team-status-day-on-6');
  await page.click('#team-status-save');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  await page.click('#team-status-tab-week');
  await expect(page.locator('#team-status-pane-week')).toBeVisible();
  await expect(page.locator('#team-status-hub-avail')).toBeVisible();
  const days = await page.evaluate(() => {
    const cols = document.querySelectorAll('#team-status-hub-avail .ts-avail-dow[data-ts-day]');
    let sat = '';
    let mon = '';
    cols.forEach((col) => {
      const key = col.getAttribute('data-ts-day') || '';
      const parts = key.split('-');
      if (parts.length !== 3) {
        return;
      }
      const w = new Date(Date.UTC(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]), 12, 0, 0)).getUTCDay();
      if (w === 6) {
        sat = key;
      }
      if (w === 1) {
        mon = key;
      }
    });
    return { sat: sat, mon: mon, me: String(window.teamStatusSettings.currentId || '') };
  });
  expect(days.sat).toMatch(/^\d{4}-\d{2}-\d{2}$/);
  expect(days.mon).toMatch(/^\d{4}-\d{2}-\d{2}$/);
  const offCell = page.locator('#team-status-hub-avail .ts-avail-cell[data-team-user="' + days.me + '"][data-ts-day="' + days.sat + '"]');
  const workCell = page.locator('#team-status-hub-avail .ts-avail-cell[data-team-user="' + days.me + '"][data-ts-day="' + days.mon + '"]');
  await expect(offCell).toHaveClass(/is-off/);
  await expect(workCell).toHaveClass(/is-work/);
  await expect(workCell.locator('.ts-avail-kind')).toHaveText(/09:00/);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-pane-team')).toHaveCount(1);
  await expect(page.locator('#team-status-grid .ts-avail-cell')).toHaveCount(0);

  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-page-avail .ts-avail-cell[data-team-user="' + days.me + '"][data-ts-day="' + days.sat + '"]')).toHaveClass(/is-off/);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);

  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await page.click('#team-status-tab-you');
  await page.locator('details.ts-hours').evaluate((el) => {
    el.open = true;
  });
  await page.check('#team-status-day-on-6');
  await page.click('#team-status-save');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  await context.close();
});
