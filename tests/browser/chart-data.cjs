// Optional live endpoint test. Disposable synthetic sites only; Playwright + Edge required.
const {chromium} = require('playwright');
const fs = require('node:fs');
const assert = require('node:assert/strict');

(async () => {
  const browser = await chromium.launch({channel: 'msedge', headless: true});
  const measurements = [];
  try {
    for (const port of [18832, 18833]) {
      const context = await browser.newContext();
      const page = await context.newPage();
      const base = `http://127.0.0.1:${port}/index.php`;
      const url = (xref, query = '') => `${base}?route=/tree/cft-test/cft-data/${xref}${query}`;
      await page.goto(`${base}?route=/tree/cft-test`);
      let response = await context.request.get(url('I_MULTI', '&generations=6'));
      assert.equal(response.status(), 200, await response.text());
      assert.equal(response.headers()['cache-control'], 'private, no-store');
      let data = await response.json();
      assert.equal(data.schema, 'cft-chart-data/1');
      assert.equal(data.people_map.generations, 8);
      assert.equal(data.persons.I_MULTI.edit_url, null);
      const errors = [];
      for (const [xref, query] of [['I_CONF', ''], ['I_MISSING', ''], ['I_MULTI', '&family=F_SHARED']]) {
        response = await context.request.get(url(xref, query));
        assert.equal(response.status(), 404);
        errors.push(await response.text());
      }
      assert.equal(errors[0], errors[1]);
      assert.equal(errors[1], errors[2]);
      assert.equal((await context.request.get(url('I_MULTI', '&generations=7'))).status(), 400);
      assert.equal((await context.request.get(url('I_MULTI', '&xref=I_CONF'))).status(), 400);

      await page.goto(`${base}?route=/login`);
      await page.locator('[name=username]').fill('cft-admin');
      await page.locator('[name=password]').fill('Cft-Phase0-Local-Only!');
      await page.locator('form').filter({has: page.locator('[name=password]')})
        .locator('button[type=submit]').click();
      await page.waitForLoadState('networkidle');
      response = await context.request.get(url('I_CONF'));
      assert.equal(response.status(), 200, await response.text());
      response = await context.request.get(url('I_ROOT'));
      data = await response.json();
      assert.equal(data.people_map.selection.focus, 'I_ROOT');
      assert.ok(data.persons.I_ROOT);
      response = await context.request.get(url('I_ABT'));
      data = await response.json();
      assert.equal(data.request.family, null);
      assert.deepEqual(data.persons, {});

      for (const g of [2, 6]) {
        for (let sample = 0; sample < 3; sample++) {
          const started = performance.now();
          response = await context.request.get(url('I_MULTI', `&generations=${g}&family=F_MULTI2`));
          const body = await response.body();
          const elapsed = performance.now() - started;
          assert.equal(response.status(), 200, body.toString());
          data = JSON.parse(body.toString());
          assert.equal(data.request.family, 'F_MULTI2');
          assert.ok(data.persons.I_MULTI.edit_url);
          measurements.push({port, g, sample, elapsed_ms: elapsed, bytes: body.length,
            people: Object.keys(data.people_map.people).length});
        }
      }
      console.log(port, 'Live JSON route, privacy, validation, focus, no-root and detail actions passed.');
      await context.close();
    }
    fs.mkdirSync('build/issue10', {recursive: true});
    fs.writeFileSync('build/issue10/http-measurements.json', JSON.stringify(measurements, null, 2));
  } finally {
    await browser.close();
  }
})().catch(error => {console.error(error); process.exitCode = 1;});
