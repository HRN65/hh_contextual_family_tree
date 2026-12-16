// Targeted startup failures; mocked Pyodide except one real Python privacy check.
const {chromium} = require('playwright');
const esbuild = require('esbuild');
const fs = require('node:fs');
const http = require('node:http');
const assert = require('node:assert/strict');
const root = require('node:path').resolve(__dirname, '../..');
const worker = fs.readFileSync(`${root}/resources/js/cft-worker.js`);
const bundle = esbuild.buildSync({entryPoints: ['resources/js/cft.js'], bundle: true, write: false}).outputFiles[0].text;
const manifest = JSON.parse(fs.readFileSync(`${root}/resources/runtime/manifest.json`));
const secret = 'PRIVATE_SYNTHETIC_PERSON_62';
const payload = {schema: 'cft-chart-data/1', request: {family: 'F'},
  people_map: {schema: 'cft-people-map/1', people: {P: {name: secret}}}, renderer: {}};

(async () => {
  const server = http.createServer((request, response) => {
    const url = new URL(request.url, 'http://localhost');
    const match = url.pathname.match(/^\/case\/([a-z-]+)\/(.*)$/);
    if (url.pathname === '/cft.js') {
      response.setHeader('Content-Type', 'application/javascript'); response.end(bundle); return;
    }
    if (!match) { response.writeHead(404); response.end(); return; }
    const [, mode, resource] = match;
    if (resource === '') {
      const config = {compact: true, hasRoot: true, rendererReady: true,
        dataUrl: `/case/${mode}/data`, runtimeBase: `/case/${mode}/runtime/`,
        treeName: secret, labels: {}, messages: {data: 'Loading', runtime: 'Starting', drawing: 'Drawing',
          runtimeError: 'Runtime failed', timeout: 'Timed out', network: 'Network failed'}};
      response.setHeader('Content-Type', 'text/html');
      response.end('<!doctype html>' + ['cft-status', 'cft-load-controls', 'cft-cancel', 'cft-retry',
        'cft-viewer', 'cft-chart', 'cft-instructions'].map(id => `<div id="${id}"></div>`).join('')
        + `<script type="application/json" id="cft-config">${JSON.stringify(config)}</script><script src="/cft.js"></script>`);
      return;
    }
    if (resource === 'data') {
      response.setHeader('Content-Type', 'application/json'); response.end(JSON.stringify(payload)); return;
    }
    const name = resource.replace(/^runtime\//, '');
    if (name === 'cft-worker.js') {
      response.setHeader('Content-Type', mode === 'worker' ? 'text/plain' : 'application/javascript');
      if (mode === 'wasm') response.setHeader('Content-Security-Policy', "script-src 'self'");
      response.end(worker); return;
    }
    if (mode === 'real-python-draw' && Object.hasOwn(manifest.files, name)) {
      response.setHeader('Content-Type', manifest.files[name].mime);
      response.end(name === 'adapter.py'
        ? "def draw(payload, labels):\n    raise ValueError(payload['people_map']['people']['P']['name'])\n"
        : fs.readFileSync(`${root}/resources/runtime/${name}`));
      return;
    }
    if (name === 'pyodide.mjs') {
      response.setHeader('Content-Type', mode === 'pyodide-import' ? 'text/plain' : 'application/javascript');
      response.end(`export async function loadPyodide() {
        if ('${mode}' === 'pyodide-load') throw new TypeError('Synthetic loader failure');
        const values = new Map();
        return {FS:{mkdirTree(){},writeFile(){}}, globals:values,
          async runPythonAsync(source){
            if ('${mode}' === 'python-init' || (source.startsWith('json.dumps') && '${mode}' === 'python-draw')) {
              const error = new Error('${secret}: private Python traceback');
              error.name='PythonError'; error.type=source.startsWith('json.dumps')?'ValueError':'ImportError';
              throw error;
            }
          }};
      }`); return;
    }
    if (name.endsWith('.py')) {
      response.writeHead(mode === 'sources' && name === 'adapter.py' ? 404 : 200,
        {'Content-Type': 'text/plain'}); response.end(''); return;
    }
    response.writeHead(404); response.end();
  });
  await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
  const browser = await chromium.launch({channel: 'chrome', headless: true});
  try {
    for (const mode of ['worker', 'wasm', 'pyodide-import', 'pyodide-load', 'sources',
      'python-init', 'python-draw', 'real-python-draw']) {
      const page = await browser.newPage();
      const logs = [];
      page.on('console', entry => logs.push(entry.text()));
      await page.addInitScript(() => {
        const Native = window.Worker;
        window.wire = [];
        window.Worker = function (...args) {
          const worker = new Native(...args);
          worker.addEventListener('message', event => { if (event.data.type === 'error') window.wire.push(event.data); });
          return worker;
        };
      });
      await page.goto(`http://127.0.0.1:${server.address().port}/case/${mode}/`);
      await page.waitForFunction(() => document.getElementById('cft-status')?.dataset.state === 'runtimeError',
        null, {timeout: 35000});
      const phase = mode === 'real-python-draw' ? 'python-draw' : mode;
      assert.match(await page.locator('#cft-status').textContent(), new RegExp(`\\[${phase}\\]`));
      assert.equal(logs.filter(line => line.startsWith('[CFT]')).length, 1, mode);
      assert.ok(logs.some(line => line.startsWith(`[CFT] ${phase} `)), mode);
      assert.ok(!logs.join('\n').includes(secret), mode);
      assert.ok(!(await page.locator('body').textContent()).includes('private Python traceback'), mode);
      assert.ok(!(await page.locator('body').innerText()).includes(secret), mode);
      const errors = await page.evaluate(() => window.wire);
      assert.ok(!JSON.stringify(errors).includes(secret), mode);
      if (phase.startsWith('python-')) {
        assert.equal(errors[0].detail, '');
        assert.equal(errors[0].name, phase === 'python-init' ? 'ImportError' : 'ValueError');
      }
      if (mode === 'sources') assert.match(errors[0].detail, /adapter\.py; HTTP 404/);
      console.log(mode, 'passed');
      await page.close();
    }
  } finally { await browser.close(); await new Promise(resolve => server.close(resolve)); }
})().catch(error => { console.error(error); process.exitCode = 1; });
