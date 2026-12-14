// Three small mocked loads; no webtrees server, genealogy or Pyodide startup.
const {chromium} = require('playwright');
const esbuild = require('esbuild');
const assert = require('node:assert/strict');

(async () => {
  const bundle = esbuild.buildSync({entryPoints: ['resources/js/cft.js'], bundle: true, write: false}).outputFiles[0].text;
  const browser = await chromium.launch({channel: 'msedge', headless: true});
  try {
    for (const mode of ['pending', 'http', 'drawing']) {
      const page = await browser.newPage();
      await page.route('http://cft.test/**', route => route.fulfill({body: '<!doctype html>'}));
      await page.goto('http://cft.test/');
      await page.clock.install();
      await page.evaluate(mode => {
        document.body.innerHTML = ['cft-status', 'cft-load-controls', 'cft-cancel', 'cft-retry',
          'cft-viewer', 'cft-chart', 'cft-instructions'].map(id => `<div id="${id}"></div>`).join('');
        const config = document.createElement('script');
        config.id = 'cft-config'; config.type = 'application/json';
        config.textContent = JSON.stringify({compact: true, hasRoot: true, rendererReady: true,
          moduleVersion: 'test', generations: 3, dataUrl: '/data', runtimeBase: '/runtime/',
          messages: {data: 'Loading', runtime: 'Starting', drawing: 'Drawing', timeout: 'Timed out', network: 'Network'}});
        document.body.append(config);
        window.fetch = () => mode === 'pending' ? new Promise(() => {}) : Promise.resolve(new Response(
          JSON.stringify({schema: 'cft-chart-data/1', people_map: {schema: 'cft-people-map/1', people: {a: {}}},
            request: {family: 'fictional'}, families: {f: {}}}),
          {status: mode === 'http' ? 503 : 200,
            headers: {'Server-Timing': 'read;dur=1200.5, details;dur=42.0, secret;desc="PRIVATE"'}}));
        window.Worker = class {
          postMessage(data) { this.onmessage({data: {id: data.id, type: 'progress', phase: 'drawing'}}); }
          terminate() {}
        };
      }, mode);
      await page.addScriptTag({content: bundle});
      if (mode === 'http') {
        await page.waitForFunction(() => document.getElementById('cft-status').dataset.state === 'network');
      } else {
        if (mode === 'drawing') await page.waitForFunction(() => document.getElementById('cft-status').dataset.state === 'drawing');
        await page.clock.runFor(31000);
        assert.equal(await page.locator('#cft-status').getAttribute('data-state'), 'timeout');
      }
      const text = await page.locator('#cft-status').textContent();
      assert.match(text, /g=3/);
      assert.match(text, /limit=30s/);
      assert.doesNotMatch(text, /PRIVATE|fictional|cft\.test/);
      if (mode === 'pending') assert.match(text, /phase=data.*t=30\.0s.*HTTP=pending/);
      if (mode === 'http') assert.match(text, /HTTP=503/);
      if (mode === 'drawing') {
        assert.match(text, /phase=drawing/);
        assert.match(text, /server-read=1200\.5ms/);
        assert.match(text, /people=1.*families=1.*worker=cold/);
      }
      await page.close();
    }
    console.log('PASS: data timeout, HTTP error and drawing timeout diagnostics; safe numeric timings.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exit(1); });
