// Actual administrator pages on two marked synthetic webtrees sites; no chart data or drawings.
const {chromium, firefox} = require('playwright');
const {spawn} = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const root = path.resolve(__dirname, '../..');
const folder = path.join(root, 'build/issue62');
fs.mkdirSync(folder, {recursive: true});

(async () => {
  const servers = [];
  const results = [];
  const php = process.env.CFT_PHP || 'C:/Program Files/PHP/php.exe';
  try {
    for (const [core, port] of [['core22', 18832], ['core23', 18833]]) {
      const directory = path.join(root, 'build/2260-sites', core);
      assert.ok(fs.existsSync(path.join(directory, '.cft-test-install')));
      const log = fs.openSync(path.join(folder, `${core}-server.log`), 'w');
      const server = spawn(php, ['-d', 'extension=php_pdo_sqlite.dll', '-d', 'extension=php_fileinfo.dll',
        '-S', `127.0.0.1:${port}`, '-t', directory], {cwd: root, windowsHide: true, stdio: ['ignore', log, log]});
      servers.push(server);
      for (let attempt = 0; ; ++attempt) {
        try { await fetch(`http://127.0.0.1:${port}/index.php?route=/login`); break; }
        catch (error) { if (attempt === 30) throw error; await new Promise(resolve => setTimeout(resolve, 100)); }
      }
    }
    for (const name of process.env.CFT_TEST_BROWSERS?.split(',') || ['chrome', 'firefox']) {
      const browser = name === 'chrome' ? await chromium.launch({channel: 'chrome', headless: true})
        : await firefox.launch({headless: true, ...(process.env.CFT_FIREFOX_EXECUTABLE
          ? {executablePath: process.env.CFT_FIREFOX_EXECUTABLE} : {})});
      try {
        for (const [core, port] of [['core22', 18832], ['core23', 18833]]) {
          const page = await browser.newPage();
          await page.goto(`http://127.0.0.1:${port}/index.php?route=/login`);
          await page.waitForLoadState('networkidle');
          await page.reload();
          await page.waitForLoadState('networkidle');
          await page.locator('[name=username]').fill('cft-admin');
          await page.locator('[name=password]').fill('Cft-Phase0-Local-Only!');
          await Promise.all([page.waitForNavigation(), page.locator('form').filter({has: page.locator('[name=password]')})
            .locator('button[type=submit]').click()]);
          await page.waitForLoadState('networkidle');
          const response = await page.goto(`http://127.0.0.1:${port}/index.php?route=/module/_hh_contextual_family_tree_/Admin`);
          assert.equal(response.status(), 200);
          const config = await page.locator('#cft-runtime-check-config').textContent();
          assert.ok(!config.includes('people_map') && !config.includes('dataUrl'));
          const requests = [];
          const errors = [];
          page.on('request', request => requests.push(request.url()));
          page.on('console', message => { if (message.type() === 'error') errors.push(message.text()); });
          await page.evaluate(() => {
            const Native = window.Worker;
            window.commands = [];
            window.Worker = function (...args) {
              const worker = new Native(...args);
              const post = worker.postMessage.bind(worker);
              worker.postMessage = value => { window.commands.push(value); post(value); };
              return worker;
            };
          });
          await page.locator('#cft-runtime-check').click();
          const ready = JSON.parse(config).messages.ready;
          await page.waitForFunction(text => document.getElementById('cft-runtime-check-status').textContent === text,
            ready, {timeout: 35000});
          const rows = await page.locator('#cft-runtime-check-rows tr').evaluateAll(rows =>
            rows.map(row => [...row.cells].map(cell => cell.textContent)));
          assert.deepEqual(rows.map(row => row[0]), ['cft-worker.js', 'pyodide.mjs', 'pyodide.asm.wasm', 'python_stdlib.zip']);
          for (const row of rows) { assert.equal(row[1], '200'); assert.ok(row[2]); assert.ok(Number(row[4]) > 0); }
          assert.match(rows[2][2], /application\/wasm/);
          const commands = await page.evaluate(() => window.commands);
          assert.equal(commands.length, 1);
          assert.deepEqual(Object.keys(commands[0]).sort(), ['base', 'id', 'type']);
          assert.equal(commands[0].type, 'check');
          assert.ok(!requests.some(url => url.includes('cft-data')));
          assert.equal(errors.filter(line => line.startsWith('[CFT]')).length, 0);
          results.push({core, browser: name, browserVersion: browser.version(), rows, noGenealogy: true});
          console.log(core, name, 'runtime self-test passed');
          await page.close();
        }
      } finally { await browser.close(); }
    }
    fs.writeFileSync(path.join(folder, 'self-test.json'), JSON.stringify(results, null, 2) + '\n');
  } finally { for (const server of servers) server.kill(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
