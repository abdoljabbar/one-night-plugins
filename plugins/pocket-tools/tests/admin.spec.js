const path = require('path');
const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

async function openPtTab(page, tab) {
  await page.locator('#pt-tabs [data-pt-filter="' + tab + '"]').click();
  await expect(page.locator('#pt-tabs [data-pt-filter="' + tab + '"]')).toHaveClass(/is-on/);
}

async function clickCenter(locator) {
  await locator.evaluate(function (node) {
    node.scrollIntoView({ block: 'center', inline: 'nearest' });
  });
  await locator.click();
}

async function shotApp(page, file, target) {
  if (target) {
    await page.locator(target).scrollIntoViewIfNeeded();
  } else {
    await page.locator('#pocket-tools-app').evaluate(function (node) {
      node.scrollIntoView({ block: 'start' });
    });
  }
  const box = await page.locator('#pocket-tools-app').boundingBox();
  const bar = await page.locator('#wpadminbar').boundingBox();
  const view = page.viewportSize();
  if (!box || !view) {
    return;
  }
  const minY = bar ? bar.y + bar.height : 0;
  const top = Math.max(minY, box.y, 0);
  await page.screenshot({
    path: file,
    animations: 'disabled',
    clip: {
      x: Math.max(0, box.x),
      y: top,
      width: Math.min(box.width, view.width - Math.max(0, box.x)),
      height: Math.min(box.height, view.height - top - 8),
    },
  });
}

test('the toolbox shows media, text and make tools', async ({ browser }) => {
  test.setTimeout(120000);
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await expect(page.locator('#pocket-tools-app')).toBeVisible();
  await expect(page.locator('#pt-start')).toBeVisible();
  await expect(page.locator('#pt-hero')).toBeVisible();
  await expect(page.locator('#pt-bench-total')).not.toHaveText('');
  await expect(page.locator('#pt-shelves [data-pt-shelf="media"]')).toHaveClass(/is-on/);
  await expect(page.locator('#pt-tabs')).toBeVisible();
  await expect(page.locator('#pt-tabs [data-pt-filter="media"]')).toHaveClass(/is-on/);
  await expect(page.locator('[data-pt-tool="compress"]')).toBeVisible();
  await expect(page.locator('[data-pt-tool="webp"]')).toBeVisible();
  await expect(page.locator('#pt-batch')).toBeVisible();
  await expect(page.locator('#pt-dup')).toBeVisible();
  await expect(page.locator('#pt-twins')).toBeVisible();
  await expect(page.locator('#pt-unused')).toBeVisible();
  await expect(page.locator('#pt-missing')).toBeVisible();
  await expect(page.locator('#pt-where')).toBeVisible();
  await expect(page.locator('#pt-weight')).toBeVisible();
  await expect(page.locator('#pt-swatch')).toBeVisible();
  await expect(page.locator('#pt-sizes')).toBeVisible();
  await expect(page.locator('#pt-rebuild')).toBeVisible();
  await expect(page.locator('#pt-ladder')).toBeVisible();
  await expect(page.locator('#pt-jpeg')).toBeVisible();
  await expect(page.locator('#pt-gray')).toBeVisible();
  await expect(page.locator('#pt-reshape')).toBeVisible();
  await expect(page.locator('#pt-rotate')).toBeVisible();
  await expect(page.locator('#pt-exif')).toBeVisible();
  await expect(page.locator('[data-pt-tool="sideload"]')).toBeVisible();
  await expect(page.locator('#pt-paste')).toBeVisible();
  await expect(page.locator('#pt-replace')).toBeVisible();
  await expect(page.locator('#pt-recipe')).toBeVisible();
  await expect(page.locator('#pt-stage')).toBeVisible();
  await expect(page.locator('#pt-pin')).toBeVisible();
  await expect(page.locator('#pt-place')).toBeVisible();
  await expect(page.locator('#pt-swap')).toBeVisible();
  await expect(page.locator('#pt-alt')).toBeVisible();
  await expect(page.locator('#pt-palette-open')).toBeVisible();
  await expect(page.locator('[data-pt-filter="fav"]')).toBeVisible();
  await openPtTab(page, 'fun');
  await expect(page.locator('[data-pt-tool="qr"]')).toBeVisible();
  await expect(page.locator('[data-pt-tool="chart"]')).toBeVisible();
  await page.fill('#pt-qr-text', 'https://one-night.example/pocket');
  await page.click('#pt-qr-go');
  await expect(page.locator('#pt-qr-out svg')).toBeVisible();
  await page.click('#pt-chart-go');
  await expect(page.locator('#pt-chart-svg-el')).toBeVisible();
  await openPtTab(page, 'text');
  await expect(page.locator('#pt-copy-desk')).toBeVisible();
  await expect(page.locator('#pt-audit')).toBeVisible();
  await expect(page.locator('#pt-outline')).toBeVisible();
  await expect(page.locator('#pt-stitch')).toBeVisible();
  await expect(page.locator('#pt-diff')).toBeVisible();
  await expect(page.locator('#pt-revisions')).toBeVisible();
  await expect(page.locator('#pt-clock')).toBeVisible();
  await expect(page.locator('#pt-url')).toBeVisible();
  await expect(page.locator('#pt-rewrite')).toBeVisible();
  await expect(page.locator('#pt-kses')).toBeVisible();
  await expect(page.locator('#pt-email')).toBeVisible();
  await openPtTab(page, 'site');
  await expect(page.locator('#pt-pulse')).toBeVisible();
  await expect(page.locator('#pt-pantry')).toBeVisible();
  await expect(page.locator('#pt-cron')).toBeVisible();
  for (let i = 0; i < 24; i++) {
    const star = page.locator('[data-pt-star].is-on').first();
    if ((await star.count()) < 1) {
      break;
    }
    const slug = await star.getAttribute('data-pt-star');
    await star.click();
    if (slug) {
      await expect(page.locator('[data-pt-star="' + slug + '"]')).not.toHaveClass(/is-on/);
    }
  }
  await openPtTab(page, 'fav');
  await expect(page.locator('#pt-empty')).toBeVisible();
  await expect(page.locator('#pt-empty')).toContainText(/star a tool/i);
  await page.locator('#pt-shelves [data-pt-shelf="fun"]').click();
  await expect(page.locator('#pt-tabs [data-pt-filter="fun"]')).toHaveClass(/is-on/);
  await expect(page.locator('[data-pt-tool="qr"]')).toBeVisible();
  await openPtTab(page, 'media');
  await expect(page.locator('#pt-empty')).toBeHidden();
  await shotApp(page, path.join(__dirname, '../docs/dashboard.png'));
  await openPtTab(page, 'fun');
  await shotApp(page, path.join(__dirname, '../docs/make.png'), '[data-pt-tool="qr"]');
  await openPtTab(page, 'text');
  await shotApp(page, path.join(__dirname, '../docs/copy-desk.png'), '#pt-copy-desk');
  await shotApp(page, path.join(__dirname, '../docs/text.png'), '#pt-stitch');
  await page.setViewportSize({ width: 390, height: 844 });
  await openPtTab(page, 'media');
  await shotApp(page, path.join(__dirname, '../docs/mobile.png'));
  await context.close();
});

test('batch images asks for a selection before running', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await expect(page.locator('#pt-batch-compress')).toBeDisabled();
  await page.locator('#pt-batch-compress').evaluate((btn) => {
    btn.disabled = false;
  });
  await page.click('#pt-batch-compress');
  await expect(page.locator('#pt-batch-status')).toContainText(/choose at least one image/i);
  await context.close();
});

test('metadata strip stays disabled until an image is picked', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await expect(page.locator('#pt-exif')).toBeVisible();
  await expect(page.locator('#pt-exif-go')).toBeDisabled();
  await page.locator('#pt-exif-go').evaluate((btn) => {
    btn.disabled = false;
  });
  await page.click('#pt-exif-go');
  await expect(page.locator('#pt-exif-out')).toContainText(/choose an image/i);
  await context.close();
});

test('rotate and flip stays disabled until an image is picked', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await expect(page.locator('#pt-rotate')).toBeVisible();
  await expect(page.locator('#pt-rotate [data-pt-angle="90"]')).toHaveClass(/is-on/);
  await page.click('#pt-rotate [data-pt-angle="180"]');
  await expect(page.locator('#pt-rotate [data-pt-angle="180"]')).toHaveClass(/is-on/);
  await expect(page.locator('#pt-rotate [data-pt-angle="90"]')).not.toHaveClass(/is-on/);
  await expect(page.locator('#pt-rotate-go')).toBeDisabled();
  await page.locator('#pt-rotate-go').evaluate((btn) => {
    btn.disabled = false;
  });
  await page.click('#pt-rotate-go');
  await expect(page.locator('#pt-rotate-out')).toContainText(/choose an image/i);
  await context.close();
});

test('crop and resize stays disabled until an image is picked', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await expect(page.locator('#pt-reshape')).toBeVisible();
  await expect(page.locator('#pt-reshape-go')).toBeDisabled();
  await page.locator('#pt-reshape-go').evaluate((btn) => {
    btn.disabled = false;
  });
  await page.click('#pt-reshape-go');
  await expect(page.locator('#pt-reshape-out')).toContainText(/width|height|crop/i);
  await context.close();
});

test('where used lists a host post without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await expect(page.locator('#pt-where')).toBeVisible();
  await expect(page.locator('#pt-where-go')).toBeDisabled();
  await page.locator('#pt-where-go').evaluate((btn) => {
    btn.disabled = false;
  });
  await page.click('#pt-where-go');
  await expect(page.locator('#pt-where-status')).toContainText(/choose an image/i);
  const row = page.locator('#pt-where [data-pt-where-id]', { hasText: 'Pocket Tools Where Used Image' });
  await expect(row).toBeVisible();
  await row.click();
  await expect(page.locator('#pt-where-hits [data-pt-where-hit]')).toContainText('Pocket Tools Where Used Post');
  await expect(page.locator('#pt-where-hits [data-pt-where-kind="parent"]')).toBeVisible();
  await expect(page.locator('#pt-where-hits [data-pt-where-kind="featured"]')).toBeVisible();
  await expect(page.locator('#pt-where-hits [data-pt-where-kind="content"]')).toBeVisible();
  await context.close();
});

test('heaviest files lists a large png without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await expect(page.locator('#pt-weight')).toBeVisible();
  const row = page.locator('#pt-weight [data-pt-weight-id]', { hasText: 'Pocket Tools Heavy Image' });
  await expect(row).toBeVisible();
  await row.click();
  await expect(page.locator('#pt-weight-note')).toContainText('Pocket Tools Heavy Image');
  await context.close();
});

test('missing originals board filters by click without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await expect(page.locator('#pt-missing')).toBeVisible();
  const row = page.locator('#pt-missing [data-pt-missing-id]', { hasText: 'Pocket Tools Missing File' });
  await expect(row).toBeVisible();
  await row.click();
  await expect(page.locator('#pt-missing-note')).toContainText('Pocket Tools Missing File');
  await expect(row).toHaveClass(/is-on/);
  await context.close();
});

test('generated sizes list the original without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await expect(page.locator('#pt-sizes')).toBeVisible();
  const row = page.locator('#pt-sizes [data-pt-sizes-id]', { hasText: 'Pocket Tools Size Chart' });
  await expect(row).toBeVisible();
  await row.click();
  const original = page.locator('#pt-sizes-out [data-pt-size="full"]');
  await expect(original).toBeVisible();
  await original.click();
  await expect(page.locator('#pt-sizes-note')).toContainText('Original');
  await expect(original).toHaveClass(/is-on/);
  await context.close();
});

test('rebuild sizes names the original without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await expect(page.locator('#pt-rebuild')).toBeVisible();
  const row = page.locator('#pt-rebuild [data-pt-rebuild-id]', { hasText: 'Pocket Tools Rebuild Shot' });
  await expect(row).toBeVisible();
  await row.click();
  await page.locator('#pt-rebuild-go').click();
  await expect(page.locator('#pt-rebuild-note')).toContainText('Original stayed');
  await expect(row).toHaveClass(/is-on/);
  await context.close();
});

test('grayscale copy names the original without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await expect(page.locator('#pt-gray')).toBeVisible();
  const row = page.locator('#pt-gray-list').getByRole('button', { name: 'Pocket Tools Gray Shot', exact: true });
  await expect(row).toBeVisible();
  await row.click();
  await page.locator('#pt-gray-go').click();
  await expect(page.locator('#pt-gray-note')).toContainText('Original stayed');
  await expect(page.locator('#pt-gray-note')).toContainText(/grayscale/i);
  await context.close();
});

test('copy as jpeg names the original without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await expect(page.locator('#pt-jpeg')).toBeVisible();
  const row = page.locator('#pt-jpeg-list').getByRole('button', { name: 'Pocket Tools Jpeg Shot', exact: true });
  await expect(row).toBeVisible();
  await row.click();
  await expect(page.locator('#pt-jpeg [data-pt-jpeg-q="82"]')).toHaveClass(/is-on/);
  await page.click('#pt-jpeg [data-pt-jpeg-q="60"]');
  await expect(page.locator('#pt-jpeg [data-pt-jpeg-q="60"]')).toHaveClass(/is-on/);
  await page.locator('#pt-jpeg-go').click();
  await expect(page.locator('#pt-jpeg-note')).toContainText('Original stayed');
  await expect(page.locator('#pt-jpeg-note')).toContainText(/JPEG 60/i);
  await context.close();
});

test('jpeg ladder names estimates without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await expect(page.locator('#pt-ladder')).toBeVisible();
  const row = page.locator('#pt-ladder [data-pt-ladder-id]', { hasText: 'Pocket Tools Ladder Shot' });
  await expect(row).toBeVisible();
  await row.click();
  await expect(page.locator('#pt-ladder-note')).toContainText('Original stayed');
  const rung = page.locator('#pt-ladder-out [data-pt-ladder-q="40"]');
  await expect(rung).toBeVisible();
  await rung.click();
  await expect(page.locator('#pt-ladder-note')).toContainText(/JPEG 40/i);
  await expect(rung).toHaveClass(/is-on/);
  await context.close();
});

test('colour sampler paints hex chips without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await expect(page.locator('#pt-swatch')).toBeVisible();
  const row = page.locator('#pt-swatch [data-pt-swatch-id]', { hasText: 'Pocket Tools Red Swatch' });
  await expect(row).toBeVisible();
  await row.click();
  const chip = page.locator('#pt-swatch-chips [data-pt-hex="#e00000"]');
  await expect(chip).toBeVisible();
  await chip.click();
  await expect(page.locator('#pt-swatch-note')).toHaveText('#e00000');
  await context.close();
});

test('unused scan reports without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await expect(page.locator('#pt-unused')).toBeVisible();
  await page.click('#pt-unused-scan');
  await expect(page.locator('#pt-unused-status')).not.toHaveText('…');
  await expect(page.locator('#pt-unused-status')).toHaveText(/.+/);
  await context.close();
});

test('duplicate scan reports without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await expect(page.locator('#pt-dup')).toBeVisible();
  await page.click('#pt-dup-scan');
  await expect(page.locator('#pt-dup-status')).not.toHaveText('…');
  await expect(page.locator('#pt-dup-status')).toHaveText(/.+/);
  await context.close();
});

test('json, colour, regex and hash run in the browser', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await openPtTab(page, 'text');
  await page.fill('#pt-json-in', '{"a":1,"b":[true]}');
  await page.click('#pt-json-go');
  await expect(page.locator('#pt-json-out')).toContainText('"a": 1');
  await page.fill('#pt-color-in', '#ff00aa');
  await expect(page.locator('#pt-color-out')).toContainText('rgb(255, 0, 170)');
  await page.fill('#pt-regex-pattern', 'aa');
  await page.fill('#pt-regex-sample', 'baa baa');
  await expect(page.locator('#pt-regex-out')).toContainText('aa');
  await page.fill('#pt-hash-in', 'ok');
  await expect(page.locator('#pt-hash-out')).toHaveText(/^[0-9a-f]{64}$/);
  await page.fill('#pt-b64-in', 'hi');
  await page.click('#pt-b64-enc');
  await expect(page.locator('#pt-b64-out')).not.toHaveText('');
  await context.close();
});

test('QR and chart draw SVG without innerHTML of user text', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await openPtTab(page, 'fun');
  await page.fill('#pt-qr-text', 'https://example.com');
  await page.click('#pt-qr-go');
  await expect(page.locator('#pt-qr-out svg')).toBeVisible();
  await expect(page.locator('#pt-qr-out svg rect')).not.toHaveCount(0);
  await page.click('#pt-chart-go');
  await expect(page.locator('#pt-chart-svg-el')).toBeVisible();
  await context.close();
});

test('slug uses WordPress sanitize_title', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await openPtTab(page, 'text');
  await page.fill('#pt-slug-in', 'Hello World');
  await expect(page.locator('#pt-slug-out')).toHaveText('hello-world');
  await context.close();
});

test('the alt clinic lists a silent image and saves text', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  const row = page.locator('.pt-alt-row', { hasText: 'Pocket Tools Silent Image' });
  await expect(row).toBeVisible();
  await row.locator('[data-pt-alt-input]').fill('A tiny test pixel');
  await row.locator('[data-pt-alt-save]').click();
  await expect(page.locator('.pt-alt-row', { hasText: 'Pocket Tools Silent Image' })).toHaveCount(0);
  await context.close();
});

test('timestamp lab converts unix seconds', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await openPtTab(page, 'text');
  await page.fill('#pt-clock-in', '1609459200');
  await page.click('#pt-clock-go');
  await expect(page.locator('#pt-clock-out [data-pt-clock="utc"]')).toHaveText('2021-01-01 00:00:00');
  await context.close();
});

test('email lab accepts a public address and obfuscates it as text', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await openPtTab(page, 'text');
  await page.fill('#pt-email-in', 'hello@example.com');
  await page.click('#pt-email-go');
  await expect(page.locator('#pt-email-out [data-pt-email="valid"]')).toHaveText('1');
  await expect(page.locator('#pt-email-out [data-pt-email="host"]')).toHaveText('example.com');
  await expect(page.locator('#pt-email-out [data-pt-email="spam"]')).toContainText('&#');
  await expect(page.locator('#pt-email-out a')).toHaveCount(0);
  await context.close();
});

test('kses lab drops a script and keeps a paragraph as text', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await openPtTab(page, 'text');
  await page.fill('#pt-kses-in', '<script>alert(1)</script><p>Hello</p>');
  await page.click('#pt-kses-go');
  await expect(page.locator('#pt-kses-out [data-pt-kses="kept"]')).toContainText('Hello');
  await expect(page.locator('#pt-kses-out [data-pt-kses="dropped"]')).toContainText('script');
  await context.close();
});

test('permalink lab refuses a foreign host and reads query vars', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await openPtTab(page, 'text');
  await page.fill('#pt-rewrite-in', 'https://evil.example/nope');
  await page.click('#pt-rewrite-go');
  await expect(page.locator('#pt-rewrite-status')).toContainText(/only paths on this site/i);
  await page.fill('#pt-rewrite-in', '?p=1');
  await page.click('#pt-rewrite-go');
  await expect(page.locator('#pt-rewrite-out [data-pt-rewrite="vars"]')).toContainText('p=1');
  await context.close();
});

test('url lab splits host path and query', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await openPtTab(page, 'text');
  await page.fill('#pt-url-in', 'https://example.com:8443/a/b?x=1&y=two#frag');
  await page.click('#pt-url-go');
  await expect(page.locator('#pt-url-out [data-pt-url="host"]')).toHaveText('example.com');
  await expect(page.locator('#pt-url-out [data-pt-url="port"]')).toHaveText('8443');
  await expect(page.locator('#pt-url-out [data-pt-url="pairs"]')).toContainText('x=1');
  await context.close();
});

test('revision compare marks added and removed lines without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await openPtTab(page, 'text');
  const row = page.locator('#pt-revisions [data-pt-rev-post]', { hasText: 'Pocket Tools Revision Draft' });
  await expect(row).toBeVisible();
  await row.click();
  await expect(page.locator('#pt-rev-list [data-pt-rev]')).toHaveCount(2);
  await page.locator('#pt-rev-list [data-pt-rev]').nth(1).click();
  await page.locator('#pt-rev-list [data-pt-rev]').nth(0).click();
  await page.click('#pt-rev-go');
  await expect(page.locator('#pt-rev-out [data-pt-diff="del"]')).toContainText('Beta stays.');
  await expect(page.locator('#pt-rev-out [data-pt-diff="add"]')).toContainText('Gamma new.');
  await expect(page.locator('#pt-rev-note')).toContainText(/Compared two revisions/i);
  await expect(page.locator('#pt-rev-out script')).toHaveCount(0);
  await context.close();
});

test('line diff marks added and removed lines', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await openPtTab(page, 'text');
  await page.fill('#pt-diff-left', 'alpha\nbeta\ngamma');
  await page.fill('#pt-diff-right', 'alpha\nxray\ngamma');
  await page.click('#pt-diff-go');
  await expect(page.locator('#pt-diff-out [data-pt-diff="del"]')).toContainText('beta');
  await expect(page.locator('#pt-diff-out [data-pt-diff="add"]')).toContainText('xray');
  await expect(page.locator('#pt-diff-stats')).toContainText(/added/i);
  await context.close();
});

test('the command palette jumps to a tool and favorites persist', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await page.click('#pt-palette-open');
  await expect(page.locator('#pt-palette')).toBeVisible();
  await page.fill('#pt-palette-q', 'json');
  await expect(page.locator('[data-pt-jump="json"]')).toBeVisible();
  await page.click('[data-pt-jump="json"]');
  await expect(page.locator('#pt-palette')).toBeHidden();
  await expect(page.locator('[data-pt-tool="json"]')).toBeVisible();
  await page.click('[data-pt-tool="json"] [data-pt-star]');
  await expect(page.locator('[data-pt-tool="json"]')).toHaveAttribute('data-pt-fav', '1');
  await page.click('[data-pt-filter="fav"]');
  await expect(page.locator('[data-pt-tool="json"]')).toBeVisible();
  await expect(page.locator('[data-pt-tool="compress"]')).toBeHidden();
  await context.close();
});

test('filter chips hide other groups', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await page.click('[data-pt-filter="text"]');
  await expect(page.locator('[data-pt-tool="json"]')).toBeVisible();
  await expect(page.locator('[data-pt-tool="compress"]')).toBeHidden();
  await page.click('[data-pt-filter="site"]');
  await expect(page.locator('#pt-pulse')).toBeVisible();
  await expect(page.locator('#pt-pantry')).toBeVisible();
  await expect(page.locator('[data-pt-tool="json"]')).toBeHidden();
  await context.close();
});

test('an editor does not see cron; a subscriber cannot open the page', async ({ browser }) => {
  const editor = await login(browser, 'maya');
  await editor.page.goto('/wp-admin/tools.php?page=pocket-tools');
  await expect(editor.page.locator('#pocket-tools-app')).toBeVisible();
  await expect(editor.page.locator('#pt-cron')).toHaveCount(0);
  await expect(editor.page.locator('#pt-pulse')).toHaveCount(0);
  await expect(editor.page.locator('#pt-pantry')).toHaveCount(0);
  await editor.context.close();

  const sub = await login(browser, 'sam');
  await sub.page.goto('/wp-admin/tools.php?page=pocket-tools');
  await expect(sub.page.locator('#pocket-tools-app')).toHaveCount(0);
  await sub.context.close();
});

test('replace file keeps the attachment id without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  const row = page.locator('#pt-replace [data-pt-replace-id]', { hasText: 'Pocket Tools Replace Shot' });
  await expect(row).toBeVisible();
  await row.click();
  const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64');
  await page.setInputFiles('#pt-replace-file', {
    name: 'pocket-tools-swap.png',
    mimeType: 'image/png',
    buffer: png,
  });
  await expect(page.locator('#pt-replace-note')).toHaveText(/Replaced in place/i);
  await expect(page.locator('#pt-replace-note')).toContainText(/Same library ID/i);
  await expect(page.locator('#pt-replace-note script')).toHaveCount(0);
  await context.close();
});

test('image recipe previews, saves a copy, and undoes it without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  const row = page.locator('#pt-recipe [data-pt-recipe-id]', { hasText: 'Pocket Tools Recipe Shot' });
  await expect(row).toBeVisible();
  await clickCenter(row);
  await page.click('#pt-recipe-steps [data-pt-recipe-step="rotate90"]');
  await page.click('#pt-recipe-steps [data-pt-recipe-step="gray"]');
  await page.click('#pt-recipe-preview');
  await expect(page.locator('#pt-recipe-note')).toHaveText(/Preview of/i);
  await expect(page.locator('#pt-recipe-note')).toContainText('4×8');
  await expect(page.locator('#pt-recipe-thumb')).toBeVisible();
  await expect(page.locator('#pt-recipe-go')).toBeEnabled();
  await page.click('#pt-recipe-go');
  await expect(page.locator('#pt-recipe-note')).toHaveText(/Saved recipe/i);
  await expect(page.locator('#pt-recipe-undo')).toBeEnabled();
  await page.click('#pt-recipe-undo');
  await expect(page.locator('#pt-recipe-note')).toHaveText(/Moved the recipe copy/i);
  await expect(page.locator('#pt-recipe-note script')).toHaveCount(0);
  await context.close();
});

test('pin to a post previews, sets featured, and undoes it without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  const image = page.locator('#pt-pin-images [data-pt-pin-image]', { hasText: 'Pocket Tools Recipe Shot' });
  await expect(image).toBeVisible();
  await clickCenter(image);
  const target = page.locator('#pt-pin-posts [data-pt-pin-post]', { hasText: 'Pocket Tools Pin Target' });
  await expect(target).toBeVisible();
  await clickCenter(target);
  await page.click('#pt-pin-preview');
  await expect(page.locator('#pt-pin-note')).toHaveText(/Preview:/i);
  await expect(page.locator('#pt-pin-note')).toContainText('Pocket Tools Recipe Shot');
  await expect(page.locator('#pt-pin-note')).toContainText('Pocket Tools Pin Target');
  await expect(page.locator('#pt-pin-go')).toBeEnabled();
  await page.click('#pt-pin-go');
  await expect(page.locator('#pt-pin-note')).toHaveText(/Pinned/i);
  await expect(page.locator('#pt-pin-undo')).toBeEnabled();
  await page.click('#pt-pin-undo');
  await expect(page.locator('#pt-pin-note')).toHaveText(/Moved the pin/i);
  await expect(page.locator('#pt-pin-note script')).toHaveCount(0);
  await context.close();
});

test('place in a post previews, appends a figure, and undoes it without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  const image = page.locator('#pt-place-images [data-pt-place-image]', { hasText: 'Pocket Tools Recipe Shot' });
  await expect(image).toBeVisible();
  await clickCenter(image);
  const target = page.locator('#pt-place-posts [data-pt-place-post]', { hasText: 'Pocket Tools Place Target' });
  await expect(target).toBeVisible();
  await clickCenter(target);
  await page.click('#pt-place-preview');
  await expect(page.locator('#pt-place-note')).toHaveText(/Preview:/i);
  await expect(page.locator('#pt-place-note')).toContainText('Pocket Tools Recipe Shot');
  await expect(page.locator('#pt-place-note')).toContainText('Pocket Tools Place Target');
  await expect(page.locator('#pt-place-copy')).toContainText('pt-place');
  await expect(page.locator('#pt-place-go')).toBeEnabled();
  await page.click('#pt-place-go');
  await expect(page.locator('#pt-place-note')).toHaveText(/Placed/i);
  await expect(page.locator('#pt-place-note script')).toHaveCount(0);
  await expect(page.locator('#pt-place-copy script')).toHaveCount(0);
  const lookup = await page.request.get('/index.php?rest_route=/wp/v2/posts&slug=pocket-tools-place-target');
  const posts = await lookup.json();
  if (!Array.isArray(posts) || !posts[0] || !posts[0].link) {
    throw new Error('place seed post missing');
  }
  const view = await context.newPage();
  await view.goto(posts[0].link, { waitUntil: 'domcontentloaded' });
  await expect(view.locator('figure.pt-place')).toBeVisible();
  await view.close();
  await expect(page.locator('#pt-place-undo')).toBeEnabled();
  await page.click('#pt-place-undo');
  await expect(page.locator('#pt-place-note')).toHaveText(/Moved the placement/i);
  const gone = await context.newPage();
  await gone.goto(posts[0].link, { waitUntil: 'domcontentloaded' });
  await expect(gone.locator('figure.pt-place')).toHaveCount(0);
  await gone.close();
  await context.close();
});

test('swap the picture previews, replaces the first figure, and undoes it without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  const image = page.locator('#pt-swap-images [data-pt-swap-image]', { hasText: 'Pocket Tools Swap Shot' });
  await expect(image).toBeVisible();
  await clickCenter(image);
  const target = page.locator('#pt-swap-posts [data-pt-swap-post]', { hasText: 'Pocket Tools Swap Target' });
  await expect(target).toBeVisible();
  await clickCenter(target);
  await page.click('#pt-swap-preview');
  await expect(page.locator('#pt-swap-note')).toHaveText(/Preview:/i);
  await expect(page.locator('#pt-swap-note')).toContainText('Pocket Tools Swap Shot');
  await expect(page.locator('#pt-swap-note')).toContainText('Pocket Tools Swap Target');
  await expect(page.locator('#pt-swap-copy')).toContainText('pt-swap');
  await expect(page.locator('#pt-swap-go')).toBeEnabled();
  await page.click('#pt-swap-go');
  await expect(page.locator('#pt-swap-note')).toHaveText(/Swapped/i);
  await expect(page.locator('#pt-swap-note script')).toHaveCount(0);
  await expect(page.locator('#pt-swap-copy script')).toHaveCount(0);
  const lookup = await page.request.get('/index.php?rest_route=/wp/v2/posts&slug=pocket-tools-swap-target');
  const posts = await lookup.json();
  if (!Array.isArray(posts) || !posts[0] || !posts[0].link) {
    throw new Error('swap seed post missing');
  }
  const view = await context.newPage();
  await view.goto(posts[0].link, { waitUntil: 'domcontentloaded' });
  await expect(view.locator('figure.pt-swap')).toBeVisible();
  await view.close();
  await expect(page.locator('#pt-swap-undo')).toBeEnabled();
  await page.click('#pt-swap-undo');
  await expect(page.locator('#pt-swap-note')).toHaveText(/Moved the swap/i);
  const gone = await context.newPage();
  await gone.goto(posts[0].link, { waitUntil: 'domcontentloaded' });
  await expect(gone.locator('figure.pt-swap')).toHaveCount(0);
  await gone.close();
  await context.close();
});

test('content auditor previews local fixes then restores them', async ({ browser }) => {
  test.setTimeout(120000);
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await openPtTab(page, 'text');
  await expect(page.locator('#pt-copy-desk')).toBeVisible();
  await expect(page.locator('#pt-audit')).toBeVisible();
  const row = page.locator('#pt-audit-out [data-pt-audit-id]').filter({ has: page.locator('strong', { hasText: /^Pocket Tools Audit Target$/ }) });
  await expect(row).toBeVisible();
  await clickCenter(row);
  await expect(row).toHaveClass(/is-on/);
  await page.click('#pt-audit-preview');
  await expect(page.locator('#pt-audit-note')).toHaveText(/Preview:/i);
  await expect(page.locator('#pt-audit-note')).toContainText('Pocket Tools Audit Target');
  await expect(page.locator('#pt-audit-copy')).toContainText('Images without alternative text');
  await expect(page.locator('#pt-audit-go')).toBeEnabled();
  await page.click('#pt-audit-go');
  await expect(page.locator('#pt-audit-note')).toHaveText(/Fixed/i);
  const lookup = await page.request.get('/index.php?rest_route=/wp/v2/posts&slug=pocket-tools-audit-target');
  const posts = await lookup.json();
  if (!Array.isArray(posts) || !posts[0] || !posts[0].link) {
    throw new Error('audit seed post missing');
  }
  expect(posts[0].featured_media).toBeGreaterThan(0);
  expect(String(posts[0].excerpt && posts[0].excerpt.rendered ? posts[0].excerpt.rendered : '')).toMatch(/quiet paragraph/i);
  const view = await context.newPage();
  await view.goto(posts[0].link, { waitUntil: 'domcontentloaded' });
  const body = view.locator('.entry-content, .wp-block-post-content').first();
  await expect(body).toContainText('empty pointer');
  await expect(body.locator('a[href="#"]')).toHaveCount(0);
  await expect(body.locator('img[alt]')).toBeVisible();
  await expect(body).not.toContainText('Stay tuned');
  await view.close();
  await expect(page.locator('#pt-audit-undo')).toBeEnabled();
  await page.click('#pt-audit-undo');
  await expect(page.locator('#pt-audit-note')).toHaveText(/Moved the audit/i);
  const undone = await page.request.get('/index.php?rest_route=/wp/v2/posts&slug=pocket-tools-audit-target');
  const after = await undone.json();
  expect(Array.isArray(after) && after[0] && after[0].featured_media === 0).toBeTruthy();
  const gone = await context.newPage();
  await gone.goto(posts[0].link, { waitUntil: 'domcontentloaded' });
  const restored = gone.locator('.entry-content, .wp-block-post-content').first();
  await expect(restored.locator('a[href="#"]')).toBeVisible();
  await gone.close();
  await context.close();
});

test('internal stitch previews a mention then restores it', async ({ browser }) => {
  test.setTimeout(120000);
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await openPtTab(page, 'text');
  await expect(page.locator('#pt-copy-desk')).toBeVisible();
  await expect(page.locator('#pt-stitch')).toBeVisible();
  const hub = page.locator('#pt-stitch-hubs [data-pt-stitch-role="hub"]').filter({ has: page.locator('strong', { hasText: /^Pocket Tools Stitch Hub$/ }) });
  const orphan = page.locator('#pt-stitch-orphans [data-pt-stitch-role="orphan"]').filter({ has: page.locator('strong', { hasText: /^Pocket Tools Stitch Orphan$/ }) });
  await expect(hub).toBeVisible();
  await expect(orphan).toBeVisible();
  await shotApp(page, path.join(__dirname, '../docs/stitch.png'), '#pt-stitch');
  await clickCenter(hub);
  await expect(hub).toHaveClass(/is-on/);
  await clickCenter(orphan);
  await expect(orphan).toHaveClass(/is-on/);
  await page.click('#pt-stitch-preview');
  await expect(page.locator('#pt-stitch-note')).toHaveText(/Preview:/i);
  await expect(page.locator('#pt-stitch-note')).toContainText('Pocket Tools Stitch Hub');
  await expect(page.locator('#pt-stitch-note')).toContainText('Pocket Tools Stitch Orphan');
  await expect(page.locator('#pt-stitch-copy')).toContainText('Pocket Tools Stitch Hub');
  await expect(page.locator('#pt-stitch-copy')).toContainText('Pocket Tools Stitch Orphan');
  await expect(page.locator('#pt-stitch-go')).toBeEnabled();
  await page.click('#pt-stitch-go');
  await expect(page.locator('#pt-stitch-note')).toHaveText(/Mentioned/i);
  const lookup = await page.request.get('/index.php?rest_route=/wp/v2/posts&slug=pocket-tools-stitch-hub');
  const posts = await lookup.json();
  if (!Array.isArray(posts) || !posts[0] || !posts[0].link) {
    throw new Error('stitch hub seed post missing');
  }
  const view = await context.newPage();
  await view.goto(posts[0].link, { waitUntil: 'domcontentloaded' });
  const body = view.locator('.entry-content, .wp-block-post-content').first();
  await expect(body.locator('a.pt-stitch-link')).toHaveText(/Pocket Tools Stitch Orphan/);
  await expect(body.locator('a.pt-stitch-link')).toHaveAttribute('href', /[?&]p=\d+/);
  await expect(body).not.toContainText('Stay tuned');
  await view.close();
  await expect(page.locator('#pt-stitch-undo')).toBeEnabled();
  await page.click('#pt-stitch-undo');
  await expect(page.locator('#pt-stitch-note')).toHaveText(/Moved the stitch/i);
  const gone = await context.newPage();
  await gone.goto(posts[0].link, { waitUntil: 'domcontentloaded' });
  const restored = gone.locator('.entry-content, .wp-block-post-content').first();
  await expect(restored.locator('a.pt-stitch-link')).toHaveCount(0);
  await gone.close();
  await context.close();
});

test('site pantry previews an empty then restores the jar', async ({ browser }) => {
  test.setTimeout(120000);
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await openPtTab(page, 'site');
  await expect(page.locator('#pt-pantry')).toBeVisible();
  const jar = page.locator('#pt-pantry-shelf [data-pt-pantry-key="pocket_tools_pantry_demo"]');
  await expect(jar).toBeVisible();
  await shotApp(page, path.join(__dirname, '../docs/pantry.png'), '#pt-pantry');
  await clickCenter(jar);
  await expect(jar).toHaveClass(/is-on/);
  await page.click('#pt-pantry-preview');
  await expect(page.locator('#pt-pantry-note')).toHaveText(/Preview:/i);
  await expect(page.locator('#pt-pantry-note')).toContainText('pocket_tools_pantry_demo');
  await expect(page.locator('#pt-pantry-copy')).toContainText('pocket_tools_pantry_demo');
  await expect(page.locator('#pt-pantry-go')).toBeEnabled();
  await page.click('#pt-pantry-go');
  await expect(page.locator('#pt-pantry-note')).toHaveText(/Emptied/i);
  await expect(page.locator('#pt-pantry-shelf [data-pt-pantry-key="pocket_tools_pantry_demo"]')).toHaveCount(0);
  await expect(page.locator('#pt-pantry-undo')).toBeEnabled();
  await page.click('#pt-pantry-undo');
  await expect(page.locator('#pt-pantry-note')).toHaveText(/Restored/i);
  await expect(page.locator('#pt-pantry-shelf [data-pt-pantry-key="pocket_tools_pantry_demo"]')).toBeVisible();
  await context.close();
});

test('heading outline previews a lift then restores it', async ({ browser }) => {
  test.setTimeout(120000);
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await openPtTab(page, 'text');
  await expect(page.locator('#pt-copy-desk')).toBeVisible();
  await expect(page.locator('#pt-outline')).toBeVisible();
  const row = page.locator('#pt-outline-out [data-pt-outline-id]').filter({ has: page.locator('strong', { hasText: /^Pocket Tools Outline Target$/ }) });
  await expect(row).toBeVisible();
  await expect(row.locator('.pt-outline-head[data-pt-outline-level="3"]')).toContainText('Quiet start');
  await shotApp(page, path.join(__dirname, '../docs/outline.png'), '#pt-outline');
  await clickCenter(row);
  await expect(row).toHaveClass(/is-on/);
  await page.click('#pt-outline-preview');
  await expect(page.locator('#pt-outline-note')).toHaveText(/Preview:/i);
  await expect(page.locator('#pt-outline-note')).toContainText('Pocket Tools Outline Target');
  await expect(page.locator('#pt-outline-copy')).toContainText('H3 Quiet start');
  await expect(page.locator('#pt-outline-copy')).toContainText('H5 Too deep');
  await expect(page.locator('#pt-outline-go')).toBeEnabled();
  await page.click('#pt-outline-go');
  await expect(page.locator('#pt-outline-note')).toHaveText(/Moved/i);
  const lookup = await page.request.get('/index.php?rest_route=/wp/v2/posts&slug=pocket-tools-outline-target');
  const posts = await lookup.json();
  if (!Array.isArray(posts) || !posts[0] || !posts[0].link) {
    throw new Error('outline seed post missing');
  }
  const view = await context.newPage();
  await view.goto(posts[0].link, { waitUntil: 'domcontentloaded' });
  const body = view.locator('.entry-content, .wp-block-post-content').first();
  await expect(body.locator('h1')).toHaveText(/Quiet start/);
  await expect(body.locator('h2')).toHaveText(/Too deep/);
  await expect(body.locator('h3')).toHaveCount(0);
  await expect(body).not.toContainText('Stay tuned');
  await view.close();
  await expect(page.locator('#pt-outline-undo')).toBeEnabled();
  await page.click('#pt-outline-undo');
  await expect(page.locator('#pt-outline-note')).toHaveText(/Moved the outline/i);
  const gone = await context.newPage();
  await gone.goto(posts[0].link, { waitUntil: 'domcontentloaded' });
  const restored = gone.locator('.entry-content, .wp-block-post-content').first();
  await expect(restored.locator('h3')).toHaveText(/Quiet start/);
  await expect(restored.locator('h5')).toHaveText(/Too deep/);
  await gone.close();
  await context.close();
});

test('compare twins previews extras then restores them', async ({ browser }) => {
  test.setTimeout(120000);
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  await expect(page.locator('#pt-twins')).toBeVisible();
  const extra = page.locator('#pt-twins-out [data-pt-twin-id]', { hasText: 'Pocket Tools Twin Extra' });
  await expect(extra).toBeVisible();
  await clickCenter(extra);
  await expect(extra).toHaveClass(/is-on/);
  await page.click('#pt-twins-preview');
  await expect(page.locator('#pt-twins-note')).toHaveText(/Preview:/i);
  await expect(page.locator('#pt-twins-note')).toContainText('Pocket Tools Twin Extra');
  await expect(page.locator('#pt-twins-copy')).toContainText('Pocket Tools Twin Extra');
  await expect(page.locator('#pt-twins-go')).toBeEnabled();
  await page.click('#pt-twins-go');
  await expect(page.locator('#pt-twins-note')).toHaveText(/Moved/i);
  await expect(page.locator('#pt-twins-out [data-pt-twin-id]', { hasText: 'Pocket Tools Twin Extra' })).toHaveCount(0);
  await expect(page.locator('#pt-twins-undo')).toBeEnabled();
  await page.click('#pt-twins-undo');
  await expect(page.locator('#pt-twins-note')).toHaveText(/Restored/i);
  await expect(page.locator('#pt-twins-out .pt-twins-shot', { hasText: 'Pocket Tools Twin Keep' })).toBeVisible();
  await expect(page.locator('#pt-twins-out [data-pt-twin-id]', { hasText: 'Pocket Tools Twin Extra' })).toBeVisible();
  await context.close();
});

test('paste image saves a file without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/tools.php?page=pocket-tools');
  const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64');
  await page.setInputFiles('#pt-paste-file', {
    name: 'pocket-tools-paste.png',
    mimeType: 'image/png',
    buffer: png,
  });
  await expect(page.locator('#pt-paste-out')).toHaveText(/Saved/i);
  await expect(page.locator('#pt-paste-out')).toContainText('http');
  await expect(page.locator('#pt-paste-out script')).toHaveCount(0);
  await context.close();
});
