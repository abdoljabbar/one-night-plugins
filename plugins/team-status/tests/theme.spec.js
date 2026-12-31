const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('the hub theme toggle switches light and dark without adding locked status buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  const themeUrl = await page.evaluate(() => window.teamStatusSettings && window.teamStatusSettings.themeUrl);
  expect(themeUrl).toMatch(/theme/);
  await page.evaluate(async () => {
    const settings = window.teamStatusSettings;
    if (!settings || !settings.themeUrl) {
      return;
    }
    await fetch(settings.themeUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': settings.nonce,
      },
      body: JSON.stringify({ theme: 'dark' }),
    });
  });
  await page.reload({ waitUntil: 'domcontentloaded' });
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await expect(page.locator('#team-status-panel')).toHaveAttribute('data-ts-theme', 'dark');
  await expect(page.locator('#team-status-theme')).toBeVisible();
  await expect(page.locator('#team-status-theme .ts-theme-sun')).toBeVisible();
  await expect(page.locator('#team-status-theme .ts-theme-moon')).toBeHidden();
  const pendingLight = page.waitForResponse((res) => res.url().includes('/theme') && res.request().method() === 'POST');
  await page.click('#team-status-theme');
  const lightRes = await pendingLight;
  const lightBody = await lightRes.json();
  expect(lightRes.ok(), JSON.stringify(lightBody)).toBeTruthy();
  expect(lightBody.theme).toBe('light');
  await expect(page.locator('#team-status-panel')).toHaveAttribute('data-ts-theme', 'light');
  await expect(page.locator('#team-status-theme')).toHaveAttribute('aria-pressed', 'true');
  await expect(page.locator('#team-status-theme .ts-theme-moon')).toBeVisible();
  await expect(page.locator('#team-status-theme .ts-theme-sun')).toBeHidden();
  const pendingDark = page.waitForResponse((res) => res.url().includes('/theme') && res.request().method() === 'POST');
  await page.click('#team-status-theme');
  const darkRes = await pendingDark;
  const darkBody = await darkRes.json();
  expect(darkRes.ok(), JSON.stringify(darkBody)).toBeTruthy();
  expect(darkBody.theme).toBe('dark');
  await expect(page.locator('#team-status-panel')).toHaveAttribute('data-ts-theme', 'dark');
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-pane-team')).toBeVisible();
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await page.click('#team-status-close');
  await expect(page.locator('#team-status-panel')).toBeHidden();
  await context.close();
});
