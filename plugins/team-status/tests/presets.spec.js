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

test('extra presets save without adding locked status buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'maya');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await page.locator('#team-status-panel .ts-more').evaluate((el) => { el.open = true; });
  await page.click('[data-ts-preset="vacation"]');
  await page.fill('#team-status-note', 'Out of office');
  await page.click('#team-status-save');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  await expect(page.locator('#wp-admin-bar-team-status .ts-hub-status')).toContainText('Vacation');
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await context.close();
});

test('a custom emoji and label can be applied', async ({ browser }) => {
  const { page, context } = await login(browser, 'leo');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await page.locator('#team-status-panel .ts-more').evaluate((el) => { el.open = true; });
  await page.locator('#team-status-custom-emoji').scrollIntoViewIfNeeded();
  await page.fill('#team-status-custom-emoji', '🎸');
  await page.fill('#team-status-custom-label', 'Gig night');
  await page.click('#team-status-custom-apply');
  await page.click('#team-status-save');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  await expect(page.locator('#wp-admin-bar-team-status .ts-hub-status')).toContainText('Gig night');
  await context.close();
});
