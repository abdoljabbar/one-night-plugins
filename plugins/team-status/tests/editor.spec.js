const { test, expect } = require('../../../tools/node_modules/@playwright/test');
const { login } = require('./login');

async function dismissEditorChrome(page) {
  await page.evaluate(() => {
    try {
      if (window.wp && wp.data && wp.data.dispatch('core/preferences')) {
        wp.data.dispatch('core/preferences').set('core/edit-post', 'welcomeGuide', false);
        wp.data.dispatch('core/preferences').set('core', 'welcomeGuide', false);
      }
    } catch (err) {
      // Older editors store the guide as a feature flag.
    }
    try {
      const editPost = window.wp && wp.data && wp.data.select('core/edit-post');
      const toggle = window.wp && wp.data && wp.data.dispatch('core/edit-post');
      if (editPost && toggle && editPost.isFeatureActive && editPost.isFeatureActive('welcomeGuide')) {
        toggle.toggleFeature('welcomeGuide');
      }
    } catch (err) {
      // Guide already closed.
    }
  });
  await page.keyboard.press('Escape');
}

async function openTeamSidebar(page) {
  const pinned = page.locator('.interface-pinned-items button[aria-label="Team Status"]');
  if (await pinned.count()) {
    await pinned.first().click();
    return;
  }
  const headerButton = page.getByRole('button', { name: 'Team Status' });
  if (await headerButton.count()) {
    await headerButton.first().click();
    return;
  }
  const options = page.locator('button[aria-label="Options"]');
  if (await options.count()) {
    await options.first().click();
    await page.getByRole('menuitem', { name: 'Team Status' }).click();
  }
}

test('the block editor shows team presence without adding locked status buttons', async ({ browser }) => {
  const { page, context } = await login(browser, 'jabbar');
  await page.goto('/wp-admin/post-new.php');
  await page.waitForSelector('.edit-post-header, .editor-header, .interface-interface-skeleton__header');
  await dismissEditorChrome(page);
  await openTeamSidebar(page);
  await expect(page.locator('#team-status-editor')).toBeVisible({ timeout: 15000 });
  await expect(page.locator('#team-status-editor .ts-card')).not.toHaveCount(0);
  await expect(page.locator('#team-status-editor .ts-you-badge')).toHaveText(/You/i);
  await expect(page.locator('[data-team-status]')).toHaveCount(6);
  await expect(page.locator('#team-status-editor [data-team-status]')).toHaveCount(0);
  await context.close();
});
