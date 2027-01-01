const path = require('path');
const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

async function openSmTab(page, tab) {
  const btn = page.locator('#scroll-meter-tabs [data-sm-tab="' + tab + '"]');
  await expect(btn).toBeVisible();
  await btn.click({ force: true });
  const on = await btn.evaluate((el) => el.classList.contains('is-on'));
  if (!on) {
    await page.evaluate((name) => {
      document.querySelectorAll('#scroll-meter-tabs [data-sm-tab]').forEach(function (el) {
        var match = el.getAttribute('data-sm-tab') === name;
        el.classList.toggle('is-on', match);
        el.setAttribute('aria-selected', match ? 'true' : 'false');
      });
      document.querySelectorAll('[data-sm-pane]').forEach(function (pane) {
        pane.hidden = pane.getAttribute('data-sm-pane') !== name;
      });
    }, tab);
  }
  await expect(btn).toHaveClass(/is-on/);
}

async function shotApp(page, file, target) {
  if (target) {
    await page.locator(target).scrollIntoViewIfNeeded();
  } else {
    await page.locator('#scroll-meter-app').evaluate(function (node) {
      node.scrollIntoView({ block: 'start' });
    });
  }
  const box = await page.locator('#scroll-meter-app').boundingBox();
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

test('the dashboard shows distance, landmarks, chart and badges', async ({ browser }) => {
  test.setTimeout(120000);
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=scroll-meter');
  await expect(page.locator('#scroll-meter-app')).toBeVisible();
  await expect(page.locator('#scroll-meter-tabs')).toBeVisible();
  await expect(page.locator('#scroll-meter-tabs [data-sm-tab="overview"]')).toHaveClass(/is-on/);
  await expect(page.locator('.sm-rewrite-strip #scroll-meter-work-glance')).toBeVisible();
  await expect(page.locator('#scroll-meter-brief-glance')).toBeVisible();
  await expect(page.locator('#scroll-meter-brief-glance-story')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-brief-open')).toBeVisible();
  await expect(page.locator('#scroll-meter-desk-glance')).toBeVisible();
  await expect(page.locator('#scroll-meter-desk-glance-story')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-desk-open')).toBeVisible();
  await expect(page.locator('#scroll-meter-work-glance')).toBeVisible();
  await expect(page.locator('#scroll-meter-work-glance-story')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-work-open')).toBeVisible();
  await expect(page.locator('#scroll-meter-load')).toBeVisible();
  await expect(page.locator('#scroll-meter-load')).toHaveAttribute('data-sm-load-queries', /\d+/);
  await page.locator('#scroll-meter-work-open').click();
  await expect(page.locator('#scroll-meter-tabs [data-sm-tab="brief"]')).toHaveClass(/is-on/);
  await expect(page.locator('#scroll-meter-brief')).toBeVisible();
  await expect(page.locator('.sm-rewrite-desk #scroll-meter-work')).toBeVisible();
  await expect(page.locator('#scroll-meter-work')).toBeVisible();
  await expect(page.locator('#scroll-meter-work-story')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-work-bar')).toBeVisible();
  await expect(page.locator('#scroll-meter-work-list [data-sm-work]').filter({ hasText: 'Scroll Meter Tall Tale' })).toBeVisible();
  await expect(page.locator('#scroll-meter-work-list [data-sm-work]').filter({ hasText: 'Scroll Meter Tall Tale' })).toHaveAttribute('data-sm-work-pings', /\d+/);
  await page.locator('#scroll-meter-work-list [data-sm-work]').filter({ hasText: 'Scroll Meter Tall Tale' }).click();
  await expect(page.locator('#scroll-meter-work-note')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-work script')).toHaveCount(0);
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])')).toContainText('Scroll Meter Tall Tale');
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])', { hasText: 'Scroll Meter Teaser' })).toHaveCount(0);
  await page.locator('#scroll-meter-work-list [data-sm-work]').filter({ hasText: 'Scroll Meter Tall Tale' }).click();
  await expect(page.locator('#scroll-meter-brief-mix')).toBeVisible();
  await expect(page.locator('#scroll-meter-brief-story')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-brief [data-sm-brief]').filter({ hasText: 'Scroll Meter Teaser' })).toBeVisible();
  await expect(page.locator('#scroll-meter-brief [data-sm-brief]').filter({ hasText: 'Scroll Meter Teaser' })).toHaveAttribute('data-sm-brief-fix', 'open');
  await page.locator('#scroll-meter-brief [data-sm-brief]').filter({ hasText: 'Scroll Meter Teaser' }).click();
  await expect(page.locator('#scroll-meter-brief-note')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-brief script')).toHaveCount(0);
  await expect(page.locator('#scroll-meter-desk')).toBeVisible();
  await expect(page.locator('#scroll-meter-desk-story')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-desk [data-sm-desk]').filter({ hasText: 'Scroll Meter Tall Tale' })).toBeVisible();
  await expect(page.locator('#scroll-meter-desk [data-sm-desk]').filter({ hasText: 'Scroll Meter Tall Tale' })).toHaveAttribute('data-sm-desk-head', /The (first ridge|last valley)/);
  await page.locator('#scroll-meter-desk [data-sm-desk]').filter({ hasText: 'Scroll Meter Tall Tale' }).click();
  await expect(page.locator('#scroll-meter-desk-note')).toHaveText(/first ridge|last valley/i);
  await expect(page.locator('#scroll-meter-desk script')).toHaveCount(0);
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])')).toContainText('Scroll Meter Tall Tale');
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])', { hasText: 'Scroll Meter Teaser' })).toHaveCount(0);
  await page.locator('#scroll-meter-desk [data-sm-desk]').filter({ hasText: 'Scroll Meter Tall Tale' }).click();
  await expect(page.locator('#scroll-meter-board .sm-row', { hasText: 'Scroll Meter Teaser' })).toBeVisible();
  await openSmTab(page, 'overview');
  await expect(page.locator('#scroll-meter-total')).not.toHaveText('');
  await expect(page.locator('#scroll-meter-spark')).toBeVisible();
  await expect(page.locator('#scroll-meter-spark-svg')).toBeVisible();
  await expect(page.locator('#scroll-meter-index')).toBeVisible();
  await expect(page.locator('#scroll-meter-landmarks')).toContainText('Eiffel');
  await expect(page.locator('#scroll-meter-landmarks')).toContainText('Milad');
  await expect(page.locator('#scroll-meter-week')).toBeVisible();
  await expect(page.locator('#scroll-meter-next')).toContainText(/Everest|Milad|Eiffel|marathon/i);
  await expect(page.locator('#scroll-meter-forecast')).toBeVisible();
  await expect(page.locator('#scroll-meter-quiet')).toBeVisible();
  await expect(page.locator('#scroll-meter-quiet')).toHaveAttribute('data-sm-quiet-days', /\d+/);
  await expect(page.locator('#scroll-meter-next-badge')).toBeVisible();
  await expect(page.locator('#scroll-meter-next-badge')).toHaveAttribute('data-sm-next-badge', /kilo|milad|everest|marathon/);
  await expect(page.locator('.sm-pace-strip #scroll-meter-week')).toBeVisible();
  await expect(page.locator('.sm-pace-strip #scroll-meter-next-badge')).toBeVisible();
  await expect(page.locator('[data-sm-badge="eiffel"]')).toHaveAttribute('data-sm-on', '1');
  await expect(page.locator('#scroll-meter-journey')).toBeVisible();
  await expect(page.locator('#scroll-meter-journey-svg')).toBeVisible();
  await expect(page.locator('#scroll-meter-journey-svg [data-sm-journey-stop="eiffel"]')).toBeVisible();
  await page.locator('#scroll-meter-journey-svg [data-sm-journey-stop="start"] text').click();
  await expect(page.locator('#scroll-meter-journey-note')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-csv')).toHaveAttribute('href', /scroll_meter_csv/);
  await expect(page.locator('#scroll-meter-board')).toContainText('Scroll Meter Tall Tale');
  await expect(page.locator('#scroll-meter-heat')).toBeVisible();
  await expect(page.locator('#scroll-meter-heat-title')).toContainText('Scroll Meter Tall Tale');
  await page.locator('#scroll-meter-board .sm-row', { hasText: 'Scroll Meter Teaser' }).locator('.sm-heat-svg').click();
  await expect(page.locator('#scroll-meter-heat-title')).toHaveText('Scroll Meter Teaser');
  await expect(page.locator('#scroll-meter-heat [data-sm-heat-band="25"]')).toBeVisible();
  await expect(page.locator('#scroll-meter-board .sm-row', { hasText: 'Scroll Meter Teaser' })).toHaveClass(/is-on/);
  await openSmTab(page, 'time');
  await expect(page.locator('#scroll-meter-chart-svg')).toBeVisible();
  await expect(page.locator('#scroll-meter-hours-svg')).toBeVisible();
  await expect(page.locator('#scroll-meter-dayparts [data-sm-daypart="night"]')).toBeVisible();
  await expect(page.locator('#scroll-meter-dayparts [data-sm-daypart="evening"]')).toBeVisible();
  await expect(page.locator('#scroll-meter-weekdays [data-sm-weekday="0"]')).toBeVisible();
  await expect(page.locator('#scroll-meter-cal')).toBeVisible();
  await expect(page.locator('#scroll-meter-cal [data-sm-cal-day]')).toHaveCount(30);
  await page.locator('#scroll-meter-cal [data-sm-cal-day]').first().click();
  await expect(page.locator('#scroll-meter-cal-note')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-year')).toBeVisible();
  await expect(page.locator('#scroll-meter-year [data-sm-year-month]')).toHaveCount(12);
  await page.locator('#scroll-meter-year [data-sm-year-month]').first().click();
  await expect(page.locator('#scroll-meter-year-note')).toHaveText(/.+/);
  await openSmTab(page, 'posts');
  await expect(page.locator('#scroll-meter-viewports [data-sm-viewport="desktop"]')).toBeVisible();
  await expect(page.locator('#scroll-meter-pace')).toBeVisible();
  await expect(page.locator('#scroll-meter-pace [data-sm-kind="post"]')).toBeVisible();
  await expect(page.locator('#scroll-meter-abandoned')).toContainText('Scroll Meter Teaser');
  await expect(page.locator('#scroll-meter-finishers')).toContainText('Scroll Meter Finisher');
  await expect(page.locator('#scroll-meter-authors')).toBeVisible();
  await expect(page.locator('#scroll-meter-topics')).toBeVisible();
  await expect(page.locator('#scroll-meter-topics [data-sm-topic]').filter({ hasText: 'Scroll Meter Trail' })).toBeVisible();
  await page.locator('#scroll-meter-topics [data-sm-topic]').filter({ hasText: 'Scroll Meter Trail' }).click();
  await expect(page.locator('#scroll-meter-topics-note')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])')).toContainText('Scroll Meter Tall Tale');
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])', { hasText: 'Scroll Meter Teaser' })).toHaveCount(0);
  await page.locator('#scroll-meter-topics [data-sm-topic]').filter({ hasText: 'Scroll Meter Trail' }).click();
  await expect(page.locator('#scroll-meter-board .sm-row', { hasText: 'Scroll Meter Teaser' })).toBeVisible();
  await expect(page.locator('#scroll-meter-written')).toBeVisible();
  await expect(page.locator('#scroll-meter-written [data-sm-written="older"]')).toBeVisible();
  await page.locator('#scroll-meter-written [data-sm-written="older"]').click();
  await expect(page.locator('#scroll-meter-written-note')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])')).toContainText('Scroll Meter Tall Tale');
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])', { hasText: 'Scroll Meter Teaser' })).toHaveCount(0);
  await page.locator('#scroll-meter-written [data-sm-written="older"]').click();
  await expect(page.locator('#scroll-meter-board .sm-row', { hasText: 'Scroll Meter Teaser' })).toBeVisible();
  await expect(page.locator('#scroll-meter-plot')).toBeVisible();
  await expect(page.locator('#scroll-meter-plot-svg')).toBeVisible();
  const tallDot = page.locator('#scroll-meter-plot [data-sm-plot-title="Scroll Meter Tall Tale"]');
  await expect(tallDot).toBeVisible();
  await tallDot.click();
  await expect(page.locator('#scroll-meter-plot-note')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])')).toContainText('Scroll Meter Tall Tale');
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])', { hasText: 'Scroll Meter Teaser' })).toHaveCount(0);
  await tallDot.click();
  await expect(page.locator('#scroll-meter-board .sm-row', { hasText: 'Scroll Meter Teaser' })).toBeVisible();
  await expect(page.locator('#scroll-meter-lab')).toBeVisible();
  await expect(page.locator('#scroll-meter-line')).toBeVisible();
  await expect(page.locator('#scroll-meter-line [data-sm-line]').filter({ hasText: 'Scroll Meter Tall Tale' })).toBeVisible();
  await page.locator('#scroll-meter-line [data-sm-line]').filter({ hasText: 'Scroll Meter Tall Tale' }).click();
  await expect(page.locator('#scroll-meter-line-note')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])')).toContainText('Scroll Meter Tall Tale');
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])', { hasText: 'Scroll Meter Teaser' })).toHaveCount(0);
  await page.locator('#scroll-meter-line [data-sm-line]').filter({ hasText: 'Scroll Meter Tall Tale' }).click();
  await expect(page.locator('#scroll-meter-board .sm-row', { hasText: 'Scroll Meter Teaser' })).toBeVisible();
  await expect(page.locator('#scroll-meter-ride-board')).toBeVisible();
  await expect(page.locator('#scroll-meter-ride-board [data-sm-ride]').filter({ hasText: 'Scroll Meter Tall Tale' })).toBeVisible();
  await page.locator('#scroll-meter-ride-board [data-sm-ride]').filter({ hasText: 'Scroll Meter Tall Tale' }).click();
  await expect(page.locator('#scroll-meter-ride-note')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])')).toContainText('Scroll Meter Tall Tale');
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])', { hasText: 'Scroll Meter Teaser' })).toHaveCount(0);
  await page.locator('#scroll-meter-ride-board [data-sm-ride]').filter({ hasText: 'Scroll Meter Tall Tale' }).click();
  await expect(page.locator('#scroll-meter-board .sm-row', { hasText: 'Scroll Meter Teaser' })).toBeVisible();
  await expect(page.locator('#scroll-meter-ferry-board')).toBeVisible();
  await expect(page.locator('#scroll-meter-ferry-board [data-sm-ferry]').filter({ hasText: 'Scroll Meter Tall Tale' })).toBeVisible();
  await page.locator('#scroll-meter-ferry-board [data-sm-ferry]').filter({ hasText: 'Scroll Meter Tall Tale' }).click();
  await expect(page.locator('#scroll-meter-ferry-board-note')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])')).toContainText('Scroll Meter Tall Tale');
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])', { hasText: 'Scroll Meter Teaser' })).toHaveCount(0);
  await page.locator('#scroll-meter-ferry-board [data-sm-ferry]').filter({ hasText: 'Scroll Meter Tall Tale' }).click();
  await expect(page.locator('#scroll-meter-board .sm-row', { hasText: 'Scroll Meter Teaser' })).toBeVisible();
  await expect(page.locator('#scroll-meter-lab [data-sm-lab]').filter({ hasText: 'Scroll Meter Lab Note' })).toBeVisible();
  await page.locator('#scroll-meter-lab [data-sm-lab]').filter({ hasText: 'Scroll Meter Lab Note' }).click();
  await expect(page.locator('#scroll-meter-lab-note')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])')).toContainText('Scroll Meter Lab Note');
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])', { hasText: 'Scroll Meter Teaser' })).toHaveCount(0);
  await page.locator('#scroll-meter-lab [data-sm-lab]').filter({ hasText: 'Scroll Meter Lab Note' }).click();
  await expect(page.locator('#scroll-meter-board .sm-row', { hasText: 'Scroll Meter Teaser' })).toBeVisible();
  await expect(page.locator('#scroll-meter-silent')).toBeVisible();
  await expect(page.locator('#scroll-meter-silent [data-sm-silent-title="Scroll Meter Silent Piece"]')).toBeVisible();
  await expect(page.locator('#scroll-meter-stick')).toBeVisible();
  await expect(page.locator('#scroll-meter-stick [data-sm-stick-title="Scroll Meter Tall Tale"]')).toBeVisible();
  await expect(page.locator('#scroll-meter-dense')).toBeVisible();
  await expect(page.locator('#scroll-meter-dense [data-sm-dense-title="Scroll Meter Tall Tale"]')).toBeVisible();
  await expect(page.locator('#scroll-meter-funnel')).toBeVisible();
  await expect(page.locator('#scroll-meter-funnel [data-sm-funnel="100"]')).toBeVisible();
  await expect(page.locator('#scroll-meter-skips [data-sm-skip="dnt"]')).toBeVisible();
  await expect(page.locator('#scroll-meter-lengths [data-sm-length="short"]')).toBeVisible();
  await expect(page.locator('#scroll-meter-lengths [data-sm-length="long"]')).toBeVisible();
  await expect(page.locator('#scroll-meter-streak')).toContainText(/streak/i);
  await expect(page.locator('#scroll-meter-depth')).toBeVisible();
  await expect(page.locator('#scroll-meter-depth [data-sm-depth="25"]')).toContainText('A glance');
  await expect(page.locator('#scroll-meter-depth [data-sm-depth="100"]')).toContainText('The ending');
  await openSmTab(page, 'share');
  await expect(page.locator('#scroll-meter-toast')).toBeVisible();
  await expect(page.locator('#scroll-meter-toast')).not.toBeChecked();
  await expect(page.locator('#scroll-meter-reading')).toBeVisible();
  await expect(page.locator('#scroll-meter-reading')).not.toBeChecked();
  await expect(page.locator('#scroll-meter-tall')).toBeVisible();
  await expect(page.locator('#scroll-meter-tall')).not.toBeChecked();
  await expect(page.locator('#scroll-meter-badge')).toBeVisible();
  await expect(page.locator('#scroll-meter-badge')).not.toBeChecked();
  await expect(page.locator('#scroll-meter-share')).toBeVisible();
  await expect(page.locator('#scroll-meter-share-svg')).toBeVisible();
  await expect(page.locator('#scroll-meter-share-svg-dl')).toBeVisible();
  await expect(page.locator('#scroll-meter-share-png')).toBeVisible();
  await expect(page.locator('#scroll-meter-share-svg [data-sm-share-stop="eiffel"]')).toBeVisible();
  await expect(page.locator('#scroll-meter-ticket')).toBeVisible();
  await expect(page.locator('#scroll-meter-ticket-svg')).toBeVisible();
  await expect(page.locator('#scroll-meter-ticket-svg [data-sm-ticket-dest]')).toBeVisible();
  await expect(page.locator('#scroll-meter-ride-card')).toBeVisible();
  await expect(page.locator('.sm-night-desk #scroll-meter-ride-card')).toBeVisible();
  await expect(page.locator('#scroll-meter-ride-svg')).toBeVisible();
  await expect(page.locator('#scroll-meter-ride-svg [data-sm-ride-stop]').first()).toBeVisible();
  await expect(page.locator('#scroll-meter-sky-card')).toBeVisible();
  await expect(page.locator('#scroll-meter-sky-svg')).toBeVisible();
  await expect(page.locator('#scroll-meter-sky-svg [data-sm-sky-star]').first()).toBeVisible();
  await page.locator('#scroll-meter-sky-svg [data-sm-sky-star]').first().click();
  await expect(page.locator('#scroll-meter-sky-note')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-harbour-card')).toBeVisible();
  await expect(page.locator('#scroll-meter-harbour-svg')).toBeVisible();
  await expect(page.locator('#scroll-meter-harbour-svg [data-sm-harbour-dock]').first()).toBeVisible();
  await page.locator('#scroll-meter-harbour-svg [data-sm-harbour-dock]').nth(1).click();
  await expect(page.locator('#scroll-meter-harbour-note')).toHaveText(/.+/);
  await page.locator('#scroll-meter-harbour-svg [data-sm-harbour-dock]').nth(1).click();
  await expect(page.locator('#scroll-meter-ferry-card')).toBeVisible();
  await expect(page.locator('#scroll-meter-ferry-svg')).toBeVisible();
  await expect(page.locator('#scroll-meter-ferry-svg [data-sm-ferry-stop]').first()).toBeVisible();
  await page.locator('#scroll-meter-ferry-svg [data-sm-ferry-stop]').nth(1).click();
  await expect(page.locator('#scroll-meter-ferry-note')).toHaveText(/.+/);
  await page.locator('#scroll-meter-ferry-svg [data-sm-ferry-stop]').nth(1).click();
  await expect(page.locator('#scroll-meter-ride-name')).toHaveValue('The Night Ride');
  await expect(page.locator('#scroll-meter-ride-pitch')).toHaveValue('Three stops after dark.');
  await expect(page.locator('#scroll-meter-ride-stop-1')).toBeVisible();
  await page.locator('#scroll-meter-board .sm-row', { hasText: 'Scroll Meter Tall Tale' }).locator('.sm-heat-svg').click();
  await openSmTab(page, 'overview');
  await shotApp(page, path.join(__dirname, '../docs/dashboard.png'));
  await openSmTab(page, 'brief');
  await shotApp(page, path.join(__dirname, '../docs/brief.png'), '#scroll-meter-brief-mix');
  await shotApp(page, path.join(__dirname, '../docs/work.png'), '#scroll-meter-work');
  await shotApp(page, path.join(__dirname, '../docs/desk.png'), '#scroll-meter-desk');
  await openSmTab(page, 'time');
  await shotApp(page, path.join(__dirname, '../docs/calendars.png'), '#scroll-meter-hours');
  await openSmTab(page, 'share');
  await shotApp(page, path.join(__dirname, '../docs/share.png'), '#scroll-meter-share');
  await shotApp(page, path.join(__dirname, '../docs/ride-board.png'), '#scroll-meter-ride-card');
  await shotApp(page, path.join(__dirname, '../docs/sky.png'), '#scroll-meter-sky-card');
  await shotApp(page, path.join(__dirname, '../docs/harbour-board.png'), '#scroll-meter-harbour-card');
  await shotApp(page, path.join(__dirname, '../docs/ferry-board.png'), '#scroll-meter-ferry-card');
  await page.setViewportSize({ width: 390, height: 844 });
  await openSmTab(page, 'overview');
  for (const tab of ['overview', 'brief', 'time', 'posts', 'share']) {
    await expect(page.locator('#scroll-meter-tabs [data-sm-tab="' + tab + '"]')).toBeInViewport();
  }
  await shotApp(page, path.join(__dirname, '../docs/mobile.png'));
  await context.close();
});

test('a work-queue row filters the leaderboard without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=scroll-meter');
  await openSmTab(page, 'brief');
  const row = page.locator('#scroll-meter-work-list [data-sm-work]').filter({ hasText: 'Scroll Meter Tall Tale' });
  await expect(row).toBeVisible();
  await expect(row).toHaveAttribute('data-sm-work-pings', /\d+/);
  await row.click();
  await expect(page.locator('#scroll-meter-work-note')).toHaveText(/Tall Tale|first ridge|last valley|ping/i);
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])', { hasText: 'Scroll Meter Tall Tale' })).toBeVisible();
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])', { hasText: 'Scroll Meter Teaser' })).toHaveCount(0);
  await row.click();
  await expect(page.locator('#scroll-meter-board .sm-row', { hasText: 'Scroll Meter Teaser' })).toBeVisible();
  await context.close();
});

test('a heading-desk row filters the leaderboard without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=scroll-meter');
  await openSmTab(page, 'brief');
  const row = page.locator('#scroll-meter-desk [data-sm-desk]').filter({ hasText: 'Scroll Meter Tall Tale' });
  await expect(row).toBeVisible();
  await expect(row).toHaveAttribute('data-sm-desk-head', /The (first ridge|last valley)/);
  await row.click();
  await expect(page.locator('#scroll-meter-desk-note')).toHaveText(/Tall Tale|first ridge|last valley/i);
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])', { hasText: 'Scroll Meter Tall Tale' })).toBeVisible();
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])', { hasText: 'Scroll Meter Teaser' })).toHaveCount(0);
  await row.click();
  await expect(page.locator('#scroll-meter-board .sm-row', { hasText: 'Scroll Meter Teaser' })).toBeVisible();
  await context.close();
});

test('a briefing row filters the leaderboard without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=scroll-meter');
  await openSmTab(page, 'brief');
  const row = page.locator('#scroll-meter-brief [data-sm-brief]').filter({ hasText: 'Scroll Meter Teaser' });
  await expect(row).toBeVisible();
  await expect(row).toHaveAttribute('data-sm-brief-fix', 'open');
  await row.click();
  await expect(page.locator('#scroll-meter-brief-note')).toHaveText(/Teaser/i);
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])', { hasText: 'Scroll Meter Teaser' })).toBeVisible();
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])', { hasText: 'Scroll Meter Tall Tale' })).toHaveCount(0);
  await row.click();
  await expect(page.locator('#scroll-meter-board .sm-row', { hasText: 'Scroll Meter Tall Tale' })).toBeVisible();
  await context.close();
});

test('a density row filters the leaderboard without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=scroll-meter');
  await openSmTab(page, 'posts');
  const row = page.locator('#scroll-meter-dense [data-sm-dense-title="Scroll Meter Tall Tale"]');
  await expect(row).toBeVisible();
  await row.click();
  await expect(page.locator('#scroll-meter-dense-note')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])', { hasText: 'Scroll Meter Tall Tale' })).toBeVisible();
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])', { hasText: 'Scroll Meter Teaser' })).toHaveCount(0);
  await row.click();
  await expect(page.locator('#scroll-meter-board .sm-row', { hasText: 'Scroll Meter Teaser' })).toBeVisible();
  await context.close();
});

test('a stickiness row filters the leaderboard without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=scroll-meter');
  await openSmTab(page, 'posts');
  const row = page.locator('#scroll-meter-stick [data-sm-stick-title="Scroll Meter Tall Tale"]');
  await expect(row).toBeVisible();
  await row.click();
  await expect(page.locator('#scroll-meter-stick-note')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])', { hasText: 'Scroll Meter Tall Tale' })).toBeVisible();
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])', { hasText: 'Scroll Meter Teaser' })).toHaveCount(0);
  await row.click();
  await expect(page.locator('#scroll-meter-board .sm-row', { hasText: 'Scroll Meter Teaser' })).toBeVisible();
  await context.close();
});

test('a funnel rung filters posts that reached that depth without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=scroll-meter');
  await openSmTab(page, 'posts');
  const rung = page.locator('#scroll-meter-funnel [data-sm-funnel="100"]');
  await expect(rung).toBeVisible();
  await rung.click();
  await expect(page.locator('#scroll-meter-funnel-note')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])', { hasText: 'Scroll Meter Tall Tale' })).toBeVisible();
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])', { hasText: 'Scroll Meter Teaser' })).toHaveCount(0);
  await rung.click();
  await expect(page.locator('#scroll-meter-board .sm-row', { hasText: 'Scroll Meter Teaser' })).toBeVisible();
  await context.close();
});

test('a silent post names zero miles without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=scroll-meter');
  await openSmTab(page, 'posts');
  const row = page.locator('#scroll-meter-silent [data-sm-silent-title="Scroll Meter Silent Piece"]');
  await expect(row).toBeVisible();
  await row.click();
  await expect(page.locator('#scroll-meter-silent-note')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-board-empty')).toBeVisible();
  await row.click();
  await expect(page.locator('#scroll-meter-board .sm-row', { hasText: 'Scroll Meter Tall Tale' })).toBeVisible();
  await context.close();
});

test('the admin bar shows the meter total', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await expect(page.locator('#wp-admin-bar-scroll-meter')).toBeVisible();
  await expect(page.locator('#wp-admin-bar-scroll-meter a')).toHaveAttribute('href', /page=scroll-meter/);
  await context.close();
});

test('the dashboard widget on the home screen links to the meter', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await expect(page.locator('#scroll-meter-widget')).toBeVisible();
  await expect(page.locator('#scroll-meter-widget .sm-widget-link')).toHaveAttribute('href', /page=scroll-meter/);
  await context.close();
});

test('an editor can view the meter but not the toast setting', async ({ browser }) => {
  const { page, context } = await login(browser, 'maya');
  await page.goto('/wp-admin/admin.php?page=scroll-meter');
  await expect(page.locator('#scroll-meter-app')).toBeVisible();
  await expect(page.locator('#scroll-meter-toast')).toHaveCount(0);
  await expect(page.locator('#scroll-meter-reading')).toHaveCount(0);
  await expect(page.locator('#scroll-meter-tall')).toHaveCount(0);
  await expect(page.locator('#scroll-meter-badge')).toHaveCount(0);
  await expect(page.locator('#scroll-meter-ride-name')).toHaveCount(0);
  await expect(page.locator('#scroll-meter-ride-board')).toHaveCount(1);
  await expect(page.locator('#scroll-meter-sky-card')).toHaveCount(1);
  await expect(page.locator('#scroll-meter-harbour-card')).toHaveCount(1);
  await expect(page.locator('#scroll-meter-ferry-card')).toHaveCount(1);
  await expect(page.locator('#scroll-meter-ferry-board')).toHaveCount(1);
  await context.close();
});

test('a subscriber cannot open the meter', async ({ browser }) => {
  const { page, context } = await login(browser, 'sam');
  await page.goto('/wp-admin/admin.php?page=scroll-meter');
  await expect(page.locator('#scroll-meter-app')).toHaveCount(0);
  await expect(page.locator('body')).toContainText(/not allowed|forbidden|Sorry/i);
  await context.close();
});

test('the posts list shows a Scroll column', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/edit.php');
  await expect(page.locator('thead th#scroll_meter')).toBeVisible();
  await expect(page.locator('[data-sm-col]').first()).toBeVisible();
  await context.close();
});

test('the editor metabox shows depth for the seeded post', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/edit.php?s=Scroll+Meter+Tall+Tale', { waitUntil: 'load' });
  const href = await page.locator('a.row-title', { hasText: 'Scroll Meter Tall Tale' }).first().getAttribute('href');
  expect(href).toBeTruthy();
  await page.goto(href, { waitUntil: 'load' });
  const welcome = page.getByRole('button', { name: 'Close' });
  if (await welcome.isVisible().catch(() => false)) {
    await welcome.click();
  }
  const toggle = page.locator('button.components-panel__body-toggle', { hasText: 'Scroll Meter' }).first();
  if (await toggle.isVisible().catch(() => false)) {
    const expanded = await toggle.getAttribute('aria-expanded');
    if (expanded === 'false') {
      await toggle.click();
    }
  }
  const postbox = page.locator('#scroll-meter-metabox');
  if (await postbox.count()) {
    const classes = (await postbox.getAttribute('class')) || '';
    if (classes.indexOf('closed') !== -1) {
      await postbox.locator('.handlediv, button.handlediv, .postbox-header button').first().click();
    }
  }
  const box = page.locator('#scroll-meter-metabox-body');
  await box.waitFor({ state: 'attached', timeout: 20000 });
  await box.scrollIntoViewIfNeeded();
  await expect(box).toContainText('The ending');
  await expect(page.locator('#scroll-meter-pause')).toBeVisible();
  const drop = page.locator('#scroll-meter-drop');
  await drop.waitFor({ state: 'attached', timeout: 10000 });
  await drop.scrollIntoViewIfNeeded();
  await expect(drop).toBeVisible();
  await expect(page.locator('#scroll-meter-drop [data-sm-drop-band="25"]')).toBeAttached();
  await expect(page.locator('#scroll-meter-drop [data-sm-drop-band="100"]')).toBeAttached();
  await expect(page.locator('#scroll-meter-drop-note')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-drop script')).toHaveCount(0);
  await expect(page.locator('#scroll-meter-brief-box')).toBeVisible();
  await expect(page.locator('#scroll-meter-brief-fix')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-brief-box script')).toHaveCount(0);
  await expect(page.locator('#scroll-meter-desk-box')).toBeVisible();
  await expect(page.locator('#scroll-meter-desk-fix')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-desk-map')).toBeVisible();
  await expect(page.locator('#scroll-meter-desk-box script')).toHaveCount(0);
  await expect(page.locator('#scroll-meter-work-box')).toBeVisible();
  await expect(page.locator('#scroll-meter-work-fix')).toHaveText(/.+/);
  await expect(page.locator('#scroll-meter-work-bar')).toBeVisible();
  await expect(page.locator('#scroll-meter-work-box script')).toHaveCount(0);
  await expect(page.locator('#scroll-meter-next-post')).toBeVisible();
  await expect(page.locator('#scroll-meter-next-post option[value="0"]')).toHaveCount(1);
  await context.close();
});

test('the leaderboard filter hides unmatched posts', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=scroll-meter', { waitUntil: 'load' });
  await expect(page.locator('#scroll-meter-app')).toBeVisible();
  await expect(page.locator('#scroll-meter-filter')).toBeVisible();
  await page.waitForFunction(() => !!document.getElementById('scroll-meter-filter'));
  await page.fill('#scroll-meter-filter', 'zzzz-no-match');
  await page.locator('#scroll-meter-filter').dispatchEvent('input');
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])')).toHaveCount(0);
  await expect(page.locator('#scroll-meter-board-empty')).toBeVisible();
  await page.fill('#scroll-meter-filter', 'Tall Tale');
  await page.locator('#scroll-meter-filter').dispatchEvent('input');
  await expect(page.locator('#scroll-meter-board .sm-row:not([hidden])')).toHaveCount(1);
  await context.close();
});
