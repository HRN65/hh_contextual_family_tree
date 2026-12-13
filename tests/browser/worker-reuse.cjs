// Both marked disposable cores use the packaged renderer.
const {chromium} = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
(async () => {
  const browser = await chromium.launch({channel: 'msedge', headless: true});
  const results = [];
  try {
    for (const port of [18832, 18833]) {
      const context = await browser.newContext();
      const page = await context.newPage();
      const errors = [];
      page.on('pageerror', e => errors.push(e.message));
      await page.addInitScript(() => {
        window.cftRenders = [];
        window.cftWorkers = {created: 0, terminated: 0};
        const NativeWorker = window.Worker;
        window.Worker = class extends NativeWorker {
          constructor(...args) {
            if (args[1]?.type !== 'module') throw new Error('CFT requires a module worker');
            super(...args); window.cftWorkers.created++; window.cftLastWorker = this; }
          terminate() { window.cftWorkers.terminated++; super.terminate(); }
        };
        document.addEventListener('cft:rendered', event => {
          const {elapsed, metrics} = event.detail;
          window.cftRenders.push({elapsed, metrics});
        }, true);
      });
      await page.goto(`http://127.0.0.1:${port}/index.php?route=/login`);
      await page.waitForLoadState('networkidle');
      await page.reload(); await page.waitForLoadState('networkidle');
      await page.locator('[name=username]').fill('cft-admin');
      await page.locator('[name=password]').fill('Cft-Phase0-Local-Only!');
      await page.locator('form').filter({has: page.locator('[name=password]')}).locator('button[type=submit]').click();
      await page.waitForLoadState('networkidle');
      await page.goto(`http://127.0.0.1:${port}/index.php?route=/tree/cft-test/cft/I_MULTI&generations=2&family=F_MULTI1`);
      const rendered = async n => {
        try {
          await page.waitForFunction(n => window.cftRenders.length >= n, n, {timeout: 35000});
        } catch (error) {
          console.log('Worker reuse diagnostic', port, n, await page.evaluate(() => ({
            url: location.href, count: window.cftRenders.length, workers: window.cftWorkers,
            state: document.getElementById('cft-status')?.dataset.state,
            message: document.getElementById('cft-status')?.textContent,
          })));
          throw error;
        }
      };
      await rendered(1);
      for (let i = 0; i < 10; i++) {
        await page.locator('#cft-partner').selectOption(i % 2 ? 'F_MULTI1' : 'F_MULTI2');
        await page.locator('form').filter({has:page.locator('#cft-partner')})
          .locator('button[type=submit]').click();
        await rendered(i + 2);
        assert.equal(new URL(page.url()).searchParams.get('family'), i % 2 ? 'F_MULTI1' : 'F_MULTI2');
      }
      const snapshot = await page.evaluate(() => ({renders: window.cftRenders, workers: window.cftWorkers}));
      assert.deepEqual(snapshot.workers, {created: 1, terminated: 0});
      const firstResources = snapshot.renders[0].metrics.resources;
      for (const name of ['pyodide.mjs', 'cft_preprocessing.py', 'cft_cairo_renderer.py', 'adapter.py',
        'cairo/__init__.py', 'gi/repository/Pango.py', 'gi/repository/PangoCairo.py']) {
        assert.equal(firstResources.filter(r => r.name.endsWith(name)).length, 1, name);
      }
      for (const r of snapshot.renders) assert.deepEqual(r.metrics.resources, firstResources);
      const heaps = snapshot.renders.map(r => r.metrics.wasmHeap);
      assert.equal(new Set(heaps).size, 1, 'Wasm heap must stay stable across 10 switches');
      assert.ok(Math.max(...snapshot.renders.slice(1).map(r => r.elapsed)) < 100,
        'Two-generation warm drawing on reference hardware must stay below 100ms');
      fs.mkdirSync('build/issue40', {recursive: true});
      fs.writeFileSync(`build/issue40/reuse-${port}.json`, JSON.stringify(snapshot, null, 2));
      await page.goBack(); await rendered(12);
      await page.goForward(); await rendered(13);
      assert.deepEqual(await page.evaluate(() => window.cftWorkers), {created: 1, terminated: 0});
      // Stale output cannot replace the current scene or turn it into an invalid state.
      await page.evaluate(() => window.cftLastWorker.dispatchEvent(new MessageEvent('message', {
        data: {id: -1, type: 'result', svg: 'invalid stale output'},
      })));
      assert.equal(await page.locator('#cft-status').getAttribute('data-state'), 'ready');
      // pagehide disposes the retained runtime, including BFCache lifecycle.
      await page.evaluate(() => dispatchEvent(new PageTransitionEvent('pagehide')));
      assert.equal(await page.evaluate(() => window.cftWorkers.terminated), 1);
      await page.evaluate(() => dispatchEvent(new PageTransitionEvent('pageshow', {persisted: true})));
      await rendered(14);
      assert.deepEqual(await page.evaluate(() => window.cftWorkers), {created: 2, terminated: 1});
      assert.deepEqual(errors, []);
      // A failure while initializing a fresh runtime must allow a clean retry.
      await page.evaluate(() => dispatchEvent(new PageTransitionEvent('pagehide')));
      await page.route(url => url.href.endsWith('adapter.py'), route => route.fulfill({status: 503, body: ''}));
      await page.evaluate(() => dispatchEvent(new PageTransitionEvent('pageshow', {persisted: true})));
      await page.waitForFunction(() => document.getElementById('cft-status').dataset.state === 'runtimeError');
      assert.deepEqual(await page.evaluate(() => window.cftWorkers), {created: 3, terminated: 3});
      await page.unrouteAll({behavior: 'ignoreErrors'});
      await page.locator('#cft-retry').click();
      await rendered(15);
      assert.deepEqual(await page.evaluate(() => window.cftWorkers), {created: 4, terminated: 3});
      results.push({port, browser: browser.version(), cpu: require('node:os').cpus()[0].model, ...snapshot});
      console.log(port, 'one runtime load, 10 root switches, stable Wasm heap, back/forward and pagehide/retry passed');
      await context.close();
    }
    fs.mkdirSync('build/issue40', {recursive: true});
    fs.writeFileSync('build/issue40/reuse-results.json', JSON.stringify(results, null, 2));
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
