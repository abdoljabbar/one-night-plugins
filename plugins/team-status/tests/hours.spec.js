const { test, expect } = require('../../../tools/node_modules/@playwright/test');

async function login(browser, user) {
  const context = await browser.newContext();
  const page = await context.newPage();
  await page.goto('/wp-login.php');
  await page.fill('#user_login', user);
  await page.fill('#user_pass', 'vibe');
  await page.click('#wp-submit');
  await page.waitForURL(/wp-admin/);
  return { context, page };
}

test('saving a timezone shows that local time on the card', async ({ browser }) => {
  const { page, context } = await login(browser, 'maya');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await page.locator('.ts-hours > summary').click();
  await page.selectOption('#team-status-tz', 'Asia/Tehran');
  await page.click('#team-status-save');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  const card = page.locator('#team_status_widget .ts-card', { hasText: 'Maya' });
  await expect(card.locator('.ts-card-when')).toHaveAttribute('data-ts-tz', 'Asia/Tehran');
  await expect(card.locator('.ts-card-clock')).toHaveText(/\d{2}:\d{2}/);
  await context.close();
});
