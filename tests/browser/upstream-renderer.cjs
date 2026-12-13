// Optional real-worker/native comparison for the current pin. Needs marked test sites and tests/native-renderer.py outputs.
const {chromium} = require('playwright');
const esbuild = require('esbuild');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const pin = JSON.parse(fs.readFileSync('resources/runtime/manifest.json')).cft_commit;
const output = 'build/issue45';
fs.mkdirSync(output, {recursive: true});
esbuild.buildSync({entryPoints: ['resources/js/svg-validation.js'], bundle: true, format: 'iife',
  globalName: 'CftValidation', outfile: output + '/validation-test.js'});
(async () => {
  const browser = await chromium.launch({channel: 'msedge', headless: true});
  const results = [];
  try {
    for (const port of [18832, 18833]) {
      const context = await browser.newContext({viewport: {width: 1240, height: 850}});
      const page = await context.newPage();
      await page.goto(`http://127.0.0.1:${port}/index.php?route=/login`);
      await page.waitForLoadState('networkidle'); await page.reload(); await page.waitForLoadState('networkidle');
      await page.locator('[name=username]').fill('cft-admin');
      await page.locator('[name=password]').fill('Cft-Phase0-Local-Only!');
      await page.locator('form').filter({has: page.locator('[name=password]')}).locator('button[type=submit]').click();
      await page.waitForLoadState('networkidle');
      const response = await context.request.get(`http://127.0.0.1:${port}/index.php?route=/tree/cft-test/cft/I_MULTI&generations=2&family=F_MULTI1`);
      const html = await response.text();
      const config = JSON.parse(html.match(/<script type="application\/json" id="cft-config">([^<]+)<\/script>/)[1]);
      assert.equal(config.rendererReady, true);
      await page.addScriptTag({path: output + '/validation-test.js'});
      const workerEvent = page.waitForEvent('worker');
      await page.evaluate(base => { window.testWorker = new Worker(base + 'cft-worker.js', {type: 'module'}); }, config.runtimeBase);
      const worker = await workerEvent;
      let id = 0;
      const draw = payload => page.evaluate(({payload, labels, base, id}) => new Promise((resolve, reject) => {
        const timeout = setTimeout(() => reject(Error('render timeout')), 30000);
        window.testWorker.onerror = e => { clearTimeout(timeout); reject(Error(e.message)); };
        window.testWorker.onmessage = ({data}) => {
          if (data.id !== id || !['result', 'error'].includes(data.type)) return;
          clearTimeout(timeout); resolve(data);
        };
        window.testWorker.postMessage({id, base, labels, payload});
      }), {payload, labels: config.labels, base: config.runtimeBase, id: ++id});
      const first = JSON.parse(fs.readFileSync('tests/reference/fixtures/sample-people.json', 'utf8'));
      const payload = (document, g) => ({schema: 'cft-chart-data/1', people_map: {...document, generations: g + 2},
        renderer: {visible_generations: g + 1}, tree_name: 'Synthetic runtime reference'});
      assert.equal((await draw(payload(first, 2))).type, 'result');
      await worker.evaluate(async source => { const py = await initialization; await py.runPythonAsync(source); },
        fs.readFileSync('tests/runtime/measure_text.py', 'utf8'));
      for (const fixture of ['sample-people', 'cft-test-people', 'dense-six']) {
        const document = JSON.parse(fs.readFileSync(fixture === 'dense-six' ? 'build/spike-pyodide/inputs/dense-six.json'
          : `tests/reference/fixtures/${fixture}.json`, 'utf8'));
        for (const g of fixture === 'dense-six' ? [6] : [2, 6]) {
          const times = [];
          let result;
          for (let sample = 0; sample < 3; sample++) {
            await worker.evaluate(async () => { const py = await initialization; await py.runPythonAsync('measurements.clear()'); });
            result = await draw(payload(document, g));
            assert.equal(result.type, 'result', `${port}/${fixture}/${g}`);
            times.push(result.elapsed);
          }
          const measured = JSON.parse(await worker.evaluate(async () => {
            const py = await initialization; return await py.runPythonAsync('json.dumps(measurements)');
          }));
          await page.evaluate(({result, ids}) => {
            CftValidation.validateSvg(result, new Set(ids));
            CftValidation.validateSvg({svg: result.legend_svg, regions: []}, new Set());
          }, {result, ids: Object.keys(document.people)});
          const native = JSON.parse(fs.readFileSync(`build/native-renderer/${pin}/${fixture}-${g}.json`, 'utf8'));
          const actualGlyphs = result.regions.filter(r => r.kind !== 'label');
          const nativeGlyphs = native.regions.filter(r => r.kind !== 'label');
          assert.deepEqual(actualGlyphs.map(r => [r.person_id, r.kind]), nativeGlyphs.map(r => [r.person_id, r.kind]));
          let glyphDifference = 0;
          for (let i = 0; i < actualGlyphs.length; i++) {
            for (const key of ['x','y','width','height']) glyphDifference = Math.max(glyphDifference, Math.abs(actualGlyphs[i][key] - nativeGlyphs[i][key]));
          }
          assert.ok(glyphDifference < 1e-6, 'Original person/child geometry preserved');
          const nativeText = new Map(native.measurements.map(m => [m.text + '/' + m.size.toFixed(5), m]));
          const textDifferences = measured.filter(m => nativeText.has(m.text + '/' + m.size.toFixed(5))).map(m => {
            const n = nativeText.get(m.text + '/' + m.size.toFixed(5));
            return {text: m.text, width_px: Math.abs(m.width_px - n.width_px), height_px: Math.abs(m.height_px - n.height_px)};
          });
          assert.ok(textDifferences.length > 10, 'Native/browser text measurement samples must overlap');
          assert.ok(textDifferences.every(m => Number.isFinite(m.width_px) && Number.isFinite(m.height_px)));
          fs.writeFileSync(`${output}/${port}-${fixture}-${g}.svg`, result.svg);
          fs.writeFileSync(`${output}/${port}-${fixture}-${g}-legend.svg`, result.legend_svg);
          fs.writeFileSync(`${output}/${port}-${fixture}-${g}-measurements.json`, JSON.stringify({native: native.measurements, browser: measured}, null, 2));
          await page.evaluate(svg => { document.body.innerHTML = svg; }, result.svg);
          await page.screenshot({path: `${output}/${port}-${fixture}-${g}.png`});
          results.push({port, fixture, generations: g, warm_worker_ms: times, regions: result.regions.length,
            maximum_glyph_difference_px: glyphDifference, matched_text_measurements: textDifferences.length,
            maximum_ink_width_difference_px: Math.max(...textDifferences.map(m => m.width_px)),
            maximum_ink_height_difference_px: Math.max(...textDifferences.map(m => m.height_px)),
            wasm_heap_bytes: result.metrics.wasmHeap});
        }
      }
      await page.evaluate(() => window.testWorker.terminate());
      await context.close();
      console.log(port, '0.9.3 reference inputs, 2/6 generations, dense fixture, SVG validation, ink bounds and warm timings passed');
    }
    fs.writeFileSync(output + '/renderer-results.json', JSON.stringify({pin, browser: browser.version(),
      cpu: require('node:os').cpus()[0].model, results}, null, 2));
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
