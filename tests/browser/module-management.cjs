// Optional live smoke test. Requires Playwright and disposable loopback test sites.
const {chromium} = require('playwright');
const fs = require('node:fs');
(async () => {
  const browser = await chromium.launch({channel: 'msedge', headless: true});
  try {
    for (const port of [18822, 18823]) {
      const page = await browser.newPage({viewport: {width: 1440, height: 1000}});
      // Start on the login page; avoid a protected-page redirect/session race in dev core.
      await page.route('**/favicon.ico', route => route.abort());
      await page.goto(`http://127.0.0.1:${port}/index.php?route=/login`);
      await page.waitForLoadState('networkidle');
      await page.locator('input[name=username]').fill('cft-admin');
      await page.locator('input[name=password]').fill('Cft-Phase0-Local-Only!');
      await page.locator('form').filter({has: page.locator('input[name=password]')})
        .locator('button[type=submit]').click();
      await page.waitForLoadState('networkidle');
      await page.goto(`http://127.0.0.1:${port}/index.php?route=/admin/modules`);
      await page.waitForLoadState('networkidle');
      console.log('Module page', port, page.url());
      const row = page.locator('tr').filter({hasText: /Contextual family tree|Kontext-Familienbaum/});
      await row.waitFor({state: 'visible'});
      const text = await row.innerText();
      if (!text.includes('0.1.0') || !text.includes('Hermann Hartenthaler')) {
        throw new Error(`Missing module metadata on ${port}: ${text}`);
      }
      fs.mkdirSync('build/screenshots', {recursive: true});
      await row.screenshot({path: `build/screenshots/modules-${port}.png`});
      console.log(port, page.url(), text.replace(/\s+/g, ' '));
      await page.close();
    }
  } finally {
    await browser.close();
  }
})().catch(error => {console.error(error); process.exitCode = 1;});
