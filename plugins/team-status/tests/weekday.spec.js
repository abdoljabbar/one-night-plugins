const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('a day off stays off the week board without adding locked buttons', async ({ browser }) => {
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
  const sat = await page.evaluate(() => {
    const cols = document.querySelectorAll('#team-status-hub-week .ts-week-day');
    for (let i = 0; i < cols.length; i += 1) {
      const key = cols[i].getAttribute('data-ts-day') || '';
      const parts = key.split('-');
      if (parts.length !== 3) {
        continue;
      }
      const w = new Date(Date.UTC(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]), 12, 0, 0)).getUTCDay();
      if (w === 6) {
        return key;
      }
    }
    return '';
  });
  expect(sat).not.toBe('');
  await expect(
    page.locator('#team-status-hub-week .ts-week-day[data-ts-day="' + sat + '"] .ts-week-hours').filter({ hasText: /Jabbar/i })
  ).toHaveCount(0);
  const mon = page.locator('#team-status-hub-week .ts-week-hours').filter({ hasText: /Jabbar/i }).first();
  await expect(mon.locator('.ts-week-hours-range')).toHaveText(/09:00/);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-pane-team')).toHaveCount(1);

  await page.click('#team-status-tab-you');
  await page.locator('details.ts-hours').evaluate((el) => {
    el.open = true;
  });
  await page.check('#team-status-day-on-6');
  await page.click('#team-status-save');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  await context.close();
});
