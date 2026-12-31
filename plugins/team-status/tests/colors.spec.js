const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('the hub chip follows WordPress admin colour schemes', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  const hub = page.locator('#wpadminbar #wp-admin-bar-team-status .ts-hub');
  await expect(hub).toBeVisible();

  const schemes = [
    { name: 'light', bar: '#e5e5e5', darkText: true },
    { name: 'sunrise', bar: '#8a312d', darkText: false },
    { name: 'blue', bar: '#245278', darkText: false },
    { name: 'midnight', bar: '#333c42', darkText: false },
    { name: 'ectoplasm', bar: '#4a3369', darkText: false },
  ];

  for (const scheme of schemes) {
    await page.evaluate((name) => {
      document.body.className = document.body.className.replace(/admin-color-\S+/g, '').trim() + ' admin-color-' + name;
    }, scheme.name);
    const info = await hub.evaluate((el) => {
      const color = getComputedStyle(el).color;
      const parts = color.match(/\d+/g) || ['255', '255', '255'];
      const lum = (0.299 * Number(parts[0]) + 0.587 * Number(parts[1]) + 0.114 * Number(parts[2])) / 255;
      return {
        bar: getComputedStyle(document.body).getPropertyValue('--ts-bar').trim().toLowerCase(),
        lum,
      };
    });
    expect(info.bar).toBe(scheme.bar);
    if (scheme.darkText) {
      expect(info.lum).toBeLessThan(0.45);
    } else {
      expect(info.lum).toBeGreaterThan(0.55);
    }
  }

  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await context.close();
});
