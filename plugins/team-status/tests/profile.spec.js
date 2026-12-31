const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('a teammate profile shows presence without adding locked status buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  const mayaId = await page.evaluate(() => {
    const people = (window.teamStatusSettings && window.teamStatusSettings.roster) || [];
    const hit = people.find((person) => /maya/i.test(person.name || ''));
    return hit ? hit.id : 0;
  });
  expect(mayaId).toBeGreaterThan(0);
  await page.goto('/wp-admin/user-edit.php?user_id=' + mayaId);
  await expect(page.locator('#team-status-profile')).toBeVisible();
  await expect(page.locator('#team-status-profile .ts-card-name')).toHaveText(/Maya/i);
  await expect(page.locator('#team-status-profile [data-team-user]').first()).toHaveAttribute('data-team-user', String(mayaId));
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await page.goto('/wp-admin/profile.php');
  await expect(page.locator('#team-status-profile')).toBeVisible();
  await expect(page.locator('#team-status-profile .ts-you-badge')).toHaveText(/You/i);
  await context.close();
});
