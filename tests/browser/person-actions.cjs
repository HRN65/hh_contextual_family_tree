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
    const focusResult = await page.evaluate(() => {
      const labels = {root: 'Make root', ownFamilyRoot: 'Use family with partner as root'};
      const person = {xref: 'I_FOCUS', root_url: '/chart/I_FOCUS', families: []};
      const payload = {people_map: {selection: {focus: 'I_FOCUS'}}};
      let target;
      const content = CftPerson.personContent(person, payload, labels, url => { target = url; });
      const button = content.querySelector('[data-cft-make-root]');
      button.click();
      const absent = CftPerson.personContent({...person, root_url: null}, payload, labels, () => {});
      return {text: button.textContent, target, absent: absent.querySelector('[data-cft-make-root]') === null};
    });
    assert.equal(focusResult.text, 'Use family with partner as root');
    assert.equal(focusResult.target, 'http://cft.test/chart/I_FOCUS');
    assert.equal(focusResult.absent, true);
    console.log('Person-page action is unique, with no raw editor or invented editing permission');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
