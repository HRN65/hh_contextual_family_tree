const {chromium} = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const folder = 'build/issue16-17';
fs.mkdirSync(folder, {recursive: true});

(async () => {
  const browser = await chromium.launch({channel: 'msedge', headless: true});
  const results = [];
  try {
    const ports = process.env.CFT_TEST_PORTS ? process.env.CFT_TEST_PORTS.split(',').map(Number) : [18832, 18833];
    for (const port of ports) {
      const context = await browser.newContext({viewport: {width: 1440, height: 1100}, acceptDownloads: true});
      const page = await context.newPage();
      const errors = [];
      const runtimeDiagnostics = [];
      page.on('console', message => { if (message.type() === 'error') runtimeDiagnostics.push(message.text()); });
      page.on('response', response => {
        if (response.url().includes('cft-runtime') && response.status() >= 400) {
          runtimeDiagnostics.push(response.status() + ' ' + response.url());
          if (response.status() >= 500) response.body().then(body =>
            fs.writeFileSync(path.join(folder, `runtime-error-${port}.html`), body)).catch(() => {});
        }
      });
      page.on('pageerror', error => errors.push(error.message));
      // Capture the child document's actual print() call without opening a native print dialog.
      await page.addInitScript(() => document.addEventListener('load', event => {
        if (event.target.matches?.('iframe.cft-print-frame')) {
          const frame = event.target;
          frame.contentWindow.print = () => { window.cftPrinted = frame.contentDocument.documentElement.outerHTML; };
        }
      }, true));
      await page.goto(`http://127.0.0.1:${port}/index.php?route=/login`);
      await page.waitForLoadState('networkidle');
      await page.reload();
      await page.waitForLoadState('networkidle');
      await page.locator('[name=username]').fill('cft-admin');
      await page.locator('[name=password]').fill('Cft-Phase0-Local-Only!');
      await page.locator('form').filter({has: page.locator('[name=password]')}).locator('button[type=submit]').click();
      await page.waitForLoadState('networkidle');
      await context.request.post(`http://127.0.0.1:${port}/index.php?route=/language/de`,
        {headers: {'Accept-Encoding': 'identity'}});
      await page.goto(`http://127.0.0.1:${port}/index.php?route=/tree/cft-test/cft/I_ROOT&generations=2&family=F_ROOT`);
      const ready = async () => {
        await page.waitForFunction(() => ['ready', 'runtimeError', 'invalid'].includes(
          document.getElementById('cft-status')?.dataset.state), null, {timeout: 35000});
        assert.equal(await page.locator('#cft-status').getAttribute('data-state'), 'ready', JSON.stringify(runtimeDiagnostics));
      };
      await ready();
      assert.equal(await page.locator('#cft-legend').isHidden(), true);
      await page.locator('#cft-legend-toggle').click();
      assert.equal(await page.locator('#cft-legend').isVisible(), true);
      const legend = await page.locator('#cft-legend-image').textContent();
      for (const text of ['Kontext-Familienbaum', 'i: Als Kleinkind', 'a: Direkter Vorfahr', 'n: Keine weiteren Angaben',
        port === 18832 ? 'Andere' : 'Divers', port === 18832 ? 'unbekannt' : 'Unbekannt']) {
        assert.ok(legend.includes(text), text);
      }
      if (process.env.CFT_TEST_LEGEND_ONLY === '1') {
        console.log(port, 'Core-owned German sex labels in the original SVG legend passed');
        await context.close();
        continue;
      }
      const chartBox = await page.locator('#cft-chart').boundingBox();
      const legendBox = await page.locator('#cft-legend').boundingBox();
      assert.ok(legendBox.x >= chartBox.x + chartBox.width, 'Legend is alongside the chart');
      await page.reload();
      await ready();
      assert.equal(await page.locator('#cft-legend').isVisible(), true);
      assert.equal(await page.evaluate(() => localStorage.getItem('hh-cft-legend-open')), '1');
      const original = await page.locator('.cft-scene > svg:not(.cft-hit-overlay)').evaluate(el => el.outerHTML);
      const download = async (type, scale, legend, label) => {
        if (!(await page.locator('[data-cft-export="svg"]').isVisible())) await page.locator('#cft-export-toggle').click();
        await page.locator('#cft-export-legend').setChecked(legend);
        const event = page.waitForEvent('download');
        const button = scale ? `[data-cft-export="${type}"][data-scale="${scale}"]` : `[data-cft-export="${type}"]`;
        await page.locator(button).click();
        const item = await event;
        assert.match(item.suggestedFilename(), new RegExp(`^cft-F_ROOT-\\d{4}-\\d{2}-\\d{2}\\.${type}$`));
        const file = path.join(folder, `${port}-${label}.${type}`);
        await item.saveAs(file);
        assert.equal(await page.locator('#cft-export-status').textContent(), '');
        return fs.readFileSync(file);
      };
      const plain = await download('svg', null, false, 'plain');
      await page.locator('#cft-chart').focus();
      await page.keyboard.press('+');
      await page.keyboard.press('ArrowRight');
      const zoomed = await download('svg', null, false, 'zoomed');
      assert.equal(plain.toString(), zoomed.toString(), 'Zoom and pan do not change the export');
      const withLegend = await download('svg', null, true, 'legend');
      const inspect = xml => page.evaluate(xml => {
        const doc = new DOMParser().parseFromString(xml, 'image/svg+xml');
        return {error: Boolean(doc.querySelector('parsererror')), width: Number(doc.documentElement.getAttribute('width')),
          height: Number(doc.documentElement.getAttribute('height')),
          plot: doc.querySelectorAll('[data-cft-export-part="plot"]').length,
          legend: doc.querySelectorAll('[data-cft-export-part="legend"]').length,
          unsafe: doc.querySelectorAll('script,foreignObject,.cft-hit,.cft-popover,.cft-scene').length,
          text: doc.documentElement.textContent};
      }, xml);
      const a = await inspect(plain.toString()), b = await inspect(withLegend.toString());
      assert.equal(a.error || b.error, false);
      assert.equal(a.legend, 0); assert.equal(b.legend, 1);
      assert.equal(a.plot, 1); assert.equal(b.plot, 1);
      assert.equal(a.unsafe + b.unsafe, 0);
      assert.ok(b.text.includes('Borges, J. (2019)') && b.text.includes('10.1177/1473871619845095'));
      assert.ok(b.text.includes('Synthetic CFT fixture'));
      const pngs = [];
      for (const factor of [1, 2, 4]) {
        const bytes = await download('png', factor, true, 'png-' + factor);
        assert.equal(bytes.subarray(1, 4).toString(), 'PNG');
        assert.equal(bytes.readUInt32BE(16), Math.ceil(b.width * factor));
        assert.equal(bytes.readUInt32BE(20), Math.ceil(b.height * factor));
        pngs.push({factor, width: bytes.readUInt32BE(16), height: bytes.readUInt32BE(20), bytes: bytes.length});
      }
      if (!(await page.locator('[data-cft-export="print"]').isVisible())) await page.locator('#cft-export-toggle').click();
      await page.locator('[data-cft-export="print"]').click();
      await page.waitForFunction(() => Boolean(window.cftPrinted));
      const printed = await page.evaluate(() => window.cftPrinted);
      assert.ok(printed.includes('A4 landscape') && printed.includes('height:100%'));
      const child = await page.locator('iframe.cft-print-frame').elementHandle();
      const printFrame = await child.contentFrame();
      assert.equal(await printFrame.locator('svg[data-cft-export-part="plot"]').count(), 1);
      assert.equal(await printFrame.locator('svg[data-cft-export-part="legend"]').count(), 1);
      assert.equal(await printFrame.locator('button,form,.cft-hit').count(), 0);
      // The plot itself remains an untouched source for subsequent exports.
      assert.equal(await page.locator('.cft-scene > svg:not(.cft-hit-overlay)').evaluate(el => el.outerHTML), original);
      await page.locator('#cft-export-toggle').click();
      await page.screenshot({path: `${folder}/${port}-legend.png`, fullPage: true});
      await page.setViewportSize({width: 700, height: 1000});
      const narrow = await page.locator('#cft-legend').boundingBox();
      assert.ok(narrow.x >= 0 && narrow.x + narrow.width <= 701);
      assert.deepEqual(errors, []);
      results.push({port, legendPersistence: true, zoomIndependentSvg: true, safeSvg: true,
        printDocument: true, printDialog: 'intercepted; no PDF certification', dimensions: b, pngs});
      console.log(port, 'original DE legend, persistence, SVG/PNG 1x/2x/4x, print document and responsive layout passed');
      await context.close();
    }
    fs.writeFileSync(`${folder}/results.json`, JSON.stringify(results, null, 2));
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
