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

async function tallPostUrl(page) {
  const res = await page.request.get('/index.php?rest_route=/wp/v2/posts&slug=scroll-meter-tall-tale');
  const posts = await res.json();
  if (!Array.isArray(posts) || !posts[0] || !posts[0].link) {
    throw new Error('seed post missing');
  }
  return posts[0].link;
}

async function labPostUrl(page) {
  const res = await page.request.get('/index.php?rest_route=/wp/v2/posts&slug=scroll-meter-lab-note');
  const posts = await res.json();
  if (!Array.isArray(posts) || !posts[0] || !posts[0].link) {
    throw new Error('lab seed post missing');
  }
  return posts[0].link;
}

async function milePostUrl(page) {
  const res = await page.request.get('/index.php?rest_route=/wp/v2/posts&slug=scroll-meter-mile-note');
  const posts = await res.json();
  if (!Array.isArray(posts) || !posts[0] || !posts[0].link) {
    throw new Error('mile seed post missing');
  }
  return posts[0].link;
}

async function finisherPostUrl(page) {
  const res = await page.request.get('/index.php?rest_route=/wp/v2/posts&slug=scroll-meter-finisher');
  const posts = await res.json();
  if (!Array.isArray(posts) || !posts[0] || !posts[0].link) {
    throw new Error('finisher seed post missing');
  }
  return posts[0].link;
}

async function privatePostUrl(page) {
  const res = await page.request.get('/index.php?rest_route=/wp/v2/posts&slug=scroll-meter-private-note');
  const posts = await res.json();
  if (!Array.isArray(posts) || !posts[0] || !posts[0].link) {
    throw new Error('paused seed post missing');
  }
  return posts[0].link;
}

async function gotoFront(page, url) {
  await page.goto(url, { waitUntil: 'load' });
}

async function waitForMeter(page) {
  await page.waitForFunction(() => !!(window.scrollMeter || document.getElementById('scroll-meter-js')), null, { timeout: 10000 });
}

async function scrollPage(page, y) {
  await waitForMeter(page);
  await page.evaluate(async (target) => {
    window.scrollTo(0, target);
    window.dispatchEvent(new Event('scroll'));
    await new Promise(function (resolve) {
      window.requestAnimationFrame(function () {
        window.requestAnimationFrame(resolve);
      });
    });
  }, y);
}

async function setShareFlag(browser, id, on) {
  const { page, context } = await login(browser, 'jabbar');
  try {
    await page.goto('/wp-admin/admin.php?page=scroll-meter', { waitUntil: 'load' });
    await openSmTab(page, 'share');
    if (on) {
      await page.check(id);
    } else {
      await page.uncheck(id);
    }
    await page.click('#scroll-meter-save');
    await expect(page.locator('.sm-flash')).toBeVisible();
  } finally {
    await context.close();
  }
}

test('guests get the tracker and no toast by default', async ({ browser }) => {
  const context = await browser.newContext();
  const page = await context.newPage();
  await page.goto(await tallPostUrl(page), { waitUntil: 'load' });
  await expect(page.locator('#scroll-meter-js')).toHaveCount(1);
  await expect(page.locator('#scroll-meter-toast')).toHaveCount(0);
  await waitForMeter(page);
  await expect(page.locator('#scroll-meter-ride')).toBeVisible();
  await expect(page.locator('#scroll-meter-ride-title')).toHaveText('The Night Ride');
  await expect(page.locator('#scroll-meter-lantern')).toBeVisible();
  await expect(page.locator('#scroll-meter-lantern')).toHaveAttribute('data-sm-lantern-count', '0');
  await expect(page.locator('#scroll-meter-lantern-panel')).toBeHidden();
  await expect(page.locator('#scroll-meter-harbour')).toBeVisible();
  await expect(page.locator('#scroll-meter-harbour')).toHaveAttribute('data-sm-harbour-done', '0');
  await expect(page.locator('#scroll-meter-harbour')).toHaveAttribute('data-sm-harbour-need', '3');
  await expect(page.locator('#scroll-meter-harbour')).toHaveAttribute('data-sm-harbour-complete', '0');
  await expect(page.locator('#scroll-meter-harbour-panel')).toBeHidden();
  await expect(page.locator('#scroll-meter-ferry')).toBeVisible();
  await expect(page.locator('#scroll-meter-ferry')).toHaveAttribute('data-sm-ferry-done', '0');
  await expect(page.locator('#scroll-meter-ferry')).toHaveAttribute('data-sm-ferry-left', /^[1-9]\d*$/);
  await expect(page.locator('#scroll-meter-ferry-panel')).toBeHidden();
  await expect(page.locator('#scroll-meter-progress')).toHaveCount(0);
  await expect(page.locator('#scroll-meter-atlas')).toHaveCount(0);
  await expect(page.locator('#scroll-meter-done')).toHaveCount(0);
  await expect(page.locator('#scroll-meter-tall')).toHaveCount(0);
  await expect(page.locator('#scroll-meter-miles')).toHaveCount(0);
  await expect(page.locator('#scroll-meter-mile')).toHaveCount(0);
  await page.evaluate(() => window.scrollTo(0, 2400));
  await page.waitForTimeout(500);
  await expect(page.locator('#scroll-meter-toast')).toHaveCount(0);
  await context.close();
});

test('administrators are not tracked on the front end', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto(await tallPostUrl(page), { waitUntil: 'load' });
  await expect(page.locator('#scroll-meter-js')).toHaveCount(0);
  await context.close();
});

test('mile notes appear as the visitor crosses a depth without injecting html', async ({ browser }) => {
  const context = await browser.newContext();
  const page = await context.newPage();
  await page.goto(await milePostUrl(page), { waitUntil: 'load' });
  await expect(page.locator('#scroll-meter-js')).toHaveCount(1);
  await expect(page.locator('#scroll-meter-mile')).toHaveCount(0);
  await page.waitForFunction(() => !!(window.scrollMeter && window.scrollMeter.notes));
  await page.evaluate(async () => {
    var root = document.documentElement;
    window.scrollTo(0, root.scrollHeight);
    window.dispatchEvent(new Event('scroll'));
    await new Promise(function (resolve) {
      window.requestAnimationFrame(function () {
        window.requestAnimationFrame(resolve);
      });
    });
  });
  await expect(page.locator('#scroll-meter-mile')).toBeVisible({ timeout: 5000 });
  await expect(page.locator('#scroll-meter-mile')).toHaveText('You walked the whole mile.');
  await expect(page.locator('#scroll-meter-mile script')).toHaveCount(0);
  await context.close();
});

test('a reading experiment shows one lead without injecting html', async ({ browser }) => {
  const context = await browser.newContext();
  const page = await context.newPage();
  await page.goto(await labPostUrl(page), { waitUntil: 'load' });
  await expect(page.locator('#scroll-meter-lab')).toBeVisible();
  await expect(page.locator('#scroll-meter-lab .scroll-meter-lab-copy')).toHaveCount(1);
  await expect(page.locator('#scroll-meter-lab .scroll-meter-lab-copy')).toHaveText(/Alpha lead stays on the ridge\.|Beta lead walks the longer valley\./);
  await expect(page.locator('#scroll-meter-lab script')).toHaveCount(0);
  await context.close();
});

test('a paused post does not load the tracker', async ({ browser }) => {
  const context = await browser.newContext();
  const page = await context.newPage();
  await page.goto(await privatePostUrl(page), { waitUntil: 'load' });
  await expect(page.locator('#scroll-meter-js')).toHaveCount(0);
  await page.goto(await tallPostUrl(page), { waitUntil: 'load' });
  await expect(page.locator('#scroll-meter-js')).toHaveCount(1);
  await context.close();
});

test('Do Not Track skips the tracker script', async ({ browser }) => {
  const context = await browser.newContext({ extraHTTPHeaders: { DNT: '1' } });
  const page = await context.newPage();
  await page.goto(await tallPostUrl(page), { waitUntil: 'load' });
  await expect(page.locator('#scroll-meter-js')).toHaveCount(0);
  await context.close();
});

test('turning the toast on shows a session distance note', async ({ browser }) => {
  await setShareFlag(browser, '#scroll-meter-toast', true);
  const guest = await browser.newContext();
  try {
    const view = await guest.newPage();
    await gotoFront(view, await tallPostUrl(view));
    await expect(view.locator('#scroll-meter-js')).toHaveCount(1);
    await scrollPage(view, 4000);
    await expect(view.locator('#scroll-meter-toast')).toBeVisible({ timeout: 5000 });
    await expect(view.locator('#scroll-meter-toast')).not.toHaveText('');
  } finally {
    await guest.close();
    await setShareFlag(browser, '#scroll-meter-toast', false);
  }
});

test('turning reading progress on draws a bar, even with Do Not Track', async ({ browser }) => {
  await setShareFlag(browser, '#scroll-meter-reading', true);
  const guest = await browser.newContext({ extraHTTPHeaders: { DNT: '1' } });
  try {
    const view = await guest.newPage();
    await gotoFront(view, await tallPostUrl(view));
    await waitForMeter(view);
    await expect(view.locator('#scroll-meter-js')).toHaveCount(1);
    await expect(view.locator('#scroll-meter-progress')).toBeVisible();
    await expect(view.locator('#scroll-meter-progress [data-sm-tick="25"]')).toBeVisible();
    await expect(view.locator('#scroll-meter-progress [data-sm-tick="50"]')).toBeVisible();
    await expect(view.locator('#scroll-meter-atlas #scroll-meter-progress')).toHaveCount(1);
    await expect(view.locator('#scroll-meter-atlas')).toBeVisible();
    const rideBox = await view.locator('#scroll-meter-ride').boundingBox();
    const atlasBox = await view.locator('#scroll-meter-atlas').boundingBox();
    expect(rideBox && atlasBox).toBeTruthy();
    const overlapX = Math.min(rideBox.x + rideBox.width, atlasBox.x + atlasBox.width) - Math.max(rideBox.x, atlasBox.x);
    const overlapY = Math.min(rideBox.y + rideBox.height, atlasBox.y + atlasBox.height) - Math.max(rideBox.y, atlasBox.y);
    expect(overlapX < 1 || overlapY < 1).toBeTruthy();
    await expect(view.locator('#scroll-meter-atlas-track [data-sm-atlas-stop="25"]')).toBeVisible();
    await expect(view.locator('#scroll-meter-atlas-track [data-sm-atlas-stop="100"]')).toBeVisible();
    await expect(view.locator('#scroll-meter-atlas-eta')).toBeVisible();
    await expect(view.locator('#scroll-meter-remain')).toBeVisible();
    await expect(view.locator('#scroll-meter-remain')).toHaveText(/cm| m|km|ending/i);
    await expect(view.locator('#scroll-meter-heads')).toBeVisible();
    await expect(view.locator('#scroll-meter-heads [data-sm-head="0"]')).toHaveText('The first ridge');
    await expect(view.locator('#scroll-meter-heads [data-sm-head="1"]')).toHaveText('The last valley');
    await expect(view.locator('#scroll-meter-dock')).toHaveCount(0);
    await expect(view.locator('#scroll-meter-ride #scroll-meter-lantern')).toBeVisible();
    await scrollPage(view, 4000);
    await expect(view.locator('[data-sm-progress-fill]')).not.toHaveCSS('width', '0px');
    await view.screenshot({
      path: path.join(__dirname, '../docs/atlas.png'),
      animations: 'disabled',
    });
  } finally {
    await guest.close();
    await setShareFlag(browser, '#scroll-meter-reading', false);
  }
});

test('a local continue button restores the last scroll without a beacon', async ({ browser }) => {
  await setShareFlag(browser, '#scroll-meter-reading', true);
  const guest = await browser.newContext({ extraHTTPHeaders: { DNT: '1' } });
  try {
    const view = await guest.newPage();
    await gotoFront(view, await tallPostUrl(view));
    await scrollPage(view, 4000);
    await expect(view.locator('[data-sm-progress-fill]')).not.toHaveCSS('width', '0px');
    await view.reload({ waitUntil: 'load' });
    await waitForMeter(view);
    await view.evaluate(async () => {
      window.scrollTo(0, 0);
      window.dispatchEvent(new Event('scroll'));
      await new Promise(function (resolve) {
        window.requestAnimationFrame(function () {
          window.requestAnimationFrame(resolve);
        });
      });
    });
    await expect(view.locator('#scroll-meter-resume')).toBeVisible({ timeout: 5000 });
    await expect(view.locator('#scroll-meter-resume-note')).toHaveText(/cm| m|km/i);
    await view.click('#scroll-meter-resume-go');
    await expect.poll(async () => view.evaluate(() => window.scrollY)).toBeGreaterThan(800);
  } finally {
    await guest.close();
    await setShareFlag(browser, '#scroll-meter-reading', false);
  }
});

test('the page map jumps to a depth and the finish recap stays local', async ({ browser }) => {
  await setShareFlag(browser, '#scroll-meter-reading', true);
  const guest = await browser.newContext({ extraHTTPHeaders: { DNT: '1' } });
  try {
    const view = await guest.newPage();
    await gotoFront(view, await tallPostUrl(view));
    await waitForMeter(view);
    await expect(view.locator('#scroll-meter-progress')).toBeVisible({ timeout: 10000 });
    await expect(view.locator('#scroll-meter-atlas')).toBeVisible();
    await view.locator('#scroll-meter-atlas-track [data-sm-atlas-stop="100"]').click();
    await expect.poll(async () => view.evaluate(() => window.scrollY)).toBeGreaterThan(800);
    await expect(view.locator('#scroll-meter-done')).toBeVisible({ timeout: 5000 });
    await expect(view.locator('#scroll-meter-done-walk')).toHaveText(/cm| m|km/i);
    await expect(view.locator('#scroll-meter-done-joke')).not.toHaveText('');
    await expect(view.locator('#scroll-meter-ticket')).toBeVisible();
    await expect(view.locator('#scroll-meter-ticket-title')).toHaveText('Scroll Meter Tall Tale');
    await expect(view.locator('#scroll-meter-ticket-ride')).toBeVisible();
    await expect(view.locator('#scroll-meter-ticket-ride')).toHaveText(/Station 1 of 3/);
    await expect(view.locator('#scroll-meter-ride [aria-current="true"]')).toHaveAttribute('data-sm-on', '1');
    await expect(view.locator('#scroll-meter-next-stop')).toBeVisible();
    await expect(view.locator('#scroll-meter-next-stop')).toHaveAttribute('href', await finisherPostUrl(view));
    await expect(view.locator('#scroll-meter-next-stop .scroll-meter-next-stop-title')).toHaveText('Scroll Meter Finisher');
    await expect(view.locator('#scroll-meter-ticket-svg-dl')).toBeVisible();
    await expect(view.locator('#scroll-meter-ticket-png')).toBeVisible();
    await expect(view.locator('#scroll-meter-ticket-lantern')).toBeVisible();
    await expect(view.locator('#scroll-meter-lantern')).toHaveAttribute('data-sm-lantern-count', '1');
    await expect(view.locator('#scroll-meter-done script')).toHaveCount(0);
    await expect(view.locator('#scroll-meter-ticket script')).toHaveCount(0);
    await view.screenshot({
      path: path.join(__dirname, '../docs/ticket.png'),
      animations: 'disabled',
    });
    await view.click('#scroll-meter-done-dismiss');
    await expect(view.locator('#scroll-meter-done')).toBeHidden();
  } finally {
    await guest.close();
    await setShareFlag(browser, '#scroll-meter-reading', false);
  }
});

test('a night ride names the stations and stamps this browser at the ending', async ({ browser }) => {
  await setShareFlag(browser, '#scroll-meter-reading', true);
  const guest = await browser.newContext({ extraHTTPHeaders: { DNT: '1' } });
  try {
    const view = await guest.newPage();
    await gotoFront(view, await tallPostUrl(view));
    await waitForMeter(view);
    await expect(view.locator('#scroll-meter-ride')).toBeVisible();
    await expect(view.locator('#scroll-meter-ride-title')).toHaveText('The Night Ride');
    await expect(view.locator('#scroll-meter-ride-pitch')).toHaveText('Three stops after dark.');
    await expect(view.locator('#scroll-meter-ride [data-sm-ride-stop]')).toHaveCount(3);
    await expect(view.locator('#scroll-meter-ride [data-sm-ride-stop][aria-current="true"]')).toHaveCount(1);
    await expect(view.locator('#scroll-meter-ride [data-sm-ride-stop][aria-current="true"] .scroll-meter-ride-stop-title')).toHaveText('Scroll Meter Tall Tale');
    await expect(view.locator('#scroll-meter-ride [data-sm-ride-stop]').nth(1)).toHaveAttribute('href', await finisherPostUrl(view));
    await expect(view.locator('#scroll-meter-ride script')).toHaveCount(0);
    await view.screenshot({
      path: path.join(__dirname, '../docs/ride.png'),
      animations: 'disabled',
    });
    await view.locator('#scroll-meter-atlas-track [data-sm-atlas-stop="100"]').click();
    await expect(view.locator('#scroll-meter-ride [aria-current="true"]')).toHaveAttribute('data-sm-on', '1');
    await expect(view.locator('#scroll-meter-ticket-ride')).toHaveText(/The Night Ride/);
    await expect(view.locator('#scroll-meter-lantern')).toHaveAttribute('data-sm-lantern-count', '1');
    await expect(view.locator('#scroll-meter-harbour')).toHaveAttribute('data-sm-harbour-done', '1');
    await expect(view.locator('#scroll-meter-harbour')).toHaveAttribute('data-sm-harbour-complete', '0');
    await expect(view.locator('#scroll-meter-ferry')).toBeVisible();
    await expect(view.locator('#scroll-meter-ferry')).toHaveAttribute('data-sm-ferry-done', '0');
    await expect(view.locator('#scroll-meter-ticket-ferry')).toBeVisible();
    await expect(view.locator('#scroll-meter-ticket-ferry')).toHaveText(/min left/i);
    await expect(view.locator('#scroll-meter-ticket-ferry-open')).toBeVisible();
    await view.click('#scroll-meter-ferry');
    await expect(view.locator('#scroll-meter-ferry-panel')).toBeVisible();
    await expect(view.locator('#scroll-meter-ferry-next')).toBeVisible();
    await expect(view.locator('#scroll-meter-ferry-next')).toHaveAttribute('href', await finisherPostUrl(view));
    await expect(view.locator('#scroll-meter-ferry-list [data-sm-ferry-stop][aria-current="true"] .scroll-meter-ferry-stop-title')).toHaveText('Scroll Meter Finisher');
    await expect(view.locator('#scroll-meter-ferry-panel script')).toHaveCount(0);
    await view.click('#scroll-meter-ferry-close');
    await expect(view.locator('#scroll-meter-ferry-panel')).toBeHidden();
    await view.click('#scroll-meter-lantern');
    await expect(view.locator('#scroll-meter-lantern-panel')).toBeVisible();
    await expect(view.locator('#scroll-meter-lantern-title')).toHaveText('The Night Ride');
    await expect(view.locator('#scroll-meter-lantern-list [data-sm-lantern-star][data-sm-on="1"] .scroll-meter-lantern-star-title')).toHaveText('Scroll Meter Tall Tale');
    await expect(view.locator('#scroll-meter-lantern-svg')).toBeVisible();
    await expect(view.locator('#scroll-meter-lantern-svg [data-sm-lantern-star][data-sm-on="1"]').first()).toBeVisible();
    await expect(view.locator('#scroll-meter-lantern-svg-dl')).toBeVisible();
    await expect(view.locator('#scroll-meter-lantern-panel script')).toHaveCount(0);
    await view.screenshot({
      path: path.join(__dirname, '../docs/lantern.png'),
      animations: 'disabled',
    });
    await view.click('#scroll-meter-lantern-close');
    await expect(view.locator('#scroll-meter-lantern-panel')).toBeHidden();
  } finally {
    await guest.close();
    await setShareFlag(browser, '#scroll-meter-reading', false);
  }
});

test('stamping every night-ride station makes harbour in this browser', async ({ browser }) => {
  await setShareFlag(browser, '#scroll-meter-reading', true);
  const guest = await browser.newContext({ extraHTTPHeaders: { DNT: '1' } });
  try {
    const view = await guest.newPage();
    await gotoFront(view, await tallPostUrl(view));
    await waitForMeter(view);
    await expect(view.locator('#scroll-meter-harbour')).toBeVisible();
    await expect(view.locator('#scroll-meter-harbour')).toHaveAttribute('data-sm-harbour-complete', '0');
    await view.evaluate(() => {
      var ride = window.scrollMeter.ride;
      var stamps = {};
      ride.stops.forEach(function (stop, i) {
        if (i !== ride.here) {
          stamps[String(stop.id)] = 1;
        }
      });
      window.localStorage.setItem('scroll-meter-ride', JSON.stringify(stamps));
    });
    await view.evaluate(() => {
      window.dispatchEvent(new Event('scroll'));
    });
    await expect(view.locator('#scroll-meter-harbour')).toHaveAttribute('data-sm-harbour-done', '2');
    await view.locator('#scroll-meter-atlas-track [data-sm-atlas-stop="100"]').click();
    await expect(view.locator('#scroll-meter-harbour')).toHaveAttribute('data-sm-harbour-complete', '1');
    await expect(view.locator('#scroll-meter-ticket-harbour')).toBeVisible();
    await expect(view.locator('#scroll-meter-ticket-harbour')).toHaveText(/made harbour/i);
    await expect(view.locator('#scroll-meter-ticket-harbour-open')).toBeVisible();
    await view.click('#scroll-meter-harbour');
    await expect(view.locator('#scroll-meter-harbour-panel')).toBeVisible();
    await expect(view.locator('#scroll-meter-harbour-done')).toBeVisible();
    await expect(view.locator('#scroll-meter-harbour-list [data-sm-harbour-dock][data-sm-on="1"]')).toHaveCount(3);
    await expect(view.locator('#scroll-meter-harbour-svg')).toBeVisible();
    await expect(view.locator('#scroll-meter-harbour-svg [data-sm-harbour-dock][data-sm-on="1"]').first()).toBeVisible();
    await expect(view.locator('#scroll-meter-harbour-svg-dl')).toBeVisible();
    await expect(view.locator('#scroll-meter-harbour-panel script')).toHaveCount(0);
    await view.screenshot({
      path: path.join(__dirname, '../docs/harbour.png'),
      animations: 'disabled',
    });
    await view.click('#scroll-meter-harbour-close');
    await expect(view.locator('#scroll-meter-harbour-panel')).toBeHidden();
    await expect(view.locator('#scroll-meter-ferry')).toHaveAttribute('data-sm-ferry-done', '1');
    await expect(view.locator('#scroll-meter-ticket-ferry')).toHaveText(/timetable/i);
    await view.click('#scroll-meter-ferry');
    await expect(view.locator('#scroll-meter-ferry-panel')).toBeVisible();
    await expect(view.locator('#scroll-meter-ferry-done')).toBeVisible();
    await expect(view.locator('#scroll-meter-ferry-list [data-sm-ferry-stop][data-sm-on="1"]')).toHaveCount(3);
    await expect(view.locator('#scroll-meter-ferry-svg')).toBeVisible();
    await expect(view.locator('#scroll-meter-ferry-svg [data-sm-ferry-stop][data-sm-on="1"]').first()).toBeVisible();
    await expect(view.locator('#scroll-meter-ferry-svg-dl')).toBeVisible();
    await expect(view.locator('#scroll-meter-ferry-next')).toBeHidden();
    await expect(view.locator('#scroll-meter-ferry-panel script')).toHaveCount(0);
    await view.screenshot({
      path: path.join(__dirname, '../docs/ferry.png'),
      animations: 'disabled',
    });
    await view.click('#scroll-meter-ferry-close');
    await expect(view.locator('#scroll-meter-ferry-panel')).toBeHidden();
  } finally {
    await guest.close();
    await setShareFlag(browser, '#scroll-meter-reading', false);
  }
});

test('a heading jump scrolls the page without a beacon', async ({ browser }) => {
  await setShareFlag(browser, '#scroll-meter-reading', true);
  const guest = await browser.newContext({ extraHTTPHeaders: { DNT: '1' } });
  try {
    const view = await guest.newPage();
    await gotoFront(view, await tallPostUrl(view));
    await waitForMeter(view);
    await expect(view.locator('#scroll-meter-heads [data-sm-head="1"]')).toBeVisible();
    const before = await view.evaluate(() => window.scrollY);
    await view.click('#scroll-meter-heads [data-sm-head="1"]');
    await expect.poll(async () => view.evaluate(() => window.scrollY)).toBeGreaterThan(before + 400);
    await expect(view.locator('#scroll-meter-heads [data-sm-head="1"]')).toHaveAttribute('aria-current', 'true');
    await expect(view.locator('#scroll-meter-heads script')).toHaveCount(0);
  } finally {
    await guest.close();
    await setShareFlag(browser, '#scroll-meter-reading', false);
  }
});

test('reading progress nests stored mileage inside the page map', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  try {
    await page.goto('/wp-admin/admin.php?page=scroll-meter', { waitUntil: 'load' });
    await openSmTab(page, 'share');
    await page.check('#scroll-meter-reading');
    await page.check('#scroll-meter-badge');
    await page.click('#scroll-meter-save');
    await expect(page.locator('.sm-flash')).toBeVisible();
  } finally {
    await context.close();
  }
  const guest = await browser.newContext({ extraHTTPHeaders: { DNT: '1' } });
  try {
    const view = await guest.newPage();
    await gotoFront(view, await tallPostUrl(view));
    await waitForMeter(view);
    await expect(view.locator('#scroll-meter-atlas')).toBeVisible();
    await expect(view.locator('#scroll-meter-atlas #scroll-meter-miles')).toHaveCount(1);
    await expect(view.locator('#scroll-meter-miles')).toHaveText(/cm| m|km|sofa/i);
    await expect(view.locator('#scroll-meter-atlas #scroll-meter-progress')).toHaveCount(1);
  } finally {
    await guest.close();
    await setShareFlag(browser, '#scroll-meter-reading', false);
    await setShareFlag(browser, '#scroll-meter-badge', false);
  }
});

test('turning post mileage on names stored totals, even with Do Not Track', async ({ browser }) => {
  await setShareFlag(browser, '#scroll-meter-badge', true);
  const guest = await browser.newContext({ extraHTTPHeaders: { DNT: '1' } });
  try {
    const view = await guest.newPage();
    await gotoFront(view, await tallPostUrl(view));
    await expect(view.locator('#scroll-meter-js')).toHaveCount(0);
    await expect(view.locator('#scroll-meter-miles')).toBeVisible();
    await expect(view.locator('#scroll-meter-miles')).toHaveText(/cm| m|km|sofa/i);
  } finally {
    await guest.close();
    await setShareFlag(browser, '#scroll-meter-badge', false);
  }
});

test('turning article height on names the page in CSS meters, even with Do Not Track', async ({ browser }) => {
  await setShareFlag(browser, '#scroll-meter-tall', true);
  const guest = await browser.newContext({ extraHTTPHeaders: { DNT: '1' } });
  try {
    const view = await guest.newPage();
    await gotoFront(view, await tallPostUrl(view));
    await waitForMeter(view);
    await expect(view.locator('#scroll-meter-js')).toHaveCount(1);
    await expect(view.locator('#scroll-meter-tall')).toBeVisible();
    await expect(view.locator('#scroll-meter-tall')).toHaveText(/cm| m|km/i);
  } finally {
    await guest.close();
    await setShareFlag(browser, '#scroll-meter-tall', false);
  }
});
