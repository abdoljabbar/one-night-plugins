const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('working with a teammate keeps six locked status buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-pair')).toBeVisible();
  const mayaValue = await page.locator('#team-status-pair option').evaluateAll((opts) => {
    const hit = opts.find((opt) => /maya/i.test((opt.textContent || '').replace(/\s+/g, ' ')));
    return hit ? String(hit.value || '') : '';
  });
  expect(mayaValue).not.toBe('');
  const pending = page.waitForResponse((res) => res.url().includes('/pair') && res.request().method() === 'POST');
  await page.selectOption('#team-status-pair', mayaValue);
  const res = await pending;
  const body = await res.json();
  expect(res.ok(), JSON.stringify(body)).toBeTruthy();
  const me = await page.evaluate(() => String(window.teamStatusSettings.currentId));
  await expect(page.locator('.ts-card[data-team-user="' + me + '"] .ts-pair-badge').first()).toHaveText(/Maya/i);
  await expect(page.locator('#team-status-hub-pairs [data-team-user="' + me + '"]')).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-pane-team')).toBeVisible();
  await page.goto('/wp-admin/users.php');
  await expect(page.locator('.ts-user-pill[data-team-user="' + me + '"] .ts-pair-badge')).toHaveText(/Maya/i);
  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-page-pairs [data-team-user="' + me + '"]')).toBeVisible();
  await page.goto('/wp-admin/index.php');
  await page.evaluate(async () => {
    const settings = window.teamStatusSettings;
    if (!settings || !settings.pairUrl) {
      return;
    }
    await fetch(settings.pairUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': settings.nonce,
      },
      body: JSON.stringify({ user: 0 }),
    });
  });
  await context.close();
});
