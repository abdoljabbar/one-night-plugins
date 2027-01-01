const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('the 2.0 hub keeps every wrap control and only one theme icon', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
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
  await expect(page.locator('#team-status-panel')).toHaveAttribute('aria-modal', 'true');
  await expect(page.locator('#team-status-setup')).toBeVisible();
  await expect(page.locator('#team-status-save')).toBeVisible();
  await expect(page.locator('#team-status-covering')).toBeVisible();
  await expect(page.locator('#team-status-inbox')).toBeVisible();
  await expect(page.locator('#team-status-drive')).toBeVisible();
  await expect(page.locator('#team-status-you-now')).toBeVisible();
  await expect(page.locator('#team-status-you-away')).toBeVisible();
  await expect(page.locator('#team-status-you-work')).toBeVisible();
  await expect(page.locator('#team-status-hub-now')).toBeVisible();
  await expect(page.locator('#team-status-hub-together')).toBeVisible();
  await expect(page.locator('#team-status-hub-around')).toBeVisible();
  await expect(page.locator('#team-status-pane-team')).toBeVisible();
  await expect(page.locator('#team-status-theme .ts-theme-sun')).toBeVisible();
  await expect(page.locator('#team-status-theme .ts-theme-moon')).toBeHidden();
  const boxes = await page.evaluate(() => {
    const sun = document.querySelector('#team-status-theme .ts-theme-sun');
    const moon = document.querySelector('#team-status-theme .ts-theme-moon');
    return {
      sun: sun ? sun.getBoundingClientRect().toJSON() : null,
      moon: moon ? moon.getBoundingClientRect().toJSON() : null,
    };
  });
  const sunShown = Boolean(boxes.sun && boxes.sun.width > 0 && boxes.sun.height > 0);
  const moonShown = Boolean(boxes.moon && boxes.moon.width > 0 && boxes.moon.height > 0);
  expect(sunShown && moonShown).toBe(false);
  await page.click('#team-status-theme');
  await expect(page.locator('#team-status-theme .ts-theme-moon')).toBeVisible();
  await expect(page.locator('#team-status-theme .ts-theme-sun')).toBeHidden();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await page.setViewportSize({ width: 390, height: 844 });
  const panelBox = await page.locator('#team-status-panel').boundingBox();
  expect(panelBox).not.toBeNull();
  expect(panelBox.width).toBeLessThanOrEqual(390);
  await expect(page.locator('#team-status-save')).toBeVisible();
  await page.click('#team-status-close');
  await expect(page.locator('#team-status-panel')).toBeHidden();
  await context.close();
});
