// Uses the real tab HTML/JSON captured by PersonTabTest; Worker is deliberately simulated.
const {chromium} = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
(async () => {
  const html = fs.readFileSync('build/person-tab.html', 'utf8');
  const data = fs.readFileSync('build/person-tab-data.json', 'utf8');
  const script = fs.readFileSync('resources/js/cft.min.js', 'utf8');
  const css = fs.readFileSync('resources/css/chart.css', 'utf8');
  let requests = 0;
  const browser = await chromium.launch({channel: 'msedge', headless: true});
  try {
    const page = await browser.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.addInitScript(() => {
      window.workerCount = 0;
      window.Worker = class {
        constructor() { window.workerCount++; }
        terminate() {}
        postMessage(job) {
          window.lastJob = job;
          const svg = '<svg xmlns="http://www.w3.org/2000/svg" width="400" height="250" viewBox="0 0 400 250">'
            + '<rect x="10" y="20" width="160" height="50" fill="#c9e6ed"/>'
            + '<text x="20" y="50">Rosa Focus</text></svg>';
          setTimeout(() => this.onmessage?.({data: {id: job.id, type: 'result', svg, legend_svg: svg,
            regions: [{person_id: 'I_ROOT', kind: 'child', x: 10, y: 20, width: 160, height: 50}]}}), 0);
        }
      };
    });
    await page.route('http://localhost/**', route => {
      const url = route.request().url();
      if (url.includes('cft-data')) { requests++; return route.fulfill({contentType: 'application/json', body: data}); }
      if (url.includes('cft.min.js')) return route.fulfill({contentType: 'application/javascript', body: script});
      if (url.includes('chart.css')) return route.fulfill({contentType: 'text/css', body: css});
      if (new URL(url).pathname === '/tab') return route.fulfill({contentType: 'text/html', body: html});
      if (url.includes('individual')) return route.fulfill({contentType: 'text/html', body: 'Core individual page'});
      return route.fulfill({contentType: 'text/html', body: '<!doctype html><button id="open-tab">CFT</button>'
        + '<div id="tab-content" hidden></div>'});
    });
    await page.goto('http://localhost/');
    await page.evaluate(() => {
      document.getElementById('open-tab').onclick = async () => {
        const target = document.getElementById('tab-content');
        target.hidden = false;
        if (target.children.length) return;
        target.innerHTML = await (await fetch('/tab')).text();
        // As with core AJAX insertion, execute the external tab script after inserting its DOM.
        const loader = document.createElement('script');
        loader.src = target.querySelector('script[src]').src;
        document.body.append(loader);
      };
    });
    assert.equal(requests, 0);
    assert.equal(await page.evaluate(() => window.workerCount), 0);
    await page.locator('#open-tab').click();
    await page.waitForFunction(() => document.getElementById('cft-status')?.dataset.state === 'ready');
    assert.equal(requests, 1);
    assert.equal(await page.evaluate(() => window.workerCount), 1);
    assert.equal(await page.locator('[data-cft-view]').count(), 3);
    assert.equal(await page.locator('[data-cft-export],#cft-legend-toggle,#cft-settings-toggle,.popover').count(), 0);
    const full = await page.locator('#cft-viewer a').getAttribute('href');
    assert.ok(full.includes('family=F_ROOT') && full.includes('generations=2'));
    assert.equal(await page.locator('.cft-hit').getAttribute('role'), 'link');
    assert.equal(await page.locator('.cft-hit').getAttribute('aria-haspopup'), null);
    await page.locator('[data-cft-view="in"]').click();
    await page.locator('[data-cft-view="fit"]').click();
    assert.ok(Number(await page.locator('.cft-scene').getAttribute('data-scale')) > 0);
    await page.evaluate(() => { document.getElementById('tab-content').hidden = true; });
    await page.locator('#open-tab').click();
    assert.equal(requests, 1);
    assert.equal(await page.evaluate(() => window.workerCount), 1);
    await Promise.all([page.waitForURL(/individual/), page.locator('.cft-hit').click()]);
    assert.equal(await page.locator('body').textContent(), 'Core individual page');
    assert.deepEqual(errors, []);
    console.log('Lazy tab, reuse, compact controls, canonical link and direct person navigation passed (simulated Worker).');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
