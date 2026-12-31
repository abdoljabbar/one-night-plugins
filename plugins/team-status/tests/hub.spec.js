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

test('the hub shows an icon, live dot and online badge', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');

  const link = page.locator('#wp-admin-bar-team-status > a');
  await expect(link).toBeVisible();
  await expect(page.locator('#wp-admin-bar-team-status .ts-hub-icon')).toBeVisible();
  await expect(page.locator('#wp-admin-bar-team-status .ts-hub-dot')).toBeVisible();
  await expect(page.locator('#wp-admin-bar-team-status .ts-hub-count')).toBeVisible();
  await expect(page.locator('#wp-admin-bar-team-status .ts-hub-status')).toContainText('Around');

  await expect(page.locator('#team_status_widget .ts-card')).not.toHaveCount(0);
  await expect(page.locator('#team_status_widget .ts-avatar').first()).toBeVisible();
  await expect(page.locator('#team_status_widget [data-ts-online-count]')).toBeVisible();

  await link.click();
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-panel .ts-card')).not.toHaveCount(0);
  const focused = await page.evaluate(() => {
    const el = document.activeElement;
    return el ? (el.getAttribute('data-team-status') || el.getAttribute('data-ts-preset')) : null;
  });
  expect(focused).toBeTruthy();
  const panelZ = await page.evaluate(() => parseInt(window.getComputedStyle(document.getElementById('team-status-panel')).zIndex, 10));
  expect(panelZ).toBeGreaterThan(100000);

  await page.locator('[data-team-status="shipping"]').click();
  await page.fill('#team-status-note', 'Launching the hub');
  await page.click('#team-status-save');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  await expect(page.locator('#wp-admin-bar-team-status .ts-hub-icon')).toBeVisible();
  await expect(page.locator('#wp-admin-bar-team-status .ts-hub-status')).toContainText('Shipping');

  await context.close();
});

test('the users column keeps a presence pill', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/users.php');
  await expect(page.locator('.column-team_status .ts-user-pill').first()).toBeVisible();
  await expect(page.locator('tr', { hasText: 'maya@example.test' }).locator('.column-team_status .team-status-label')).not.toBeEmpty();
  await context.close();
});
