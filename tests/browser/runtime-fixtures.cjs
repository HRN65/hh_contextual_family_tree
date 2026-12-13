// Isolated test-site runtime only. Both golden fixtures, 2/6 generations and a dense case.
const {chromium} = require('playwright');
const fs = require('node:fs');
const assert = require('node:assert/strict');

(async () => {
  const browser = await chromium.launch({channel: 'msedge', headless: true});
  const results = [];
  const pin = JSON.parse(fs.readFileSync('resources/runtime/manifest.json')).cft_commit;
  try {
    for (const port of [18832, 18833]) {
      const context = await browser.newContext();
      const page = await context.newPage();
      await page.goto(`http://127.0.0.1:${port}/index.php?route=/login`);
      await page.waitForLoadState('networkidle');
      await page.reload();
      await page.waitForLoadState('networkidle');
      const response = await context.request.get(`http://127.0.0.1:${port}/index.php?route=/tree/cft-test/cft/I_MULTI&generations=2&family=F_MULTI1`);
      const html = await response.text();
      const config = JSON.parse(html.match(/<script type="application\/json" id="cft-config">([^<]+)<\/script>/)[1]);
      assert.equal(config.rendererReady, true);
      for (const fixture of ['sample-people', 'cft-test-people', 'dense-six']) {
        const path = fixture === 'dense-six' ? 'build/spike-pyodide/inputs/dense-six.json'
          : `tests/reference/fixtures/${fixture}.json`;
        const document = JSON.parse(fs.readFileSync(path, 'utf8'));
        for (const g of fixture === 'dense-six' ? [6] : [2, 6]) {
          for (const cache of ['cold', 'warm']) {
            if (cache === 'cold') {
              const session = await context.newCDPSession(page);
              await session.send('Network.clearBrowserCache');
              await session.detach();
            }
            const payload = {schema: 'cft-chart-data/1', request: {family: 'synthetic'},
              renderer: {visible_generations: g + 1}, people_map: {...document, generations: g + 2},
              tree_name: 'Synthetic runtime reference'};
            const result = await page.evaluate(({config, payload}) => new Promise((resolve, reject) => {
              const worker = new Worker(config.runtimeBase + 'cft-worker.js', {type: 'module'});
              const timeout = setTimeout(() => {worker.terminate(); reject(Error('worker timeout'));}, 30000);
              worker.onerror = event => {clearTimeout(timeout);worker.terminate();reject(Error(event.message));};
              worker.onmessage = ({data}) => {
                if (data.type === 'result' || data.type === 'error') {
                  clearTimeout(timeout); worker.terminate(); resolve(data);
                }
              };
              worker.postMessage({id: 1, base: config.runtimeBase, labels: config.labels, payload});
            }), {config, payload});
            assert.equal(result.type, 'result', `${port}/${fixture}/${g}/${cache}`);
            assert.ok(result.svg.startsWith('<svg'));
            assert.ok(result.regions.length > 0);
            let maximum = null;
            if (g === 2 && fixture !== 'dense-six') {
              const native = JSON.parse(fs.readFileSync(`build/native-renderer/${pin}/${fixture}-${g}.json`, 'utf8')).regions
                .filter(region => region.kind !== 'label');
              const actual = result.regions.filter(region => region.kind !== 'label');
              assert.equal(actual.length, native.length);
              maximum = 0;
              for (let i = 0; i < native.length; i++) {
                assert.equal(actual[i].person_id, native[i].person_id);
                for (const key of ['x', 'y', 'width', 'height']) maximum = Math.max(maximum, Math.abs(actual[i][key] - native[i][key]));
              }
              assert.ok(maximum < 1e-6, 'Original person/child geometry preserved');
            }
            results.push({port, fixture, generations: g, cache, elapsed_ms: result.elapsed,
              regions: result.regions.length, maximum_glyph_difference: maximum, metrics: result.metrics});
          }
        }
      }
      console.log(port, 'Both reference inputs, 2/6 generations, dense fixture and cold/warm workers passed');
      await context.close();
    }
    fs.writeFileSync('build/issue37/fixture-results.json', JSON.stringify(results, null, 2));
  } finally {await browser.close();}
})().catch(error => {console.error(error);process.exitCode = 1;});
