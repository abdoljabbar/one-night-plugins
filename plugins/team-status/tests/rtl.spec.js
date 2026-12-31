const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('the hub stays usable in RTL and keeps logical chip padding', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.evaluate(() => {
    document.documentElement.dir = 'rtl';
  });
  const pad = await page.locator('#wpadminbar #wp-admin-bar-team-status .ts-hub').evaluate((el) => {
    const styles = getComputedStyle(el);
    return {
      start: parseFloat(styles.paddingInlineStart),
      end: parseFloat(styles.paddingInlineEnd),
    };
  });
  expect(pad.end).toBeGreaterThan(pad.start);

  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  const box = await page.locator('#team-status-panel').boundingBox();
  expect(box.x).toBeGreaterThanOrEqual(0);
  expect(box.x).toBeLessThan(80);

  await page.fill('#team-status-filter', 'zzzz-no-match');
  await expect(page.locator('#team-status-panel .ts-panel-list .ts-card:not([hidden])')).toHaveCount(0);
  await expect(page.locator('#team-status-panel-empty')).toBeVisible();
  await expect(page.locator('#team-status-panel .ts-panel-list .ts-card').first()).toHaveClass(/ts-you/);
  await context.close();
});
