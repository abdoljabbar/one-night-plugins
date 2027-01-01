const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

async function clearDuty(page) {
  await page.evaluate(async () => {
    const settings = window.teamStatusSettings;
    if (!settings || !settings.dutyUrl) {
      return;
    }
    const rows = Array.isArray(settings.duty) ? settings.duty.slice() : [];
    for (const row of rows) {
      if (!row || !row.user || !row.from) {
        continue;
      }
      await fetch(settings.dutyUrl + '?user=' + encodeURIComponent(row.user) + '&from=' + encodeURIComponent(row.from), {
        method: 'DELETE',
        credentials: 'same-origin',
        headers: { 'X-WP-Nonce': settings.nonce },
      });
    }
  });
}

test('on-call rotation marks the team without adding locked buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/index.php');
  await clearDuty(page);
  await page.reload();
  const picked = await page.evaluate(() => {
    const settings = window.teamStatusSettings || {};
    const roster = Array.isArray(settings.roster) ? settings.roster : [];
    const maya = roster.find((row) => String(row.name || '').toLowerCase() === 'maya');
    return {
      today: settings.siteToday || '',
      maya: maya ? String(maya.id) : '',
    };
  });
  expect(picked.today).toMatch(/^\d{4}-\d{2}-\d{2}$/);
  expect(picked.maya).not.toBe('');
  await page.click('#wp-admin-bar-team-status > a');
  await expect(page.locator('#team-status-panel')).toBeVisible();
  await expect(page.locator('#team-status-pane-team')).toBeVisible();
  await expect(page.locator('#team-status-hub-duty')).toBeVisible();
  await page.selectOption('#team-status-hub-duty-user', picked.maya);
  await page.fill('#team-status-hub-duty-from', picked.today);
  await page.fill('#team-status-hub-duty-to', picked.today);
  const pending = page.waitForResponse((res) => res.url().includes('/duty') && res.request().method() === 'POST');
  await page.click('#team-status-hub-duty-add');
  expect((await pending).ok()).toBeTruthy();
  await expect(page.locator('#team-status-hub-duty .ts-duty-chip[data-team-user="' + picked.maya + '"]')).toBeVisible();
  await expect(page.locator('#team-status-panel .ts-card[data-team-user="' + picked.maya + '"] .ts-duty-badge')).toBeVisible();
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-sort')).toHaveCount(0);
  await page.click('#team-status-tab-week');
  await expect(page.locator('#team-status-hub-week .ts-week-day[data-ts-day="' + picked.today + '"]')).toHaveClass(/is-duty/);
  await expect(page.locator('#team-status-hub-week .ts-week-day[data-ts-day="' + picked.today + '"] .ts-week-duty')).toBeVisible();
  await expect(page.locator('#team-status-hub-month .ts-month-day[data-ts-day="' + picked.today + '"]')).toHaveClass(/is-duty/);
  await page.goto('/wp-admin/users.php');
  const pill = page.locator('tr', { hasText: 'maya@example.test' }).locator('.column-team_status .ts-user-pill');
  await expect(pill.locator('.ts-duty-badge')).toBeVisible();
  await expect(pill.locator('.team-status-label')).not.toBeEmpty();
  await expect(pill.locator('.team-status-label')).not.toHaveText(/offline/i);
  await page.goto('/wp-admin/users.php?page=team-status');
  await expect(page.locator('#team-status-page-duty .ts-duty-chip[data-team-user="' + picked.maya + '"]')).toBeVisible();
  await expect(page.locator('#team-status-week .ts-week-day[data-ts-day="' + picked.today + '"]')).toHaveClass(/is-duty/);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await context.close();

  const maya = await login(browser, 'maya');
  await maya.page.goto('/wp-admin/index.php');
  await expect(maya.page.locator('#wp-admin-bar-team-status .ts-hub')).toHaveClass(/ts-hub-duty/);
  await maya.page.goto('/wp-admin/index.php');
  await maya.page.evaluate(async (row) => {
    const settings = window.teamStatusSettings;
    if (settings && settings.dutyUrl && row.maya && row.today) {
      await fetch(settings.dutyUrl + '?user=' + encodeURIComponent(row.maya) + '&from=' + encodeURIComponent(row.today), {
        method: 'DELETE',
        credentials: 'same-origin',
        headers: { 'X-WP-Nonce': settings.nonce },
      });
    }
  }, picked);
  await maya.context.close();
});
