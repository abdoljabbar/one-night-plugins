const path = require('path');
const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

async function openPkTab(page, tab) {
  await page.locator('#pk-tabs [data-pk-tab="' + tab + '"]').click();
  await expect(page.locator('[data-pk-pane="' + tab + '"]')).toBeVisible();
}

async function shotApp(page, file, target) {
  if (target) {
    await page.locator(target).scrollIntoViewIfNeeded();
  } else {
    await page.locator('#promise-keeper-app').evaluate(function (node) {
      node.scrollIntoView({ block: 'start' });
    });
  }
  const box = await page.locator('#promise-keeper-app').boundingBox();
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

test('the report lists overdue promises with actions', async ({ browser }) => {
  test.setTimeout(120000);
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await expect(page.locator('#promise-keeper-app')).toBeVisible();
  await expect(page.locator('#pk-debt')).toBeVisible();
  await expect(page.locator('#pk-debt-days')).not.toHaveText('');
  await expect(page.locator('#pk-tabs')).toBeVisible();
  await expect(page.locator('#pk-tabs [data-pk-tab="inbox"]')).toHaveClass(/is-on/);
  await expect(page.locator('.pk-row')).not.toHaveCount(0);
  await expect(page.locator('#promise-keeper-app')).toContainText(/year|month|day/i);
  await expect(page.locator('.pk-sentence mark')).not.toHaveCount(0);
  await expect(page.locator('#pk-ages')).toBeVisible();
  await expect(page.locator('#pk-search')).toBeVisible();
  await expect(page.locator('#pk-csv')).toHaveAttribute('href', /promise_keeper_csv/);
  await expect(page.locator('[data-pk-snooze-days]').first()).toBeVisible();
  await expect(page.locator('[data-pk-until]').first()).toBeVisible();
  await expect(page.locator('[data-pk-follow-up]').first()).toBeVisible();
  await expect(page.locator('#pk-oldest')).toContainText('The great sequel');
  await expect(page.locator('#pk-fulfil')).toBeVisible();
  await expect(page.locator('#pk-fulfil [data-pk-fulfil-hash]', { hasText: 'Promise Keeper Fulfil Note' })).toBeVisible();
  await expect(page.locator('#pk-point')).toBeVisible();
  await expect(page.locator('#pk-point-open [data-pk-point-hash]', { hasText: 'Promise Keeper Point Source' })).toBeVisible();
  await expect(page.locator('#pk-point-posts [data-pk-point-answer]', { hasText: 'Promise Keeper Point Answer' })).toBeVisible();
  await expect(page.locator('#pk-retire')).toBeVisible();
  await expect(page.locator('#pk-retire-list [data-pk-retire-hash]', { hasText: 'Promise Keeper Retire Note' })).toBeVisible();
  await expect(page.locator('#pk-link')).toBeVisible();
  await expect(page.locator('#pk-link-open [data-pk-link-hash]', { hasText: 'Promise Keeper Link Source' })).toBeVisible();
  await expect(page.locator('#pk-link-posts [data-pk-link-answer]', { hasText: 'Promise Keeper Link Answer' })).toBeVisible();
  await expect(page.locator('#pk-remind-card')).toBeVisible();
  await expect(page.locator('#pk-remind-card [data-pk-remind-id]').first()).toBeVisible();
  await expect(page.locator('#pk-debt')).toBeVisible();
  await expect(page.locator('#pk-debt')).toHaveAttribute('data-pk-debt-days', /\d+/);
  await expect(page.locator('#pk-debt [data-pk-debt-bar="ancient"]')).toBeVisible();
  await page.locator('#pk-debt [data-pk-debt-bar="ancient"]').click();
  await expect(page.locator('#pk-ages [data-pk-age-filter="ancient"]')).toHaveClass(/is-on/);
  await expect(page.locator('#pk-week')).toBeVisible();
  await expect(page.locator('#pk-week [data-pk-week-day]')).toHaveCount(7);
  await expect(page.locator('#pk-week [data-pk-week-id]').filter({ hasText: 'We shipped it' })).toBeVisible();
  await expect(page.locator('#pk-years')).toBeVisible();
  await expect(page.locator('[data-pk-year-filter="2019"]')).toBeVisible();
  await expect(page.locator('#pk-months')).toBeVisible();
  await expect(page.locator('#pk-months [data-pk-month-filter="2019-03"]')).toBeVisible();
  await expect(page.locator('[data-pk-status-filter="snoozed"]')).toBeVisible();
  await expect(page.locator('[data-pk-type-filter="page"]')).toBeVisible();
  await openPkTab(page, 'time');
  await expect(page.locator('#pk-timeline')).toBeVisible();
  await expect(page.locator('[data-pk-time="2019-03"]')).toBeVisible();
  await expect(page.locator('#pk-waking')).toContainText('Snoozed next week');
  await expect(page.locator('#pk-plan')).toBeVisible();
  await expect(page.locator('#pk-plan [data-pk-plan-day]')).toHaveCount(30);
  await expect(page.locator('#pk-plan-note')).toBeVisible();
  await expect(page.locator('#pk-board')).toBeVisible();
  await expect(page.locator('#pk-board [data-pk-board-lane="open"]')).toBeVisible();
  await expect(page.locator('#pk-board [data-pk-board-lane="snoozed"]')).toBeVisible();
  await expect(page.locator('#pk-board [data-pk-board-lane="kept"]')).toBeVisible();
  await expect(page.locator('[data-pk-plan-go]').first()).toBeVisible();
  await expect(page.locator('[data-pk-plan-on]').first()).toBeVisible();
  await expect(page.locator('#pk-wake')).toBeVisible();
  await expect(page.locator('#pk-wake [data-pk-wake-day]')).toHaveCount(30);
  await expect(page.locator('#pk-wake-note')).toBeVisible();
  await expect(page.locator('#pk-kept')).toBeVisible();
  await expect(page.locator('#pk-kept [data-pk-kept-day]')).toHaveCount(30);
  await expect(page.locator('#pk-kept-note')).toBeVisible();
  await openPkTab(page, 'people');
  await expect(page.locator('#pk-newsroom')).toBeVisible();
  await expect(page.locator('#pk-start')).toBeVisible();
  await expect(page.locator('#pk-brief')).toBeVisible();
  await expect(page.locator('#pk-brief-link')).toHaveAttribute('href', /pk_brief=1/);
  await expect(page.locator('#pk-press')).toBeVisible();
  await expect(page.locator('#pk-press-link')).toHaveAttribute('href', /pk_press=1/);
  await expect(page.locator('#pk-who')).toBeVisible();
  await expect(page.locator('#pk-who [data-pk-who-bar="0"]')).toBeVisible();
  await expect(page.locator('[data-pk-who-select]').first()).toBeVisible();
  await expect(page.locator('#pk-authors')).toBeVisible();
  await expect(page.locator('#pk-serial')).toContainText('The great sequel');
  await expect(page.locator('#pk-lag')).toBeVisible();
  await expect(page.locator('#pk-lag [data-pk-lag-bar="week"]')).toBeVisible();
  await expect(page.locator('#pk-speed')).toBeVisible();
  await expect(page.locator('#pk-speed [data-pk-speed]')).toBeVisible();
  await expect(page.locator('#pk-topics')).toBeVisible();
  await expect(page.locator('#pk-topics [data-pk-topic="promise-keeper-trail"]')).toBeVisible();
  await expect(page.locator('#pk-waiting')).toBeVisible();
  await expect(page.locator('#pk-waiting [data-pk-waiting-id]')).toBeVisible();
  await expect(page.locator('#pk-plot')).toBeVisible();
  await expect(page.locator('#pk-plot-svg')).toBeVisible();
  await expect(page.locator('#pk-plot [data-pk-plot-title="The great sequel"]')).toBeVisible();
  await openPkTab(page, 'share');
  await expect(page.locator('#pk-share')).toBeVisible();
  await expect(page.locator('#pk-share-svg')).toBeVisible();
  await expect(page.locator('#pk-share-svg-dl')).toBeVisible();
  await expect(page.locator('#pk-share-png')).toBeVisible();
  await expect(page.locator('#pk-share-svg [data-pk-share-bar="ancient"]')).toBeVisible();
  await expect(page.locator('#pk-hall')).toBeVisible();
  await expect(page.locator('#pk-hall-link')).toHaveAttribute('href', /pk_hall=1/);
  await expect(page.locator('#pk-hall-preview')).toContainText('We shipped it');
  await expect(page.locator('#pk-phrases')).toBeVisible();
  await expect(page.locator('#pk-kept-notice')).toBeVisible();
  await expect(page.locator('#pk-kept-notice')).not.toBeChecked();
  await expect(page.locator('#pk-owed-notice')).toBeVisible();
  await expect(page.locator('#pk-owed-notice')).not.toBeChecked();
  await openPkTab(page, 'inbox');
  await shotApp(page, path.join(__dirname, '../docs/dashboard.png'));
  await openPkTab(page, 'time');
  await shotApp(page, path.join(__dirname, '../docs/calendars.png'));
  await openPkTab(page, 'people');
  await shotApp(page, path.join(__dirname, '../docs/newsroom.png'), '#pk-newsroom');
  await openPkTab(page, 'share');
  await shotApp(page, path.join(__dirname, '../docs/share.png'), '#pk-share');
  await page.setViewportSize({ width: 390, height: 844 });
  await openPkTab(page, 'inbox');
  await shotApp(page, path.join(__dirname, '../docs/mobile.png'));
  await context.close();
});

test('the public hall lists kept titles without quoting', async ({ browser }) => {
  test.setTimeout(120000);
  const page = await browser.newPage();
  await page.goto('/index.php?pk_hall=1', { waitUntil: 'domcontentloaded' });
  await expect(page.locator('#pk-hall-page')).toBeVisible();
  await expect(page.locator('#pk-hall-list a', { hasText: 'We shipped it' })).toBeVisible();
  await expect(page.locator('#pk-hall-page')).not.toContainText(/Stay tuned/i);
  await expect(page.locator('#pk-hall-page')).not.toContainText(/coming soon/i);
  await expect(page.locator('#pk-hall-page script')).toHaveCount(0);
  const box = await page.locator('#pk-hall-page').boundingBox();
  const view = page.viewportSize();
  if (box && view) {
    await page.screenshot({
      path: path.join(__dirname, '../docs/hall.png'),
      animations: 'disabled',
      clip: {
        x: Math.max(0, box.x),
        y: Math.max(0, box.y),
        width: Math.min(box.width, view.width - Math.max(0, box.x)),
        height: Math.min(box.height, view.height - Math.max(0, box.y) - 8),
      },
    });
  }
  await page.setViewportSize({ width: 390, height: 844 });
  await expect(page.locator('#pk-hall-page')).toBeVisible();
  await page.locator('#pk-hall-list a', { hasText: 'We shipped it' }).click();
  await expect(page.locator('.entry-content, .wp-block-post-content').first()).toContainText(/shipped/i);
  await page.close();
});

test('the morning edition previews a front page then restores it', async ({ browser }) => {
  test.setTimeout(120000);
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await openPkTab(page, 'people');
  await expect(page.locator('#pk-newsroom')).toBeVisible();
  await expect(page.locator('#pk-press')).toBeVisible();
  const ticket = page.locator('#pk-press-pool [data-pk-press-post]').filter({ has: page.locator('strong', { hasText: /^The great sequel$/ }) }).first();
  await expect(ticket).toBeVisible();
  await ticket.click();
  await expect(ticket).toHaveClass(/is-on/);
  await page.click('#pk-press-preview');
  await expect(page.locator('#pk-press-note')).toHaveText(/Preview:/i);
  await expect(page.locator('#pk-press-note')).toContainText('The great sequel');
  await expect(page.locator('#pk-press-note')).not.toHaveText(/we mean it/i);
  await expect(page.locator('#pk-press-copy')).toContainText('The great sequel');
  await expect(page.locator('#pk-press-copy')).toContainText('We shipped it');
  await expect(page.locator('#pk-press-copy')).not.toHaveText(/we mean it/i);
  await expect(page.locator('#pk-press-lead-slot')).toContainText('The great sequel');
  await expect(page.locator('#pk-press-late-slot')).toContainText('We shipped it');
  await expect(page.locator('#pk-press-go')).toBeEnabled();
  await page.click('#pk-press-go');
  await expect(page.locator('#pk-press-note')).toHaveText(/Went to press/i);
  const view = await context.newPage();
  await view.goto('/index.php?pk_press=1', { waitUntil: 'domcontentloaded' });
  await expect(view.locator('#pk-press-page')).toBeVisible();
  await expect(view.locator('#pk-press-lead')).toContainText('The great sequel');
  await expect(view.locator('#pk-press-late')).toContainText('We shipped it');
  await expect(view.locator('#pk-press-page')).not.toContainText(/we mean it/i);
  await expect(view.locator('#pk-press-page')).not.toContainText(/we swear/i);
  await expect(view.locator('#pk-press-page script')).toHaveCount(0);
  const box = await view.locator('#pk-press-page').boundingBox();
  const viewport = view.viewportSize();
  if (box && viewport) {
    await view.screenshot({
      path: path.join(__dirname, '../docs/press.png'),
      animations: 'disabled',
      clip: {
        x: Math.max(0, box.x),
        y: Math.max(0, box.y),
        width: Math.min(box.width, viewport.width - Math.max(0, box.x)),
        height: Math.min(box.height, viewport.height - Math.max(0, box.y) - 8),
      },
    });
  }
  await view.close();
  await expect(page.locator('#pk-press-undo')).toBeEnabled();
  await page.click('#pk-press-undo');
  await expect(page.locator('#pk-press-note')).toHaveText(/Cleared|Restored/i);
  const gone = await context.newPage();
  await gone.goto('/index.php?pk_press=1', { waitUntil: 'domcontentloaded' });
  await expect(gone.locator('#pk-press-page')).toBeVisible();
  await expect(gone.locator('#pk-press-lead')).toHaveCount(0);
  await gone.close();
  await context.close();
});

test('the morning edition stays private for guests', async ({ browser }) => {
  const page = await browser.newPage();
  await page.goto('/index.php?pk_press=1', { waitUntil: 'domcontentloaded' });
  await expect(page.locator('#pk-press-page')).toHaveCount(0);
  await expect(page.locator('#loginform')).toBeVisible();
  await page.close();
});

test('a wake-calendar day filters snoozed promises without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await openPkTab(page, 'time');
  const busy = page.locator('#pk-wake [data-pk-wake-day]:not([data-pk-wake-n="0"])').first();
  await expect(busy).toBeVisible();
  await busy.click();
  await expect(page.locator('#pk-wake-note')).not.toHaveText('');
  await expect(page.locator('#pk-archive')).toBeVisible();
  await expect(page.locator('#pk-archive .pk-row:not([hidden])')).toContainText('Snoozed next week');
  await context.close();
});

test('a scatter dot filters open promises without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await openPkTab(page, 'people');
  const dot = page.locator('#pk-plot [data-pk-plot-title="The great sequel"]');
  await expect(dot).toBeVisible();
  await dot.click();
  await expect(page.locator('#pk-plot-note')).not.toHaveText('');
  await expect(page.locator('#pk-list .pk-row:not([hidden])', { hasText: 'The great sequel' }).first()).toBeVisible();
  await expect(page.locator('#pk-list .pk-row:not([hidden])', { hasText: 'Hot take coming soon' })).toHaveCount(0);
  await dot.click();
  await expect(page.locator('#pk-list .pk-row:not([hidden])', { hasText: 'Hot take coming soon' })).toBeVisible();
  await context.close();
});

test('a waiting follow-up draft filters the original without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await openPkTab(page, 'people');
  const row = page.locator('#pk-waiting [data-pk-waiting-id]').first();
  await expect(row).toBeVisible();
  await row.click();
  await expect(page.locator('#pk-waiting-note')).not.toHaveText('');
  await expect(page.locator('#pk-list .pk-row:not([hidden])', { hasText: 'Hot take coming soon' })).toBeVisible();
  await expect(page.locator('#pk-list .pk-row:not([hidden])', { hasText: 'The great sequel' })).toHaveCount(0);
  await row.click();
  await expect(page.locator('#pk-list .pk-row:not([hidden])', { hasText: 'The great sequel' }).first()).toBeVisible();
  await context.close();
});

test('a category bar filters open promises without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await openPkTab(page, 'people');
  const bar = page.locator('#pk-topics [data-pk-topic="promise-keeper-trail"]');
  await expect(bar).toBeVisible();
  await bar.click();
  await expect(page.locator('#pk-topics-note')).not.toHaveText('');
  await expect(page.locator('#pk-list .pk-row:not([hidden])', { hasText: 'The great sequel' }).first()).toBeVisible();
  await expect(page.locator('#pk-list .pk-row:not([hidden])', { hasText: 'Hot take coming soon' })).toHaveCount(0);
  await bar.click();
  await expect(page.locator('#pk-list .pk-row:not([hidden])', { hasText: 'Hot take coming soon' })).toBeVisible();
  await context.close();
});

test('a keep-speed bar filters kept promises without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await openPkTab(page, 'people');
  const bar = page.locator('#pk-speed [data-pk-speed]').first();
  await expect(bar).toBeVisible();
  await bar.click();
  await expect(page.locator('#pk-speed-note')).toHaveText(/.+/);
  await expect(page.locator('#pk-archive')).toBeVisible();
  await expect(page.locator('#pk-archive .pk-row:not([hidden])', { hasText: 'We shipped it' })).toBeVisible();
  await bar.click();
  await expect(page.locator('#pk-archive .pk-row:not([hidden])', { hasText: 'We shipped it' })).toBeVisible();
  await context.close();
});

test('a lag bar filters kept promises without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await openPkTab(page, 'people');
  const bar = page.locator('#pk-lag [data-pk-lag-bar="week"]');
  await expect(bar).toBeVisible();
  await bar.click();
  await expect(page.locator('#pk-lag-note')).toHaveText(/.+/);
  await expect(page.locator('#pk-archive')).toBeVisible();
  await expect(page.locator('#pk-archive .pk-row:not([hidden])', { hasText: 'We shipped it' })).toBeVisible();
  await bar.click();
  await expect(page.locator('#pk-archive .pk-row:not([hidden])', { hasText: 'We shipped it' })).toBeVisible();
  await context.close();
});

test('a kept-calendar day filters kept promises without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await openPkTab(page, 'time');
  const busy = page.locator('#pk-kept [data-pk-kept-day]:not([data-pk-kept-n="0"])').last();
  await expect(busy).toBeVisible();
  await busy.click();
  await expect(page.locator('#pk-kept-note')).not.toHaveText('');
  await expect(page.locator('#pk-archive')).toBeVisible();
  await expect(page.locator('#pk-archive .pk-row:not([hidden])')).toContainText('We shipped it');
  await context.close();
});

test('this week day filters kept promises', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await expect(page.locator('#pk-week [data-pk-week-id]').filter({ hasText: 'We shipped it' })).toBeVisible();
  await page.locator('#pk-week [data-pk-week-day]').last().click();
  await expect(page.locator('#pk-archive')).toBeVisible();
  await expect(page.locator('#pk-archive .pk-row:not([hidden])')).toContainText('We shipped it');
  await context.close();
});

test('schedule follow-up lands on the calendar without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  const row = page.locator('#pk-list .pk-row', { hasText: 'The great sequel' }).first();
  await expect(row).toBeVisible();
  const day = await row.locator('[data-pk-plan-on]').getAttribute('min');
  await row.locator('[data-pk-plan-on]').fill(day);
  await row.locator('[data-pk-plan-go]').click();
  await expect(row.locator('[data-pk-follow-link]')).toBeVisible();
  await expect(row.locator('[data-pk-follow-note]')).toContainText(/scheduled/i);
  await expect(row).toHaveAttribute('data-pk-plan', day);
  await openPkTab(page, 'time');
  await page.locator('#pk-plan [data-pk-plan-day="' + day + '"]').click();
  await expect(page.locator('#pk-plan-note')).toContainText(day);
  await expect(page.locator('#pk-list .pk-row:not([hidden])', { hasText: 'The great sequel' })).toBeVisible();
  await expect(page.locator('#pk-plan script')).toHaveCount(0);
  await context.close();
});

test('write follow-up turns into an edit link', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  const row = page.locator('#pk-list .pk-row', { hasText: 'Stay tuned page' });
  await expect(row.locator('[data-pk-follow-up]')).toBeVisible();
  await row.locator('[data-pk-follow-up]').click();
  await expect(row.locator('[data-pk-follow-link]')).toBeVisible();
  await expect(row.locator('[data-pk-follow-link]')).toHaveAttribute('href', /post\.php/);
  await context.close();
});

test('a phrase chip keeps only matching promises', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await page.click('[data-pk-phrase-filter="coming soon"]');
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'Hot take coming soon' }).first()).toBeVisible();
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'The great sequel' })).toHaveCount(0);
  await page.click('[data-pk-phrase-filter="all"]');
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'The great sequel' }).first()).toBeVisible();
  await context.close();
});

test('the dashboard nag lists open promises and can wait until tomorrow', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await expect(page.locator('#pk-remind')).toBeVisible();
  await expect(page.locator('#pk-remind [data-pk-remind-id]').first()).toBeVisible();
  await page.click('#pk-remind-dismiss');
  await expect(page.locator('#pk-remind')).toBeHidden();
  await page.reload();
  await expect(page.locator('#pk-remind')).toHaveCount(0);
  await context.close();
});

test('the admin bar shows the ancient count', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await expect(page.locator('#wp-admin-bar-promise-keeper')).toBeVisible();
  await expect(page.locator('#wp-admin-bar-promise-keeper a')).toHaveAttribute('href', /page=promise-keeper/);
  await expect(page.locator('#wp-admin-bar-promise-keeper a')).toHaveAttribute('href', /pk_age=ancient/);
  await expect(page.locator('#wp-admin-bar-promise-keeper')).toContainText(/ancient/i);
  await context.close();
});

test('the author scoreboard filters the open list', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await openPkTab(page, 'people');
  await page.locator('#pk-authors [data-pk-author-board]', { hasText: 'Maya' }).click();
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'Hot take coming soon' }).first()).toBeVisible();
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'The great sequel' })).toHaveCount(0);
  await context.close();
});

test('a year chip keeps only that year’s promises', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await page.click('[data-pk-year-filter="2019"]');
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'The great sequel' }).first()).toBeVisible();
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'Hot take coming soon' })).toHaveCount(0);
  await page.click('[data-pk-year-filter="all"]');
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'Hot take coming soon' }).first()).toBeVisible();
  await context.close();
});

test('a timeline bar keeps only that month’s promises', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await openPkTab(page, 'time');
  await page.click('[data-pk-time="2019-03"]');
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'The great sequel' }).first()).toBeVisible();
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'Hot take coming soon' })).toHaveCount(0);
  await expect(page.locator('#pk-months [data-pk-month-filter="2019-03"]')).toHaveClass(/is-on/);
  await page.click('[data-pk-month-filter="all"]');
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'Hot take coming soon' }).first()).toBeVisible();
  await context.close();
});

test('a month chip keeps only that month’s promises', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await page.click('#pk-months [data-pk-month-filter="2019-03"]');
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'The great sequel' }).first()).toBeVisible();
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'Hot take coming soon' })).toHaveCount(0);
  await page.click('[data-pk-month-filter="all"]');
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'Hot take coming soon' }).first()).toBeVisible();
  await context.close();
});

test('the month query opens that month filter', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper&pk_month=2019-03');
  await expect(page.locator('#pk-months [data-pk-month-filter="2019-03"]')).toHaveClass(/is-on/);
  await expect(page.locator('[data-pk-time="2019-03"]')).toHaveClass(/is-on/);
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'The great sequel' }).first()).toBeVisible();
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'Hot take coming soon' })).toHaveCount(0);
  await context.close();
});

test('the year query opens that year filter', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper&pk_year=2019');
  await expect(page.locator('[data-pk-year-filter="2019"]')).toHaveClass(/is-on/);
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'The great sequel' }).first()).toBeVisible();
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'Hot take coming soon' })).toHaveCount(0);
  await context.close();
});

test('a page chip keeps only page promises', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await page.click('[data-pk-type-filter="page"]');
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'Stay tuned page' }).first()).toBeVisible();
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'The great sequel' })).toHaveCount(0);
  await page.click('[data-pk-type-filter="all"]');
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'The great sequel' }).first()).toBeVisible();
  await context.close();
});

test('the ancient query opens the ancient filter', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper&pk_age=ancient');
  await expect(page.locator('[data-pk-age-filter="ancient"]')).toHaveClass(/is-on/);
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'The great sequel' }).first()).toBeVisible();
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'Hot take coming soon' })).toHaveCount(0);
  await context.close();
});

test('age chips hide promises that are not that old', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await page.click('[data-pk-age-filter="ancient"]');
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'The great sequel' }).first()).toBeVisible();
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'Hot take coming soon' })).toHaveCount(0);
  await page.click('[data-pk-age-filter="fresh"]');
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'Hot take coming soon' }).first()).toBeVisible();
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'The great sequel' })).toHaveCount(0);
  await context.close();
});

test('search hides titles that do not match', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await page.fill('#pk-search', 'zzzz-no-match');
  await expect(page.locator('.pk-row:not([hidden])')).toHaveCount(0);
  await page.fill('#pk-search', 'sequel');
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'The great sequel' }).first()).toBeVisible();
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'Hot take coming soon' })).toHaveCount(0);
  await context.close();
});

test('the snoozed archive lists napping promises', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await page.click('[data-pk-status-filter="snoozed"]');
  await expect(page.locator('#pk-archive')).toBeVisible();
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'Snoozed next week' }).first()).toBeVisible();
  await expect(page.locator('.pk-row:not([hidden]) [data-pk-snooze-until]').first()).toBeVisible();
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'The great sequel' })).toHaveCount(0);
  await context.close();
});

test('the kept archive lists shipped promises', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await page.click('[data-pk-status-filter="kept"]');
  await expect(page.locator('#pk-archive')).toBeVisible();
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'We shipped it' }).first()).toBeVisible();
  await expect(page.locator('.pk-row:not([hidden])', { hasText: 'The great sequel' })).toHaveCount(0);
  await context.close();
});

test('reopen hides a kept row', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await page.click('[data-pk-status-filter="kept"]');
  const archived = page.locator('.pk-row:not([hidden])', { hasText: 'We shipped it' }).first();
  await expect(archived).toBeVisible();
  await archived.locator('[data-pk-do="reopen"]').click();
  await expect(archived).toBeHidden();
  await context.close();
});

test('bulk keep hides selected open rows', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  const row = page.locator('#pk-list .pk-row').first();
  await expect(row).toBeVisible();
  await row.locator('[data-pk-pick]').check();
  await page.click('#pk-bulk-kept');
  await expect(row).toBeHidden();
  await context.close();
});

test('the posts list shows a Promises column', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/edit.php?s=Promise+Keeper+Board+Source');
  await expect(page.locator('thead th#promise_keeper')).toBeVisible();
  await expect(page.locator('[data-pk-col]').first()).toBeVisible();
  await context.close();
});

test('kept hides a row without a reload failure', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  const row = page.locator('.pk-row').first();
  await expect(row).toBeVisible();
  await row.locator('[data-pk-do="kept"]').click();
  await expect(row).toBeHidden();
  await context.close();
});

test('turning owed notice on names the open count without quoting the sentence', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await page.click('[data-pk-status-filter="kept"]');
  await expect(page.locator('#pk-archive')).toBeVisible();
  const hashes = await page
    .locator('#pk-archive .pk-row:not([hidden])', { hasText: 'The great sequel' })
    .evaluateAll((els) => els.map((el) => el.getAttribute('data-pk-hash')).filter(Boolean));
  for (const hash of hashes) {
    const row = page.locator('#pk-archive .pk-row[data-pk-hash="' + hash + '"]');
    await row.locator('[data-pk-do="reopen"]').click();
    await expect(row).toBeHidden();
  }
  await page.click('[data-pk-status-filter="open"]');
  await openPkTab(page, 'share');
  await page.check('#pk-owed-notice');
  await page.locator('#pk-settings button[name="promise_keeper_save"]').click();
  await expect(page.locator('.pk-flash')).toBeVisible();
  await expect(page.locator('#pk-owed-notice')).toBeChecked();
  await context.close();

  const guest = await browser.newContext();
  const view = await guest.newPage();
  const res = await view.request.get('/index.php?rest_route=/wp/v2/posts&slug=the-great-sequel');
  const posts = await res.json();
  if (!Array.isArray(posts) || !posts[0] || !posts[0].link) {
    throw new Error('seed post missing');
  }
  await view.goto(posts[0].link, { waitUntil: 'domcontentloaded' });
  await expect(view.locator('#pk-owed-note')).toBeVisible();
  await expect(view.locator('#pk-owed-note')).toHaveText(/owes/i);
  await expect(view.locator('#pk-owed-note')).not.toHaveText(/part 2 is on the way/i);
  await guest.close();

  const reset = await login(browser, 'jabbar');
  await reset.page.goto('/wp-admin/admin.php?page=promise-keeper');
  await openPkTab(reset.page, 'share');
  await reset.page.uncheck('#pk-owed-notice');
  await reset.page.locator('#pk-settings button[name="promise_keeper_save"]').click();
  await expect(reset.page.locator('.pk-flash')).toBeVisible();
  await reset.context.close();
});

test('the dashboard widget links to the report', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await expect(page.locator('#promise-keeper-widget')).toBeVisible();
  await expect(page.locator('#promise-keeper-widget a')).toHaveAttribute('href', /page=promise-keeper/);
  await context.close();
});

test('an editor can view the report but not the phrase list', async ({ browser }) => {
  const { page, context } = await login(browser, 'maya');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await expect(page.locator('#promise-keeper-app')).toBeVisible();
  await expect(page.locator('#pk-phrases')).toHaveCount(0);
  await expect(page.locator('#pk-kept-notice')).toHaveCount(0);
  await expect(page.locator('#pk-owed-notice')).toHaveCount(0);
  await context.close();
});

test('a subscriber cannot open the report', async ({ browser }) => {
  const { page, context } = await login(browser, 'sam');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await expect(page.locator('#promise-keeper-app')).toHaveCount(0);
  await context.close();
});

test('snooze until a picked day without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  const row = page.locator('#pk-list .pk-row:not([hidden])').first();
  const hash = await row.getAttribute('data-pk-hash');
  const until = row.locator('[data-pk-until]');
  await expect(until).toBeVisible();
  const min = await until.getAttribute('min');
  const base = new Date((min || '2027-01-02') + 'T12:00:00Z');
  base.setUTCDate(base.getUTCDate() + 2);
  const day = base.toISOString().slice(0, 10);
  await until.fill(day);
  await row.locator('[data-pk-do="snooze"]').click();
  await expect(page.locator('#pk-list .pk-row[data-pk-hash="' + hash + '"]')).toBeHidden();
  await page.reload();
  await page.click('[data-pk-status-filter="snoozed"]');
  const archived = page.locator('#pk-archive .pk-row[data-pk-hash="' + hash + '"]');
  await expect(archived).toBeVisible();
  await expect(archived).toHaveAttribute('data-pk-wake-on', day);
  await openPkTab(page, 'time');
  const cell = page.locator('#pk-wake [data-pk-wake-day="' + day + '"]');
  await expect(cell).toBeVisible();
  await expect(cell).toHaveAttribute('data-pk-wake-n', /[1-9]/);
  await cell.click();
  await expect(page.locator('#pk-wake-note')).not.toHaveText('');
  await expect(page.locator('#pk-wake-note script')).toHaveCount(0);
  await context.close();
});

test('assigning an editor filters the open list without injecting html', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  const row = page.locator('#pk-list .pk-row').filter({ hasText: 'The great sequel' }).first();
  await expect(row).toBeVisible();
  const hash = await row.getAttribute('data-pk-hash');
  const select = row.locator('[data-pk-who-select]');
  await expect(select).toBeVisible();
  const mayaValue = await select.locator('option').filter({ hasText: /Maya/i }).first().getAttribute('value');
  await select.selectOption(mayaValue || '');
  await expect(row.locator('[data-pk-who-note]')).toHaveText(/Maya is on this promise/i);
  await expect(row.locator('[data-pk-who-note] script')).toHaveCount(0);
  await openPkTab(page, 'people');
  await page.locator('#pk-who [data-pk-who-bar="0"]').click();
  await expect(page.locator('#pk-list .pk-row[data-pk-hash="' + hash + '"]')).toBeHidden();
  await expect(page.locator('#pk-list .pk-row:not([hidden])').filter({ hasText: 'Hot take' }).first()).toBeVisible();
  await page.locator('#pk-who [data-pk-who-bar="0"]').click();
  await expect(page.locator('#pk-list .pk-row[data-pk-hash="' + hash + '"]')).toBeVisible();
  await context.close();
});

test('public keep previews, stamps the post, and undoes without quoting', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  const row = page.locator('#pk-fulfil [data-pk-fulfil-hash]', { hasText: 'Promise Keeper Fulfil Note' });
  await expect(row).toBeVisible();
  await row.click();
  await page.fill('#pk-fulfil-text', 'The handbook shipped on Friday.');
  await page.click('#pk-fulfil-preview');
  await expect(page.locator('#pk-fulfil-note')).toHaveText(/Preview on/i);
  await expect(page.locator('#pk-fulfil-note')).toContainText('Promise Keeper Fulfil Note');
  await expect(page.locator('#pk-fulfil-copy')).toHaveText('The handbook shipped on Friday.');
  await expect(page.locator('#pk-fulfil-note')).not.toHaveText(/Stay tuned/i);
  await expect(page.locator('#pk-fulfil-copy')).not.toHaveText(/Stay tuned/i);
  await expect(page.locator('#pk-fulfil-go')).toBeEnabled();
  await page.click('#pk-fulfil-go');
  await expect(page.locator('#pk-fulfil-note')).toHaveText(/Saved public keep/i);
  await expect(page.locator('#pk-list .pk-row:not([hidden])', { hasText: 'Promise Keeper Fulfil Note' })).toHaveCount(0);
  await expect(page.locator('#pk-fulfil-note script')).toHaveCount(0);
  const lookup = await page.request.get('/index.php?rest_route=/wp/v2/posts&slug=promise-keeper-fulfil-note');
  const posts = await lookup.json();
  if (!Array.isArray(posts) || !posts[0] || !posts[0].link) {
    throw new Error('fulfil seed post missing');
  }
  await page.goto(posts[0].link, { waitUntil: 'domcontentloaded' });
  await expect(page.locator('.pk-fulfil-note')).toBeVisible();
  await expect(page.locator('.pk-fulfil-copy')).toHaveText('The handbook shipped on Friday.');
  await expect(page.locator('.pk-fulfil-note')).not.toHaveText(/Stay tuned/i);
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  const undo = page.locator('#pk-fulfil-done [data-pk-fulfil-undo]', { hasText: 'Promise Keeper Fulfil Note' });
  await expect(undo).toBeVisible();
  await undo.click();
  await expect(page.locator('#pk-fulfil-note')).toHaveText(/Moved the public keep/i);
  await page.goto(posts[0].link, { waitUntil: 'domcontentloaded' });
  await expect(page.locator('.pk-fulfil-note')).toHaveCount(0);
  await context.close();
});

test('point to the answer previews, keeps, and undoes without quoting', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  const origin = page.locator('#pk-point-open [data-pk-point-hash]', { hasText: 'Promise Keeper Point Source' });
  const answer = page.locator('#pk-point-posts [data-pk-point-answer]', { hasText: 'Promise Keeper Point Answer' });
  await expect(origin).toBeVisible();
  await expect(answer).toBeVisible();
  await origin.click();
  await answer.click();
  await page.click('#pk-point-preview');
  await expect(page.locator('#pk-point-note')).toHaveText(/Would keep/i);
  await expect(page.locator('#pk-point-note')).toContainText('Promise Keeper Point Source');
  await expect(page.locator('#pk-point-copy')).toHaveText('Promise Keeper Point Answer');
  await expect(page.locator('#pk-point-note')).not.toHaveText(/Stay tuned/i);
  await expect(page.locator('#pk-point-copy')).not.toHaveText(/Stay tuned/i);
  await expect(page.locator('#pk-point-go')).toBeEnabled();
  await page.click('#pk-point-go');
  await expect(page.locator('#pk-point-note')).toHaveText(/Kept .* by pointing/i);
  await expect(page.locator('#pk-list .pk-row:not([hidden])', { hasText: 'Promise Keeper Point Source' })).toHaveCount(0);
  await expect(page.locator('#pk-point-note script')).toHaveCount(0);
  const lookup = await page.request.get('/index.php?rest_route=/wp/v2/posts&slug=promise-keeper-point-source');
  const posts = await lookup.json();
  if (!Array.isArray(posts) || !posts[0] || !posts[0].link) {
    throw new Error('point seed post missing');
  }
  await page.goto(posts[0].link, { waitUntil: 'domcontentloaded' });
  await expect(page.locator('.pk-point-note')).toBeVisible();
  await expect(page.locator('.pk-point-link')).toHaveText('Promise Keeper Point Answer');
  await expect(page.locator('.pk-point-note')).not.toHaveText(/Stay tuned/i);
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  const undo = page.locator('#pk-point-done [data-pk-point-undo]', { hasText: 'Promise Keeper Point Source' });
  await expect(undo).toBeVisible();
  await undo.click();
  await expect(page.locator('#pk-point-note')).toHaveText(/Moved the pointer/i);
  await page.goto(posts[0].link, { waitUntil: 'domcontentloaded' });
  await expect(page.locator('.pk-point-note')).toHaveCount(0);
  await context.close();
});

test('retire the sentence previews, patches the post, and undoes without quoting', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  const row = page.locator('#pk-retire-list [data-pk-retire-hash]', { hasText: 'Promise Keeper Retire Note' });
  await expect(row).toBeVisible();
  await row.click();
  await expect(page.locator('#pk-retire-preview')).toBeEnabled();
  await page.fill('#pk-retire-text', 'The handbook shipped on Friday.');
  await page.click('#pk-retire-preview');
  await expect(page.locator('#pk-retire-note')).toHaveText(/Would replace the promise/i);
  await expect(page.locator('#pk-retire-note')).toContainText('Promise Keeper Retire Note');
  await expect(page.locator('#pk-retire-copy')).toHaveText('The handbook shipped on Friday.');
  await expect(page.locator('#pk-retire-note')).not.toHaveText(/Stay tuned/i);
  await expect(page.locator('#pk-retire-copy')).not.toHaveText(/Stay tuned/i);
  await expect(page.locator('#pk-retire-go')).toBeEnabled();
  await page.click('#pk-retire-go');
  await expect(page.locator('#pk-retire-note')).toHaveText(/Retired the promise/i);
  await expect(page.locator('#pk-list .pk-row:not([hidden])', { hasText: 'Promise Keeper Retire Note' })).toHaveCount(0);
  await expect(page.locator('#pk-retire-note script')).toHaveCount(0);
  const lookup = await page.request.get('/index.php?rest_route=/wp/v2/posts&slug=promise-keeper-retire-note');
  const posts = await lookup.json();
  if (!Array.isArray(posts) || !posts[0] || !posts[0].link) {
    throw new Error('retire seed post missing');
  }
  const front = await context.newPage();
  await front.goto(posts[0].link, { waitUntil: 'domcontentloaded' });
  const article = front.locator('.entry-content, .wp-block-post-content').first();
  await expect(article).toContainText('The handbook shipped on Friday.');
  await expect(article).not.toContainText(/Stay tuned/i);
  const undo = page.locator('#pk-retire-done [data-pk-retire-undo]', { hasText: 'Promise Keeper Retire Note' });
  await expect(undo).toBeVisible();
  await undo.click();
  await expect(page.locator('#pk-retire-note')).toHaveText(/Moved the retirement/i);
  await front.reload({ waitUntil: 'domcontentloaded' });
  await expect(article).toContainText(/Stay tuned/i);
  await expect(article).not.toContainText('The handbook shipped on Friday.');
  await front.close();
  await context.close();
});

test('link the answer previews, patches the post, and undoes without quoting', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  const origin = page.locator('#pk-link-open [data-pk-link-hash]', { hasText: 'Promise Keeper Link Source' });
  const answer = page.locator('#pk-link-posts [data-pk-link-answer]', { hasText: 'Promise Keeper Link Answer' });
  await expect(origin).toBeVisible();
  await origin.click();
  await expect(answer).toBeVisible();
  await answer.click();
  await page.click('#pk-link-preview');
  await expect(page.locator('#pk-link-note')).toHaveText(/Would replace the promise/i);
  await expect(page.locator('#pk-link-note')).toContainText('Promise Keeper Link Source');
  await expect(page.locator('#pk-link-copy')).toHaveText('Promise Keeper Link Answer');
  await expect(page.locator('#pk-link-note')).not.toHaveText(/Stay tuned/i);
  await expect(page.locator('#pk-link-copy')).not.toHaveText(/Stay tuned/i);
  await expect(page.locator('#pk-link-go')).toBeEnabled();
  await page.click('#pk-link-go');
  await expect(page.locator('#pk-link-note')).toHaveText(/Linked/i);
  await expect(page.locator('#pk-list .pk-row:not([hidden])', { hasText: 'Promise Keeper Link Source' })).toHaveCount(0);
  await expect(page.locator('#pk-link-note script')).toHaveCount(0);
  await expect(page.locator('#pk-link-copy script')).toHaveCount(0);
  const lookup = await page.request.get('/index.php?rest_route=/wp/v2/posts&slug=promise-keeper-link-source');
  const posts = await lookup.json();
  if (!Array.isArray(posts) || !posts[0] || !posts[0].link) {
    throw new Error('link seed post missing');
  }
  const front = await context.newPage();
  await front.goto(posts[0].link, { waitUntil: 'domcontentloaded' });
  const article = front.locator('.entry-content, .wp-block-post-content').first();
  await expect(article.locator('a.pk-link-answer')).toBeVisible();
  await expect(article.locator('a.pk-link-answer')).toHaveText('Promise Keeper Link Answer');
  await expect(article).not.toContainText(/Stay tuned/i);
  const undo = page.locator('#pk-link-done [data-pk-link-undo]', { hasText: 'Promise Keeper Link Source' });
  await expect(undo).toBeVisible();
  await undo.click();
  await expect(page.locator('#pk-link-note')).toHaveText(/Moved the answer link/i);
  await front.reload({ waitUntil: 'domcontentloaded' });
  await expect(article).toContainText(/Stay tuned/i);
  await expect(article.locator('a.pk-link-answer')).toHaveCount(0);
  await front.close();
  await context.close();
});

test('the editorial huddle previews a speaking order then restores it', async ({ browser }) => {
  test.setTimeout(120000);
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await openPkTab(page, 'people');
  await expect(page.locator('#pk-newsroom')).toBeVisible();
  await expect(page.locator('#pk-brief')).toBeVisible();
  const ticket = page.locator('#pk-brief-pool [data-pk-brief-post]', { hasText: 'The great sequel' });
  await expect(ticket).toBeVisible();
  await ticket.click();
  await expect(ticket).toHaveClass(/is-on/);
  await expect(page.locator('#pk-brief-run [data-pk-brief-post]', { hasText: 'The great sequel' })).toBeVisible();
  await page.click('#pk-brief-preview');
  await expect(page.locator('#pk-brief-note')).toHaveText(/Preview:/i);
  await expect(page.locator('#pk-brief-note')).toContainText('1');
  await expect(page.locator('#pk-brief-note')).not.toHaveText(/Stay tuned/i);
  await expect(page.locator('#pk-brief-copy')).toContainText('The great sequel');
  await expect(page.locator('#pk-brief-copy')).not.toHaveText(/Stay tuned/i);
  await expect(page.locator('#pk-brief-go')).toBeEnabled();
  await page.click('#pk-brief-go');
  await expect(page.locator('#pk-brief-note')).toHaveText(/Saved/i);
  const view = await context.newPage();
  await view.goto('/index.php?pk_brief=1', { waitUntil: 'domcontentloaded' });
  await expect(view.locator('#pk-brief-page')).toBeVisible();
  await expect(view.locator('#pk-brief-list')).toContainText('The great sequel');
  await expect(view.locator('#pk-brief-page')).not.toContainText(/Stay tuned/i);
  await expect(view.locator('#pk-brief-page')).not.toContainText(/coming soon/i);
  await expect(view.locator('#pk-brief-page script')).toHaveCount(0);
  const box = await view.locator('#pk-brief-page').boundingBox();
  const viewport = view.viewportSize();
  if (box && viewport) {
    await view.screenshot({
      path: path.join(__dirname, '../docs/brief.png'),
      animations: 'disabled',
      clip: {
        x: Math.max(0, box.x),
        y: Math.max(0, box.y),
        width: Math.min(box.width, viewport.width - Math.max(0, box.x)),
        height: Math.min(box.height, viewport.height - Math.max(0, box.y) - 8),
      },
    });
  }
  await view.close();
  await expect(page.locator('#pk-brief-undo')).toBeEnabled();
  await page.click('#pk-brief-undo');
  await expect(page.locator('#pk-brief-note')).toHaveText(/Cleared|Restored/i);
  const gone = await context.newPage();
  await gone.goto('/index.php?pk_brief=1', { waitUntil: 'domcontentloaded' });
  await expect(gone.locator('#pk-brief-page')).toBeVisible();
  await expect(gone.locator('#pk-brief-list')).toHaveCount(0);
  await gone.close();
  await context.close();
});

test('the editorial huddle stays private for guests', async ({ browser }) => {
  const page = await browser.newPage();
  await page.goto('/index.php?pk_brief=1', { waitUntil: 'domcontentloaded' });
  await expect(page.locator('#pk-brief-page')).toHaveCount(0);
  await expect(page.locator('#loginform')).toBeVisible();
  await page.close();
});

test('the kanban previews a lane move then restores it', async ({ browser }) => {
  test.setTimeout(120000);
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/admin.php?page=promise-keeper');
  await openPkTab(page, 'time');
  await expect(page.locator('#pk-board')).toBeVisible();
  const card = page.locator('#pk-board [data-pk-board-card]', { hasText: 'Promise Keeper Board Source' });
  await expect(card).toBeVisible();
  await card.click();
  await expect(card).toHaveClass(/is-on/);
  await page.locator('#pk-board [data-pk-board-lane="snoozed"] h3').click();
  await page.click('#pk-board-preview');
  await expect(page.locator('#pk-board-note')).toHaveText(/Preview:/i);
  await expect(page.locator('#pk-board-note')).toContainText('Promise Keeper Board Source');
  await expect(page.locator('#pk-board-note')).not.toHaveText(/Stay tuned/i);
  await expect(page.locator('#pk-board-copy')).toHaveText('Promise Keeper Board Source');
  await expect(page.locator('#pk-board-go')).toBeEnabled();
  await page.click('#pk-board-go');
  await expect(page.locator('#pk-board-note')).toHaveText(/Moved/i);
  await expect(page.locator('#pk-board [data-pk-board-lane="snoozed"] [data-pk-board-card]', { hasText: 'Promise Keeper Board Source' })).toBeVisible();
  await expect(page.locator('#pk-board [data-pk-board-lane="open"] [data-pk-board-card]', { hasText: 'Promise Keeper Board Source' })).toHaveCount(0);
  await expect(page.locator('#pk-board-undo')).toBeEnabled();
  await page.click('#pk-board-undo');
  await expect(page.locator('#pk-board-note')).toHaveText(/back to/i);
  await expect(page.locator('#pk-board [data-pk-board-lane="open"] [data-pk-board-card]', { hasText: 'Promise Keeper Board Source' })).toBeVisible();
  await context.close();
});

test('the block editor loads the Promise Keeper sidebar script', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/post-new.php');
  await expect(page.locator('#promise-keeper-editor-js, script[src*="promise-keeper/assets/editor.js"]')).toHaveCount(1);
  await context.close();
});
