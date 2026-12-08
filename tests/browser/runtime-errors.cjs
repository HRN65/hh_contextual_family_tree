// Error/cancellation checks against disposable sites with test-only renderer bindings installed.
const {chromium} = require('playwright');
const assert = require('node:assert/strict');

(async () => {
  const browser = await chromium.launch({channel: 'msedge', headless: true});
  try {
    for (const port of [18832, 18833]) {
      const context = await browser.newContext();
      const page = await context.newPage();
      await page.goto(`http://127.0.0.1:${port}/index.php?route=/login`);
      await page.waitForLoadState('networkidle');
      await page.reload();
      await page.waitForLoadState('networkidle');
      await page.locator('[name=username]').fill('cft-admin');
      await page.locator('[name=password]').fill('Cft-Phase0-Local-Only!');
      await page.locator('form').filter({has: page.locator('[name=password]')})
        .locator('button[type=submit]').click();
      await page.waitForLoadState('networkidle');
      const url = `http://127.0.0.1:${port}/index.php?route=/tree/cft-test/cft/I_ROOT&generations=2&family=F_ROOT`;
      const state = expected => page.waitForFunction(value => document.querySelector('#cft-status')?.dataset.state === value,
        expected, {timeout: 35000});
      await page.route('**/*cft-data*', route => route.fulfill({status: 503, body: 'Synthetic unavailable response'}));
      await page.goto(url);
      await state('network');
      assert.equal(await page.locator('#cft-retry').isVisible(), true);
      await page.unrouteAll({behavior: 'ignoreErrors'});
      await page.click('#cft-retry');
      await state('ready');

      await page.route('**/*cft-data*', async route => {
        await new Promise(resolve => setTimeout(resolve, 2000));
        try { await route.continue(); } catch { /* client cancellation is expected */ }
      });
      await page.reload();
      await state('data');
      await page.click('#cft-cancel');
      await state('cancelled');
      assert.equal(await page.locator('#cft-chart svg').count(), 0);
      await page.unrouteAll({behavior: 'ignoreErrors'});
      await page.click('#cft-retry');
      await state('ready');

      // Real page CSP blocks Worker creation while allowing the page's same-origin scripts/data.
      await page.route(url => (url.searchParams.get('route') || '').includes('/cft/I_ROOT'), async route => {
        const response = await route.fetch();
        const headers = {...response.headers(), 'content-security-policy':
          "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; worker-src 'none'; connect-src 'self'; img-src 'self' data:"};
        delete headers['content-encoding'];
        delete headers['content-length'];
        await route.fulfill({status: response.status(), headers, body: await response.body()});
      });
      await page.reload();
      await state('runtimeError');
      assert.equal(await page.locator('#cft-chart svg').count(), 0);
      await page.unrouteAll({behavior: 'ignoreErrors'});

      // Advance the main-thread deadline deterministically while an HTTP request is held.
      await page.clock.install();
      await page.route('**/*cft-data*', () => new Promise(() => {}));
      await page.reload();
      await state('data');
      await page.clock.fastForward(31000);
      await state('timeout');
      await page.unrouteAll({behavior: 'ignoreErrors'});
      console.log(port, 'Network/retry, cancellation/stale response, strict CSP and timeout passed');
      await context.close();
    }
  } finally {await browser.close();}
})().catch(error => {console.error(error);process.exitCode = 1;});
