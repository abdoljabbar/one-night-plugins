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

test('hub tabs switch the team pane on a phone without adding locked status buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await expect(page.locator('#team-status-tab-you')).toBeVisible();
  await expect(page.locator('#team-status-tab-team')).toBeVisible();
  await expect(page.locator('#team-status-note')).toBeVisible();
  await expect(page.locator('#team-status-filter')).toBeHidden();
  await page.click('#team-status-tab-team');
  await expect(page.locator('#team-status-filter')).toBeVisible();
  await expect(page.locator('#team-status-note')).toBeHidden();
  await expect(page.locator('#team-status-panel .ts-panel-list .ts-card').first()).toHaveClass(/ts-you/);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  const box = await page.locator('#team-status-panel').boundingBox();
  expect(box.x).toBeGreaterThanOrEqual(0);
  expect(box.x + box.width).toBeLessThanOrEqual(390);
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

test('the hub header stays in view after scrolling the team filter', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.setViewportSize({ width: 1280, height: 560 });
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await page.evaluate(() => {
    const panel = document.getElementById('team-status-panel');
    if (panel) {
      panel.scrollTop = panel.scrollHeight;
    }
  });
  await expect(page.locator('#team-status-close')).toBeInViewport();
  await expect(page.locator('#team-status-panel .ts-skip-team')).toBeInViewport();
  const info = await page.evaluate(() => {
    const panel = document.getElementById('team-status-panel');
    const close = document.getElementById('team-status-close');
    const p = panel.getBoundingClientRect();
    const c = close.getBoundingClientRect();
    return {
      closeTop: c.top,
      panelTop: p.top,
      stuck: getComputedStyle(panel.querySelector('.ts-panel-head')).position === 'sticky',
    };
  });
  expect(info.stuck).toBe(true);
  expect(info.closeTop).toBeGreaterThanOrEqual(info.panelTop - 1);
  expect(info.closeTop).toBeLessThan(info.panelTop + 90);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await context.close();
});

test('hub fields have accessible names', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  const unlabeled = await page.locator('#team-status-panel input:not([type="hidden"]), #team-status-panel select, #team-status-panel textarea').evaluateAll((els) =>
    els
      .filter((el) => {
        const aria = (el.getAttribute('aria-label') || '').trim();
        const labelled = el.labels && Array.from(el.labels).some((lab) => (lab.textContent || '').trim() !== '');
        return !aria && !labelled;
      })
      .map((el) => el.id || el.className || el.tagName)
  );
  expect(unlabeled).toEqual([]);
  await expect(page.locator('#team-status-custom-label')).toHaveAttribute('aria-label', 'Custom label');
  await expect(page.locator('#team-status-day-from-0')).toHaveAttribute('aria-label', /From,/);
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
