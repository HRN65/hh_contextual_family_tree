// Production viewer with a synthetic SVG; needs no Python or running webtrees installation (#72).
const {chromium} = require('playwright');
const esbuild = require('esbuild');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const folder = 'build/issue72';
fs.mkdirSync(folder, {recursive: true});
esbuild.buildSync({entryPoints: ['resources/js/viewer.js'], bundle: true, format: 'iife',
  globalName: 'CftViewer', outfile: `${folder}/viewer-test.js`});
const selectedColor = 'rgb(15, 23, 42)';

(async () => {
  const browser = await chromium.launch({channel: process.env.CFT_BROWSER_CHANNEL || 'msedge', headless: true});
  try {
    const page = await browser.newPage({viewport: {width: 1000, height: 800}});
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.route('http://cft.test/**', route => route.fulfill({contentType: 'text/html', body: '<!doctype html>'}));
    await page.goto('http://cft.test/');
    await page.setContent(`<!doctype html><section id="cft-viewer"><button data-cft-view="in">+</button>
      <div id="cft-chart" tabindex="0" aria-label="Chart"></div></section><p id="cft-status"></p>`);
    await page.addStyleTag({path: 'resources/css/chart.css'});
    await page.addScriptTag({path: `${folder}/viewer-test.js`});
    await page.evaluate(() => {
      // Only the part of the Bootstrap API used by the module.
      window.bootstrap = {Popover: class {
        constructor(anchor, options) { this.anchor = anchor; this.options = options; }
        show() {
          this.popup = document.createElement('div');
          this.popup.id = 'test-popup';
          this.popup.className = 'popover cft-popover';
          this.popup.style.cssText = 'position:absolute;right:0;bottom:0';
          this.popup.append(this.options.title, this.options.content);
          this.options.container.append(this.popup);
          this.anchor.setAttribute('aria-describedby', this.popup.id);
        }
        update() {}
        dispose() { this.popup.remove(); }
      }};
      const svg = new DOMParser().parseFromString('<svg xmlns="http://www.w3.org/2000/svg" width="800" '
        + 'height="400" viewBox="0 0 800 400"><rect x="50" y="50" width="80" height="90"/></svg>', 'image/svg+xml').documentElement;
      const person = xref => ({xref, name: xref, interactive: true, url: null, root_url: null, families: [], events: []});
      const persons = Object.fromEntries(['TWICE', 'OTHER'].map(xref => [xref,
        {...person(xref), url: '/individual/' + xref, root_url: '/chart/' + xref}]));
      window.navigations = [];
      window.view = CftViewer.mountViewer(svg, [
        {person_id: 'TWICE', kind: 'person', x: 50, y: 50, width: 80, height: 90},
        {person_id: 'TWICE', kind: 'label', x: 55, y: 60, width: 70, height: 25},
        {person_id: 'TWICE', kind: 'person', x: 350, y: 50, width: 80, height: 90},
        {person_id: 'TWICE', kind: 'child', x: 200, y: 20, width: 8, height: 12},
        {person_id: 'OTHER', kind: 'person', x: 200, y: 200, width: 80, height: 90},
      ], {persons, families: {}, request: {xref: 'OTHER', family: 'F1'}, people_map: {root: {h: 'OTHER'}}},
      {compact: true, interaction: {close: 'Close', person: 'Person page', root: 'Make root'}},
      url => window.navigations.push(url), false,
      new DOMParser().parseFromString('<svg xmlns="http://www.w3.org/2000/svg"/>', 'image/svg+xml').documentElement);
    });
    const original = () => page.locator('.cft-scene > svg:not(.cft-hit-overlay)').evaluate(el => el.outerHTML);
    const before = await original();
    const twice = page.locator('.cft-hit[data-person="TWICE"]:not([data-kind="label"])');
    const label = page.locator('.cft-hit[data-kind="label"]');
    const other = page.locator('.cft-hit[data-person="OTHER"]');
    const selected = () => page.locator('.cft-hit.cft-selected').evaluateAll(items => items.map(item => item.dataset.person));
    const strokes = () => page.locator('.cft-hit:not([data-kind="label"])').evaluateAll(items => items.map(item => getComputedStyle(item).stroke));
    const all = ['TWICE', 'TWICE', 'TWICE'];
    const open = async item => {
      await item.click();
      // A single click waits for a possible double-click; an earlier popup stays open until then.
      await item.and(page.locator('[aria-expanded="true"]')).waitFor();
    };
    assert.deepEqual(await selected(), []);

    // The mouse has left the person and the focus is inside the popup: still highlighted.
    await open(twice.first());
    await page.mouse.move(5, 795);
    assert.equal(await page.evaluate(() => document.querySelector('.cft-popover').contains(document.activeElement)), true);
    assert.deepEqual(await selected(), all);
    assert.deepEqual((await strokes()).slice(0, 3), [selectedColor, selectedColor, selectedColor]);
    assert.notEqual((await strokes())[3], selectedColor);
    assert.equal(await original(), before);
    assert.equal(await twice.nth(1).getAttribute('aria-expanded'), 'false');

    // Choosing somebody else moves the highlight.
    await open(other);
    assert.deepEqual(await selected(), ['OTHER']);
    // The second occurrence works like the first; so does the child symbol.
    await open(twice.nth(1));
    assert.deepEqual(await selected(), all);
    await open(twice.nth(2));
    assert.deepEqual(await selected(), all);
    // A name label selects the person without drawing a second frame inside the box.
    await open(label);
    assert.deepEqual(await selected(), all);
    assert.equal(await label.evaluate(item => item.classList.contains('cft-selected')), false);
    await open(twice.nth(2));

    // Every way of closing the popup ends the highlight. The keyboard focus style is distinct.
    await page.keyboard.press('Escape');
    assert.deepEqual(await selected(), []);
    assert.notEqual((await strokes())[2], selectedColor);
    for (const close of [
      () => page.locator('[data-cft-close]').click(),
      () => page.locator('#cft-chart').click({position: {x: 5, y: 5}}),
      () => page.locator('[data-cft-view="in"]').click(),
      () => page.evaluate(() => document.getElementById('cft-chart').dispatchEvent(
        new KeyboardEvent('keydown', {key: 'ArrowRight', bubbles: true}))),
    ]) {
      await open(other);
      assert.deepEqual(await selected(), ['OTHER']);
      await close();
      assert.equal(await page.locator('.cft-popover').count(), 0);
      assert.deepEqual(await selected(), []);
    }
    await open(other);
    await other.dblclick();
    assert.deepEqual(await selected(), []);
    assert.equal((await page.evaluate(() => window.navigations)).length, 1);

    // Keyboard selection; disposing the viewer removes popup and highlight together.
    await twice.first().focus();
    await page.keyboard.press('Enter');
    assert.deepEqual(await selected(), all);
    await page.evaluate(() => window.view.dispose());
    assert.equal(await page.locator('.cft-popover, .cft-selected').count(), 0);
    assert.deepEqual(errors, []);
    console.log('Selected person, repeated occurrences, child symbol and every closing path passed');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
