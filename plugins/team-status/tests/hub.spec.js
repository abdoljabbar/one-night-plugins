const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('the hub shows an icon, live dot and online badge', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');

  const link = page.locator('#wp-admin-bar-team-status > a');
  await expect(link).toBeVisible();
  await expect(page.locator('#wp-admin-bar-team-status .ts-hub-icon')).toBeVisible();
  await expect(page.locator('#wp-admin-bar-team-status .ts-hub-dot')).toBeVisible();
  await expect(page.locator('#wp-admin-bar-team-status .ts-hub-count')).toBeVisible();
  await expect(page.locator('#wp-admin-bar-team-status .ts-hub-status')).not.toBeEmpty();

  await expect(page.locator('#team_status_widget .ts-card')).not.toHaveCount(0);
  await expect(page.locator('#team_status_widget .ts-avatar').first()).toBeVisible();
  await expect(page.locator('#team_status_widget [data-ts-online-count]')).toBeVisible();
  await expect(page.locator('#team_status_widget .ts-card.ts-you .ts-you-badge')).toHaveText(/You/i);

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

  await page.keyboard.press('Escape');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await expect(page.locator('#team-status-panel')).toHaveAttribute('aria-modal', 'true');
  let i;
  for (i = 0; i < 24; i++) {
    await page.keyboard.press('Tab');
    const inside = await page.evaluate(() => {
      const box = document.getElementById('team-status-panel');
      return Boolean(box && box.contains(document.activeElement));
    });
    expect(inside).toBe(true);
  }
  await page.keyboard.press('Escape');
  await expect(page.locator('#wp-admin-bar-team-status > a')).toBeFocused();

  await context.close();
});

test('the dashboard widget team list can be filtered', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await expect(page.locator('#team_status_widget .ts-card')).not.toHaveCount(0);
  await page.fill('#team-status-widget-filter', 'zzzz-no-match');
  await expect(page.locator('#team_status_widget .ts-card:not([hidden])')).toHaveCount(0);
  await expect(page.locator('#team-status-widget-empty')).toBeVisible();
  await expect(page.locator('#team-status-widget-empty')).toHaveAttribute('role', 'status');
  await page.fill('#team-status-widget-filter', 'Maya');
  await expect(page.locator('#team_status_widget .ts-card:not([hidden])')).toHaveCount(1);
  await expect(page.locator('#team_status_widget .ts-card:not([hidden])')).toContainText('Maya');
  await expect(page.locator('#team-status-widget-empty')).toBeHidden();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await context.close();
});

test('the dashboard widget team list can be sorted without moving locked status buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await expect(page.locator('#team-status-widget-sort')).toBeVisible();
  await expect(page.locator('#team_status_widget .ts-card').first()).toHaveClass(/ts-you/);
  await page.selectOption('#team-status-widget-sort', 'name');
  await expect(page.locator('#team_status_widget .ts-card').first()).toHaveClass(/ts-you/);
  const namesOk = await page.evaluate(() => {
    const names = Array.from(
      document.querySelectorAll('#team_status_widget .ts-card:not(.ts-you)'),
      (card) => card.getAttribute('data-ts-name') || ''
    );
    const sorted = names.slice().sort((a, b) => a.localeCompare(b));
    return names.join('\0') === sorted.join('\0');
  });
  expect(namesOk).toBe(true);
  await page.selectOption('#team-status-widget-sort', 'role');
  await expect(page.locator('#team_status_widget .ts-card').first()).toHaveClass(/ts-you/);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-widget-sort')).toHaveCount(1);
  await context.close();
});

test('the dashboard widget opens the Team page', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await expect(page.locator('#team-status-widget-team')).toBeVisible();
  await expect(page.locator('#team-status-widget-team')).toHaveAttribute('href', /users\.php\?page=team-status/);
  await page.click('#team-status-widget-team');
  await expect(page).toHaveURL(/users\.php\?page=team-status/);
  await expect(page.locator('#team-status-grid .ts-card')).not.toHaveCount(0);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await context.close();
});

test('the note field shows a live character count', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-note')).toHaveAttribute('maxlength', '60');
  await page.fill('#team-status-note', 'hello');
  await expect(page.locator('#team-status-note-count')).toContainText('5');
  await expect(page.locator('#team-status-note-count')).toContainText('60');
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await context.close();
});

test('Enter in the note field saves the status', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await page.click('[data-team-status="shipping"]');
  await page.fill('#team-status-note', 'Saved with Enter');
  await page.locator('#team-status-note').press('Enter');
  await expect(page.locator('#team-status-message')).not.toBeEmpty();
  await expect(page.locator('#wp-admin-bar-team-status .ts-hub-status')).toContainText('Shipping');
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await context.close();
});

test('copy puts the current status on the clipboard', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await context.grantPermissions(['clipboard-read', 'clipboard-write']);
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await page.click('[data-team-status="shipping"]');
  await page.fill('#team-status-note', 'Launching the hub');
  await page.locator('#team-status-copy').click();
  await expect(page.locator('#team-status-message')).toContainText(/copied/i);
  const text = await page.evaluate(() => navigator.clipboard.readText());
  expect(text).toMatch(/Shipping/);
  expect(text).toContain('Launching the hub');
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await context.close();
});

test('the users column keeps a presence pill', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/users.php');
  await expect(page.locator('.column-team_status .ts-user-pill').first()).toBeVisible();
  await expect(page.locator('tr', { hasText: 'maya@example.test' }).locator('.column-team_status .team-status-label')).not.toBeEmpty();
  await context.close();
});
