const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('the wall fills the screen without adding locked buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-hub-wall')).toBeVisible();
  await expect(page.locator('#team-status-hub-wall')).toHaveAttribute('href', /users\.php\?page=team-status-wall/);
  await expect(page.locator('#team-status-hub-team')).toHaveCount(1);
  await page.click('#team-status-hub-wall');
  await expect(page).toHaveURL(/users\.php\?page=team-status-wall/);
  await expect(page.locator('body')).toHaveClass(/team-status-wall/);
  await expect(page.locator('#team-status-wall')).toBeVisible();
  await expect(page.locator('#team-status-wall-grid .ts-card')).not.toHaveCount(0);
  await expect(page.locator('#team-status-wall-clock')).not.toBeEmpty();
  await expect(page.locator('#team-status-wall [data-team-status]')).toHaveCount(0);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-search')).toHaveCount(0);
  await expect(page.locator('#team-status-grid')).toHaveCount(0);
  await page.click('#team-status-wall-back');
  await expect(page).toHaveURL(/users\.php\?page=team-status$/);
  await expect(page.locator('#team-status-page-wall')).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await context.close();
});

test('a subscriber does not get a team wall', async ({ browser }) => {
  const { page, context } = await login(browser, 'sam');
  await page.goto('/wp-admin/users.php?page=team-status-wall');
  await expect(page.locator('#team-status-wall')).toHaveCount(0);
  await context.close();
});
