// NODE_PATH=<Playwright modules> node tests/browser/runtime.cjs pending|rendered
// Rendered mode requires explicit test activation of the packaged GPL bindings in disposable sites.
const {chromium} = require('playwright');
const fs = require('node:fs');
const esbuild = require('esbuild');
const http = require('node:http');
const zlib = require('node:zlib');
const assert = require('node:assert/strict');
const mode = process.argv[2] || 'rendered';
const results = [];

const raw = (url, headers) => new Promise((resolve, reject) => {
  http.get(url, {headers}, response => {
    const chunks = [];
    response.on('data', chunk => chunks.push(chunk));
    response.on('end', () => resolve({status: response.statusCode, headers: response.headers,
      body: Buffer.concat(chunks)}));
  }).on('error', reject);
});

(async () => {
  const browser = await chromium.launch({channel: 'msedge', headless: true});
  try {
    const guard = await browser.newPage();
    const bundle = esbuild.buildSync({entryPoints: ['resources/js/svg-validation.js'], bundle: true,
      format: 'iife', globalName: 'CftValidation', write: false}).outputFiles[0].text;
    await guard.addScriptTag({content: bundle});
    const checked = await guard.evaluate(() => {
      const svg = '<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="742"><text>Safe &amp; text</text></svg>';
      const accepted = CftValidation.validateSvg({svg, regions: []}, new Set()).svg.textContent;
      const attacks = [svg.replace('<text>', '<script>'),
        svg.replace('<text>', '<text onclick="alert(1)">'),
        svg.replace('<text>', '<text style="fill:url(https://example.invalid/x)">'),
        svg.replace('<text>', '<foreignObject>'),
        '<!DOCTYPE svg [<!ENTITY x SYSTEM "file:///etc/passwd">]>' + svg,
        svg.replace('<text>', '<image href="https://example.invalid/a"/><text>'),
        svg.replace('<text>', '<image href="/same-origin.png"/><text>'),
        svg.replace('<text>', '<image href="data:image/png;base64,AAAA"/><text>'),
        svg.replace('<text>', '<image xmlns:xlink="http://www.w3.org/1999/xlink" xlink:href="/same-origin.png"/><text>'),
        svg.replace('<text>', '<path href="/same-origin"/><text>')];
      let blocked = 0;
      for (const input of attacks) {
        try { CftValidation.validateSvg({svg: input, regions: []}, new Set()); } catch { blocked++; }
      }
      try { CftValidation.validateSvg({svg, regions: [{person_id: 'hidden', kind: 'person', x: 0, y: 0, width: 1, height: 1}]}, new Set()); }
      catch { blocked++; }
      return {accepted, blocked};
    });
    assert.equal(checked.accepted, 'Safe & text');
    assert.equal(checked.blocked, 11);
    await guard.close();
    for (const port of [18832, 18833]) {
      const context = await browser.newContext({viewport: {width: 1440, height: 1000}});
      const page = await context.newPage();
      await page.goto(`http://127.0.0.1:${port}/index.php?route=/login`);
      await page.waitForLoadState('networkidle');
      // Establish the core session before submitting a form; parallel first-page assets can rotate it.
      await page.reload();
      await page.waitForLoadState('networkidle');
      await page.locator('[name=username]').fill('cft-admin');
      await page.locator('[name=password]').fill('Cft-Phase0-Local-Only!');
      await page.locator('form').filter({has: page.locator('[name=password]')})
        .locator('button[type=submit]').click();
      await page.waitForLoadState('networkidle');
      const cookies = (await context.cookies()).map(cookie => cookie.name + '=' + cookie.value).join('; ');
      const fetchRaw = (url, headers) => raw(url, {Cookie: cookies, 'User-Agent': 'CFT-local-test', ...headers});
      await page.addInitScript(() => document.addEventListener('cft:rendered', event => {
        window.cftResult = event.detail;
      }, true));
      const errors = [];
      page.on('pageerror', error => errors.push(error.message));
      page.on('response', response => {
        if (response.status() >= 400 && response.url().includes('cft-runtime')) {
          console.log('Runtime HTTP failure', response.status(), response.url());
        }
      });
      for (const lang of ['en-US', 'de']) {
        assert.ok((await context.request.post(`http://127.0.0.1:${port}/index.php?route=/language/${lang}`, {headers: {'Accept-Encoding': 'identity'}})).ok());
        const began = performance.now();
        await page.goto(`http://127.0.0.1:${port}/index.php?route=/tree/cft-test/cft/I_ROOT&generations=2`);
        const config = await page.locator('#cft-config').textContent().then(JSON.parse);
        assert.equal(config.hasRoot, true, `${port}/${lang}: accessible synthetic root required; sign-in may have failed`);
        assert.equal(config.rendererReady, mode === 'rendered');
        assert.equal(await page.locator('#cft-export-toggle').textContent(), 'Export');
        assert.equal(await page.locator('[data-cft-view="in"]').getAttribute('title'),
          lang === 'de' ? 'Hineinzoomen' : 'Zoom in');
        assert.equal(await page.locator('#cft-cancel').textContent(), lang === 'de' ? 'Abbrechen' : 'cancel');
        assert.equal(await page.locator('label[for=cft-generations]').textContent(), lang === 'de'
          ? 'Vorfahrengenerationen oberhalb der Wurzelfamilie' : 'Ancestor generations above the root family');
        assert.equal(new URL(config.runtimeBase).origin, `http://127.0.0.1:${port}`);
        if (mode === 'pending') {
          await page.waitForFunction(() => document.querySelector('#cft-status').dataset.state === 'unavailable');
          assert.equal(await page.locator('#cft-chart svg').count(), 0);
          assert.equal(config.messages.unavailable, lang === 'de'
            ? 'Das Diagramm ist in dieser Modulversion noch nicht verfügbar.'
            : 'The diagram is not yet available in this module version.');
        } else {
          await page.waitForFunction(() => ['ready', 'runtimeError', 'invalid', 'timeout', 'noRoot', 'network'].includes(
            document.querySelector('#cft-status').dataset.state), null, {timeout: 35000});
          assert.equal(await page.locator('#cft-status').getAttribute('data-state'), 'ready',
            `${port}/${lang}: ` + await page.locator('#cft-status').textContent());
          const result = await page.evaluate(() => ({...window.cftResult, payload: undefined,
            text: document.querySelector('#cft-chart').textContent}));
          assert.ok(result.regions.length >= 13);
          assert.ok(result.text.includes(lang === 'de' ? 'Kontext-Familienbaum für' : 'CFT for'));
          assert.ok(result.text.includes(lang === 'de' ? 'geb.' : 'b.'));
          results.push({port, lang, page_ms: performance.now() - began,
            elapsed_ms: result.elapsed, regions: result.regions, metrics: result.metrics});
          fs.mkdirSync('build/issue37/screenshots', {recursive: true});
          await page.screenshot({path: `build/issue37/screenshots/${port}-${lang}.png`, fullPage: true});
        }
        if (!process.env.CFT_TEST_VOCABULARY_ONLY) {
          // A raw HTTP client verifies the actual content codings, not auto-decoded bodies.
          let etag;
          for (const [encoding, header] of [['identity', 'gzip;q=0,br;q=0'], ['gzip', 'gzip'], ['br', 'br']]) {
            const response = await fetchRaw(config.runtimeBase + 'pyodide.asm.wasm', {'Accept-Encoding': header});
            if (response.status >= 500) {
              fs.mkdirSync('build/runtime-diagnostics', {recursive: true});
              fs.writeFileSync(`build/runtime-diagnostics/${port}-${lang}-${encoding}.html`, response.body);
            }
            assert.equal(response.status, 200);
            assert.equal(response.headers['content-type'], 'application/wasm');
            assert.equal(response.headers['content-encoding'] || 'identity', encoding);
            const decoded = encoding === 'br' ? zlib.brotliDecompressSync(response.body)
              : encoding === 'gzip' ? zlib.gunzipSync(response.body) : response.body;
            assert.equal(decoded.length, 9597892);
            etag = response.headers.etag;
          }
          assert.equal((await fetchRaw(config.runtimeBase + 'pyodide.asm.wasm', {'Accept-Encoding': 'br', 'If-None-Match': etag})).status, 304);
          assert.equal((await fetchRaw(config.runtimeBase + 'pyodide.mjs', {'Accept-Encoding': '*;q=0'})).status, 406);
        }
        if (mode === 'pending') {
          await page.goto(`http://127.0.0.1:${port}/index.php?route=/tree/cft-test/cft/I_MULTI&generations=2`);
          assert.equal(await page.locator('label[for="cft-partner"]').textContent(),
            lang === 'de' ? 'Partner/in' : 'Spouse');
        }
      }
      assert.deepEqual(errors, []);
      console.log(port, mode, process.env.CFT_TEST_VOCABULARY_ONLY ? 'UI vocabulary in DE/EN passed'
        : 'UI languages, runtime MIME/compression, cache and SVG validation passed');
      await context.close();
    }
    if (mode === 'rendered') fs.writeFileSync('build/issue37/live-results.json', JSON.stringify(results, null, 2));
  } finally { await browser.close(); }
})().catch(error => {console.error(error); process.exitCode = 1;});
