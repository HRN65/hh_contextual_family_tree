// Person popover actions need no Python or running webtrees installation.
const {chromium} = require('playwright');
const esbuild = require('esbuild');
const assert = require('node:assert/strict');
(async () => {
  esbuild.buildSync({entryPoints: ['resources/js/person-popover.js'], bundle: true, format: 'iife',
    globalName: 'CftPerson', outfile: 'build/issue41/person-popover-test.js'});
  const browser = await chromium.launch({channel: 'msedge', headless: true});
  try {
    const page = await browser.newPage();
    await page.route('http://cft.test/**', route => route.fulfill({contentType: 'text/html', body: '<!doctype html><body></body>'}));
    await page.goto('http://cft.test/');
    await page.addScriptTag({path: 'build/issue41/person-popover-test.js'});
    const results = await page.evaluate(() => {
      const labels = {person: 'Person page', edit: 'Edit'};
      const url = '/index.php?route=/tree/synthetic/individual/I1';
      return [null, url, '/index.php?route=/tree/synthetic/edit-raw-record/I1', 'javascript:alert(1)'].map(edit_url => {
        const content = CftPerson.personContent({xref: 'I1', url, edit_url, events: [], families: []}, {}, labels, () => {});
        return {labels: [...content.querySelectorAll('a')].map(a => a.textContent),
          urls: [...content.querySelectorAll('a')].map(a => a.href)};
      });
    });
    for (const result of results) {
      assert.deepEqual(result.labels, ['Person page']);
      assert.deepEqual(result.urls, ['http://cft.test/index.php?route=/tree/synthetic/individual/I1']);
    }
    console.log('Person-page action is unique, with no raw editor or invented editing permission');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
