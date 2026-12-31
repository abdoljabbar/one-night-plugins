async function login(browser, user) {
  const context = await browser.newContext();
  const page = await context.newPage();
  let last = null;
  for (let attempt = 0; attempt < 3; attempt++) {
    try {
      await page.goto('/wp-login.php', { waitUntil: 'domcontentloaded' });
      await page.fill('#user_login', user);
      await page.fill('#user_pass', 'vibe');
      await page.click('#wp-submit');
      await page.waitForURL(/wp-admin/, { waitUntil: 'domcontentloaded', timeout: 20000 });
      return { context, page };
    } catch (err) {
      last = err;
    }
  }
  throw last;
}

module.exports = { login };
