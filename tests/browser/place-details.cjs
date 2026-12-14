// A small DOM check only: no webtrees installation or Python runtime.
const {chromium} = require('playwright');
const esbuild = require('esbuild');
const assert = require('node:assert/strict');
(async () => {
  esbuild.buildSync({entryPoints: ['resources/js/person-popover.js'], bundle: true, format: 'iife',
    globalName: 'CftPlaces', outfile: 'build/place-popover-test.js'});
  const browser = await chromium.launch({channel: 'msedge', headless: true});
  try {
    const page = await browser.newPage();
    await page.route('http://cft.test/**', route => route.fulfill({contentType: 'text/html', body: '<!doctype html>'}));
    await page.goto('http://cft.test/');
    await page.addScriptTag({path: 'build/place-popover-test.js'});
    const result = await page.evaluate(() => {
      const safe = {label: '<b>Old & Town</b>', full_name: 'Old Town, Country', url: '/place/1'};
      const blocked = {label: 'New Town', full_name: 'New Town, Country', url: 'javascript:alert(1)'};
      const render = event => CftPlaces.personContent({events: [{label: 'Birth', ...event}]}, {}, {}, () => {});
      const content = render({places: [safe, blocked], place: safe});
      const notices = CftPlaces.personContent({notices: ['Challenged <b>link</b>'], events: []}, {}, {}, () => {});
      const entries = [...content.querySelectorAll('[data-cft-place]')];
      return {notice: notices.querySelector('.alert-warning').textContent,
        noticeMarkup: notices.querySelectorAll('b').length, labels: entries.map(e => e.textContent), tags: entries.map(e => e.tagName),
        titles: entries.map(e => e.title), htmlTags: content.querySelectorAll('b').length,
        legacy: render({place: safe}).querySelectorAll('[data-cft-place]').length};
    });
    assert.equal(result.notice, 'Challenged <b>link</b>');
    assert.equal(result.noticeMarkup, 0);
    assert.deepEqual(result.labels, ['<b>Old & Town</b>', 'New Town']);
    assert.deepEqual(result.tags, ['A', 'SPAN']);
    assert.deepEqual(result.titles, ['Old Town, Country', 'New Town, Country']);
    assert.equal(result.htmlTags, 0);
    assert.equal(result.legacy, 1);
    console.log('Multiple places, text escaping, local links and legacy payload passed.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
