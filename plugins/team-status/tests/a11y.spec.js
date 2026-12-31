const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('hub controls show a keyboard focus ring', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await page.keyboard.press('Tab');
  const info = await page.evaluate(() => {
    const box = document.getElementById('team-status-panel');
    const el = document.activeElement;
    const styles = el ? getComputedStyle(el) : null;
    return {
      inside: Boolean(el && box && box.contains(el)),
      outline: styles ? styles.outlineStyle : '',
      width: styles ? parseFloat(styles.outlineWidth) : 0,
    };
  });
  expect(info.inside).toBe(true);
  expect(info.outline).not.toBe('none');
  expect(info.width).toBeGreaterThan(0);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await context.close();
});

test('a skip link moves focus to the hub team filter', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await expect(page.locator('#team-status-panel .ts-skip-team')).toBeVisible();
  await page.locator('#team-status-panel .ts-skip-team').click();
  await expect(page.locator('#team-status-filter')).toBeFocused();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await context.close();
});

test('the hub close button dismisses the panel and returns focus', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await expect(page.locator('#team-status-close')).toBeVisible();
  await page.locator('#team-status-close').click();
  await expect(page.locator('#team-status-panel')).toBeHidden();
  await expect(page.locator('#wp-admin-bar-team-status > a')).toBeFocused();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await context.close();
});

test('the hub presence dot does not pulse when motion is reduced', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.emulateMedia({ reducedMotion: 'reduce' });
  await page.goto('/wp-admin/index.php');
  const name = await page.locator('#wpadminbar #wp-admin-bar-team-status .ts-hub-dot').evaluate((el) => getComputedStyle(el).animationName);
  expect(name === 'none' || name === '').toBe(true);
  await context.close();
});
