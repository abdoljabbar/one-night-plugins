const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

test('an extra scheduled status queues behind the next one without adding locked buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await page.click('[data-team-status="lunch"]');
  await page.locator('details.ts-schedule').evaluate((el) => {
    el.open = true;
  });
  const times = await page.evaluate(() => {
    const pad = (n) => String(n).padStart(2, '0');
    const settings = window.teamStatusSettings || {};
    const tz = settings.siteTz;

    function stampAt(ms) {
      try {
        const map = {};
        new Intl.DateTimeFormat('en-CA', {
          timeZone: tz || undefined,
          year: 'numeric',
          month: '2-digit',
          day: '2-digit',
          hour: '2-digit',
          minute: '2-digit',
          hour12: false
        }).formatToParts(new Date(ms)).forEach((part) => {
          map[part.type] = part.value;
        });
        const hour = map.hour === '24' ? '00' : map.hour;
        return map.year + '-' + map.month + '-' + map.day + 'T' + hour + ':' + map.minute;
      } catch (err) {
        const d = new Date(ms);
        return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
      }
    }

    return {
      next: stampAt(Date.now() + 60 * 60 * 1000),
      later: stampAt(Date.now() + 2 * 60 * 60 * 1000)
    };
  });
  await page.fill('#team-status-plan-at', times.next);
  const pendingPlan = page.waitForResponse((res) => res.url().includes('/plan') && res.request().method() === 'POST');
  await page.click('#team-status-plan-save');
  const planRes = await pendingPlan;
  expect(planRes.ok()).toBeTruthy();
  await expect(page.locator('#team-status-plan-summary')).toContainText(/Lunch/i);
  await expect(page.locator('#team-status-queue-add')).toBeVisible();

  await page.click('[data-team-status="shipping"]');
  await page.fill('#team-status-plan-at', times.later);
  const pendingQueue = page.waitForResponse((res) => res.url().includes('/queue') && res.request().method() === 'POST');
  await page.click('#team-status-queue-add');
  const queueRes = await pendingQueue;
  expect(queueRes.ok()).toBeTruthy();
  await expect(page.locator('#team-status-queue [data-ts-queue]')).toHaveCount(1);
  await expect(page.locator('#team-status-queue .team-status-label')).toHaveText(/Shipping/i);
  await expect(page.locator('#team-status-plan-summary')).toContainText(/Lunch/i);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await expect(page.locator('#team-status-pane-team')).toHaveCount(1);

  await page.click('#team-status-tab-week');
  await expect(page.locator('#team-status-hub-week .ts-week-plan').filter({ hasText: /Lunch/i }).first()).toBeVisible();
  await expect(page.locator('#team-status-hub-week .ts-week-plan').filter({ hasText: /Shipping/i }).first()).toBeVisible();

  await page.click('#team-status-tab-you');
  const pendingDrop = page.waitForResponse((res) => res.url().includes('/queue') && res.request().method() === 'DELETE');
  await page.click('#team-status-queue [data-ts-queue-drop]');
  const dropRes = await pendingDrop;
  expect(dropRes.ok()).toBeTruthy();
  await expect(page.locator('#team-status-queue [data-ts-queue]')).toHaveCount(0);
  await expect(page.locator('#team-status-plan-summary')).toContainText(/Lunch/i);
  await context.close();
});
