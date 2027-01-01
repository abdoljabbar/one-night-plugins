const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('quiet after hours shows a badge without adding locked buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'maya');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-quiet')).toBeVisible();
  await page.locator('.ts-hours').evaluate((el) => {
    el.open = true;
  });
  await page.selectOption('#team-status-tz', 'UTC');
  const window = await page.evaluate(() => {
    const now = new Date();
    const utcMins = now.getUTCHours() * 60 + now.getUTCMinutes();
    const fromM = (utcMins + 180) % 1440;
    const toM = (utcMins + 240) % 1440;
    const pad = (n) => String(n).padStart(2, '0');
    return {
      from: pad(Math.floor(fromM / 60)) + ':' + pad(fromM % 60),
      to: pad(Math.floor(toM / 60)) + ':' + pad(toM % 60)
    };
  });
  await page.fill('#team-status-work-from', window.from);
  await page.fill('#team-status-work-to', window.to);
  await page.click('#team-status-save');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  await page.check('#team-status-quiet');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  const me = page.locator('#team_status_widget .ts-card', { hasText: 'Maya' });
  await expect(me.locator('.ts-quiet-badge')).toBeVisible();
  await expect(page.locator('#wp-admin-bar-team-status .ts-hub')).toHaveClass(/ts-hub-quiet/);
  await expect(page.locator('#team-status-pane-team')).toBeVisible();
  await expect(page.locator('#team-status-sort')).toHaveCount(0);

  const jabbar = await login(browser, 'jabbar');
  await jabbar.page.goto('/wp-admin/users.php');
  const pill = jabbar.page.locator('tr', { hasText: 'maya@example.test' }).locator('.column-team_status .ts-user-pill');
  await expect(pill.locator('.ts-quiet-badge')).toBeVisible();
  await expect(pill.locator('.team-status-label')).not.toBeEmpty();
  await expect(pill.locator('.team-status-label')).not.toHaveText(/offline/i);
  await jabbar.context.close();

  await page.uncheck('#team-status-quiet');
  await page.locator('.ts-hours').evaluate((el) => {
    el.open = true;
  });
  await page.selectOption('#team-status-tz', '');
  await page.fill('#team-status-work-from', '');
  await page.fill('#team-status-work-to', '');
  await page.click('#team-status-save');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  await context.close();
});
