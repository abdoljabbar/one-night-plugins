#!/usr/bin/env node
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');
const { chromium } = require('../../../tools/node_modules/playwright-core');

const root = path.resolve(__dirname, '../../..');
const docs = path.join(root, 'plugins/team-status/docs');
const sandbox = path.join(root, 'sandbox');

function wpEval(file) {
  execFileSync(sandbox, ['wp', 'eval-file', file], { cwd: root, stdio: 'inherit' });
}

async function login(page, user) {
  await page.goto('http://127.0.0.1:8947/wp-login.php', { waitUntil: 'domcontentloaded' });
  await page.fill('#user_login', user);
  await page.fill('#user_pass', 'vibe');
  await page.click('#wp-submit');
  await page.waitForURL(/wp-admin/, { waitUntil: 'domcontentloaded', timeout: 20000 });
}

(async () => {
  wpEval(path.join(__dirname, 'seed-capture.php'));
  const browser = await chromium.launch({ channel: 'chrome' });
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  await login(page, 'jabbar');
  await page.goto('http://127.0.0.1:8947/wp-admin/index.php', { waitUntil: 'domcontentloaded' });
  await page.waitForSelector('#wp-admin-bar-team-status .ts-hub');
  await page.waitForTimeout(300);
  await page.screenshot({ path: path.join(docs, 'hub.png') });
  await page.locator('#team_status_widget').scrollIntoViewIfNeeded();
  await page.waitForSelector('#team_status_widget .ts-card');
  await page.waitForTimeout(200);
  await page.locator('#team_status_widget').screenshot({ path: path.join(docs, 'dashboard.png') });
  await page.click('#wp-admin-bar-team-status > a');
  await page.waitForSelector('#team-status-panel >> visible=true');
  await page.waitForSelector('#team-status-pane-team >> visible=true');
  await page.waitForSelector('#team-status-panel .ts-card[data-ts-name="Maya"] .ts-cheers .ts-cheer');
  await page.locator('#team-status-panel details.ts-schedule').evaluate((el) => {
    el.open = false;
  }).catch(() => {});
  await page.waitForTimeout(200);
  await page.locator('#team-status-panel').screenshot({ path: path.join(docs, 'hub-panel.png') });
  await page.click('#team-status-tab-week');
  await page.waitForSelector('#team-status-pane-week >> visible=true');
  await page.waitForSelector('#team-status-hub-week .ts-week-day');
  await page.waitForTimeout(200);
  await page.locator('#team-status-panel').screenshot({ path: path.join(docs, 'hub-week.png') });
  await page.keyboard.press('Escape');
  await page.goto('http://127.0.0.1:8947/wp-admin/users.php?page=team-status', { waitUntil: 'domcontentloaded' });
  await page.waitForSelector('#team-status-grid .ts-card');
  await page.waitForSelector('#team-status-week .ts-week-day');
  await page.waitForTimeout(200);
  await page.screenshot({ path: path.join(docs, 'team-page.png') });
  await page.goto('http://127.0.0.1:8947/wp-admin/users.php', { waitUntil: 'domcontentloaded' });
  await page.waitForSelector('.column-team_status .ts-user-pill');
  await page.waitForTimeout(200);
  await page.screenshot({ path: path.join(docs, 'users.png') });
  await browser.close();

  const wporg = path.join(root, 'plugins/team-status/.wordpress-org');
  fs.copyFileSync(path.join(docs, 'hub-panel.png'), path.join(wporg, 'screenshot-1.png'));
  fs.copyFileSync(path.join(docs, 'team-page.png'), path.join(wporg, 'screenshot-2.png'));
  fs.copyFileSync(path.join(docs, 'users.png'), path.join(wporg, 'screenshot-3.png'));

  const frames = ['hub.png', 'hub-panel.png', 'hub-week.png', 'team-page.png', 'users.png'].map((name) => path.join(docs, name));
  const list = path.join(docs, 'demo-frames.txt');
  fs.writeFileSync(list, frames.map((file) => `file '${file}'\nduration 1.4\n`).join('') + `file '${frames[frames.length - 1]}'\n`);
  execFileSync('/usr/bin/ffmpeg', [
    '-y', '-f', 'concat', '-safe', '0', '-i', list,
    '-vf', 'scale=720:450:force_original_aspect_ratio=decrease,pad=720:450:(ow-iw)/2:(oh-ih)/2:black,fps=8',
    '-pix_fmt', 'yuv420p',
    path.join(docs, 'demo.mp4'),
  ], { stdio: 'inherit' });
  execFileSync('/usr/bin/ffmpeg', [
    '-y', '-i', path.join(docs, 'demo.mp4'),
    '-vf', 'fps=6,scale=720:450:force_original_aspect_ratio=decrease,pad=720:450:(ow-iw)/2:(oh-ih)/2:black,split[s0][s1];[s0]palettegen[p];[s1][p]paletteuse',
    '-loop', '0',
    path.join(docs, 'demo.gif'),
  ], { stdio: 'inherit' });
  fs.unlinkSync(list);

  wpEval(path.join(__dirname, 'restore-capture.php'));
})().catch((err) => {
  console.error(err);
  process.exit(1);
});
