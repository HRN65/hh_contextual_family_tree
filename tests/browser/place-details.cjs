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
      const safe = {label: '<b>Old & Town</b>', full_name: 'Old Town, Country', url: '/place/1',
        origins: ['Recorded PLAC', 'Local _LOC at the event date'], validity: '1850-01-01 – 1850-12-31'};
      const blocked = {label: 'New Town', full_name: 'New Town, Country', url: 'javascript:alert(1)'};
      const render = event => CftPlaces.personContent({events: [{label: 'Birth', ...event}]}, {}, {}, () => {});
      const content = render({places: [safe, blocked], place: safe});
      const notices = CftPlaces.personContent({notices: ['Challenged <b>link</b>'], events: []}, {}, {}, () => {});
      const entries = [...content.querySelectorAll('[data-cft-place]')];
      return {notice: notices.querySelector('.alert-warning').textContent,
        noticeMarkup: notices.querySelectorAll('b').length, labels: entries.map(e => e.textContent), tags: entries.map(e => e.tagName),
        titles: entries.map(e => e.title), htmlTags: content.querySelectorAll('b').length,
        provenance: content.querySelector('small').textContent,
        legacy: render({place: safe}).querySelectorAll('[data-cft-place]').length};
    });
    assert.equal(result.notice, 'Challenged <b>link</b>');
    assert.equal(result.noticeMarkup, 0);
    assert.deepEqual(result.labels, ['<b>Old & Town</b>', 'New Town']);
    assert.deepEqual(result.tags, ['A', 'SPAN']);
    assert.deepEqual(result.titles, ['Old Town, Country', 'New Town, Country']);
    assert.equal(result.htmlTags, 0);
    assert.equal(result.legacy, 1);
    assert.match(result.provenance, /Recorded PLAC.*event date.*1850/);
    assert.ok(result.provenance.startsWith('(') && result.provenance.endsWith(')'));
    await page.evaluate(() => {
      document.body.innerHTML = '<div id="cft-viewer"><button id="anchor">Person</button></div>';
      window.bootstrap = {Popover: class {
        constructor(anchor, options) { this.content = options.content; }
        show() { document.getElementById('cft-viewer').append(this.content); }
        dispose() { this.content.remove(); }
        update() {}
      }};
      const person = {xref: 'I1', name: 'Test', places_url: '/gov',
        events: [{label: 'Birth', event_key: 'I1:e1', places: []}]};
      const labels = {govLoading: 'Loading GOV', govUnavailable: 'Unavailable', close: 'Close'};
      window.fetch = async (url, options) => {
        window.govOptions = {url, credentials: options.credentials, cache: options.cache};
        return {ok: true, json: async () => ({places: {'I1:e1': [{label: '<b>Public GOV</b>',
          origins: ['GOV today'], validity: '2026-12-18'}]}})};
      };
      window.cftPopup = CftPlaces.showPerson(document.getElementById('anchor'), person, {}, labels, () => {});
    });
    await page.waitForFunction(() => document.querySelector('[data-cft-place]')?.textContent === '<b>Public GOV</b>');
    assert.equal(await page.locator('.cft-person-details b').count(), 0);
    assert.match(await page.locator('.cft-person-details small').textContent(), /GOV today/);
    assert.deepEqual(await page.evaluate(() => window.govOptions),
      {url: 'http://cft.test/gov', credentials: 'same-origin', cache: 'no-store'});
    await page.evaluate(async () => {
      window.cftPopup.dispose();
      let resolve;
      window.fetch = (url, options) => {
        window.govSignal = options.signal;
        return new Promise(done => { resolve = done; });
      };
      const popup = CftPlaces.showPerson(document.getElementById('anchor'),
        {name: 'Test', places_url: '/gov', events: []}, {}, {}, () => {});
      popup.dispose();
      resolve({ok: true, json: async () => ({places: {}})});
    });
    assert.equal(await page.evaluate(() => window.govSignal.aborted), true);
    assert.equal(await page.locator('.cft-person-details').count(), 0);
    console.log('Multiple places, text escaping, local links and legacy payload passed.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
