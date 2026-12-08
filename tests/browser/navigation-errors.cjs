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
      await page.locator('form').filter({has: page.locator('[name=password]')}).locator('button[type=submit]').click();
      await page.waitForLoadState('networkidle');
      const state = async value => {
        try { await page.waitForFunction(value => document.getElementById('cft-status')?.dataset.state === value,
          value, {timeout: 35000}); } catch (error) {
          console.log('Navigation diagnostic', port, value, page.url(), await page.locator('#cft-status').textContent(),
            await page.locator('#cft-config').textContent()); throw error;
        }
      };
      const select = xref => page.locator('#cft-xref').evaluate((element, value) => {
        element.tomselect.addOption({value, text: value});
        element.tomselect.setValue(value);
      }, xref);
      await page.goto(`http://127.0.0.1:${port}/index.php?route=/tree/cft-test/cft/I_MULTI&generations=2&family=F_MULTI1`);
      await state('ready');
      await select('I_ABT');
      await page.locator('.wt-page-options button[type=submit]').click();
      await page.waitForURL(url => url.searchParams.get('route').endsWith('/I_ABT'));
      await state('noRoot');
      assert.equal(await page.locator('#cft-viewer').isHidden(), true);
      assert.equal(await page.locator('.cft-hit,.cft-scene').count(), 0);
      await page.goBack();
      await state('ready');
      const target = url => (url.searchParams.get('route') || '').endsWith('/cft/I_MULTI')
        && !url.searchParams.has('family');
      await page.route(target, route => route.fulfill({status: 404, contentType: 'text/html', body: 'Not available'}));
      await select('I_SPOUSE2');
      await page.locator('.wt-page-options button[type=submit]').click();
      await state('network');
      assert.equal(await page.locator('.cft-hit,.cft-scene,.cft-popover').count(), 0);
      await page.unrouteAll({behavior: 'ignoreErrors'});
      await page.locator('#cft-retry').click();
      await state('ready');
      assert.equal(await page.locator('#cft-xref').inputValue(), 'I_MULTI');
      let release;
      await page.route(target, async route => {
        await new Promise(resolve => { release = resolve; });
        await route.continue().catch(() => {});
      });
      await select('I_SPOUSE2');
      const waiting = page.waitForRequest(request => target(new URL(request.url())));
      await page.locator('.wt-page-options button[type=submit]').click();
      await waiting;
      await page.locator('#cft-cancel').click();
      await state('cancelled');
      release();
      await page.waitForTimeout(100);
      assert.equal(await page.locator('.cft-scene').count(), 0);
      assert.equal(await page.locator('#cft-status').getAttribute('data-state'), 'cancelled');
      await page.unrouteAll({behavior: 'ignoreErrors'});
      await page.locator('#cft-retry').click();
      await state('ready');
      assert.equal(await page.locator('#cft-xref').inputValue(), 'I_MULTI');
      await page.evaluate(() => dispatchEvent(new PageTransitionEvent('pageshow', {persisted: true})));
      await state('ready');
      assert.equal(await page.locator('#cft-xref').inputValue(), 'I_MULTI');
      console.log(port, 'no-root/back, denied navigation, cancellation/stale response, retry and persisted-pageshow passed');
      await context.close();
    }
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
