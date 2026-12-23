// Real core themes/Bootstrap and production viewer; synthetic SVG, no Worker/Pyodide/server.
const {chromium} = require('playwright');
const esbuild = require('esbuild');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const folder = 'build/issue28';
fs.mkdirSync(folder, {recursive: true});
esbuild.buildSync({entryPoints: ['resources/js/viewer.js'], bundle: true, format: 'iife',
  globalName: 'CftViewer', outfile: `${folder}/viewer-test.js`});
const themes = ['clouds', 'colors', 'fab', 'minimal', 'webtrees', 'xenea'];
const markup = `<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1">
<div style="width:100%;max-width:1100px;margin:auto;padding:12px;box-sizing:border-box">
<section id="cft-viewer"><div class="btn-toolbar gap-2 mb-2">
<div class="btn-group"><button class="btn btn-outline-secondary" data-cft-view="out" disabled>−</button>
<button class="btn btn-outline-secondary" data-cft-view="in" disabled>+</button>
<button class="btn btn-outline-secondary" data-cft-view="fit" disabled>Fit to window</button></div>
<button class="btn btn-outline-secondary" data-cft-view="fullscreen" aria-pressed="false" disabled>Full screen</button>
<button class="btn btn-outline-secondary" id="cft-legend-toggle" aria-controls="cft-legend" disabled>Legend</button>
<div class="dropdown"><button class="btn btn-outline-secondary dropdown-toggle" id="cft-export-toggle"
 data-bs-toggle="dropdown" disabled>Export</button><div class="dropdown-menu p-3 cft-export-menu">
<label><input id="cft-export-legend" type="checkbox">Include legend</label>
<button class="dropdown-item" data-cft-export="svg">A deliberately long translated export label that must wrap</button>
</div></div></div><p id="cft-status" role="status" aria-live="polite"></p>
<div id="cft-stage"><div id="cft-chart" tabindex="0" role="group" aria-label="Contextual family tree"></div>
<aside id="cft-legend" hidden><div id="cft-legend-image"></div><p>Drawing conventions</p></aside></div>
<p id="cft-export-status" role="status" aria-live="polite"></p>
<button class="btn btn-outline-secondary" id="settings" data-bs-toggle="modal" data-bs-target="#settings-dialog">Preferences</button>
<div class="modal" id="settings-dialog" tabindex="-1" aria-labelledby="settings-title">
<div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h2 id="settings-title">Preferences</h2></div>
<div class="modal-body"><label for="example">Example</label><input id="example" class="form-control"></div>
<div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Close</button></div>
</div></div></div></section></div>`;
async function mount(page, core, theme, mode, width, dir = 'ltr') {
  await page.setViewportSize({width, height: 900});
  await page.setContent(markup);
  await page.evaluate(({theme, mode, dir}) => {
    document.documentElement.dataset.bsTheme = mode;
    document.documentElement.dir = dir;
    document.body.className = 'wt-theme-' + theme;
  }, {theme, mode, dir});
  for (const file of [`build/route-tests/${core}/public/css/vendor.min.css`,
    `build/route-tests/${core}/public/css/${theme}.min.css`, 'resources/css/chart.css']) {
    await page.addStyleTag({path: file});
  }
  await page.addScriptTag({path: `build/route-tests/${core}/public/js/vendor.min.js`});
  await page.addScriptTag({path: `${folder}/viewer-test.js`});
  await page.evaluate(() => {
    localStorage.removeItem('hh-cft-legend-open');
    const read = xml => new DOMParser().parseFromString(xml, 'image/svg+xml').documentElement;
    const svg = read('<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="600" viewBox="0 0 1200 600">'
      + '<rect x="50" y="50" width="180" height="90" fill="#c9e6ed"/>'
      + '<text x="60" y="80">Person One</text><rect x="900" y="50" width="180" height="90" fill="#ffa5a5"/></svg>');
    const legend = read('<svg xmlns="http://www.w3.org/2000/svg" width="500" height="300" viewBox="0 0 500 300">'
      + '<text x="10" y="30">Legend</text></svg>');
    const person = (xref, name) => ({xref, name, interactive: true,
      url: '/individual/' + xref, root_url: null, families: [],
      events: [{label: 'Birth', date: '1900', places: [{label: 'W'.repeat(160), full_name: 'Recorded place', url: null}]}]});
    window.cftView = CftViewer.mountViewer(svg, [
      {person_id: 'P1', kind: 'person', x: 50, y: 50, width: 180, height: 90},
      {person_id: 'P2', kind: 'person', x: 900, y: 50, width: 180, height: 90},
      {person_id: 'anonymous', kind: 'child', x: 300, y: 160, width: 8, height: 12},
    ], {persons: {P1: person('P1', 'Person One'), P2: person('P2', 'Person Two')}, families: {},
      request: {xref: 'P1', family: 'F1'}, people_map: {root: {h: 'P1'}}},
    {treeName: 'Fictional', interaction: {close: 'Close', person: 'View individual', place: 'Place'},
      tools: {title: 'CFT', lifespan: 'Lifespan', conventions: 'Conventions'}}, () => {}, false, legend);
  });
  await page.waitForFunction(() => Number(document.querySelector('.cft-scene')?.dataset.scale) > 0);
}
function contrast(a, b) {
  const luminance = value => {
    const rgb = value.match(/[\d.]+/g).slice(0, 3).map(Number).map(v => {
      v /= 255; return v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4;
    });
    return rgb[0] * 0.2126 + rgb[1] * 0.7152 + rgb[2] * 0.0722;
  };
  const values = [luminance(a), luminance(b)].sort((x, y) => y - x);
  return (values[0] + 0.05) / (values[1] + 0.05);
}
(async () => {
  const browser = await chromium.launch({channel: 'msedge', headless: true});
  const results = [];
  try {
    const context = await browser.newContext({reducedMotion: 'reduce'});
    // Block asset-network access; all code/styles used by this test are local.
    const page = await context.newPage();
    await page.route('**/*', route => route.fulfill({contentType: 'text/html', body: '<!doctype html>'}));
    await page.goto('http://cft.test/');
    for (const core of ['core22', 'core23']) for (const theme of themes) for (const mode of ['light', 'dark']) {
      await mount(page, core, theme, mode, 360);
      await page.locator('#cft-legend-toggle').click();
      const state = await page.evaluate(() => {
        const style = selector => getComputedStyle(document.querySelector(selector));
        const b = document.getElementById('cft-viewer').getBoundingClientRect();
        return {overflow: document.documentElement.scrollWidth > innerWidth,
          paper: style('#cft-chart').backgroundColor, foreground: style('#cft-viewer').color,
          background: style('#cft-viewer').backgroundColor,
          buttonText: style('[data-cft-view="in"]').color,
          buttonBackground: style('[data-cft-view="in"]').backgroundColor,
          legendFits: document.getElementById('cft-legend').getBoundingClientRect().right <= b.right + 1};
      });
      assert.equal(state.overflow, false, `${core}/${theme}/${mode}: horizontal overflow`);
      assert.equal(state.paper, 'rgb(255, 255, 255)');
      assert.equal(state.legendFits, true);
      assert.ok(contrast(state.foreground, state.background) >= 4.5, `${theme}/${mode}: body contrast`);
      const buttonBackground = state.buttonBackground === 'rgba(0, 0, 0, 0)'
        ? state.background : state.buttonBackground;
      assert.ok(contrast(state.buttonText, buttonBackground) >= 4.5, `${theme}/${mode}: button contrast ${JSON.stringify(state)}`);
      results.push({core, theme, mode, width: 360, ...state,
        buttonContrast: Number(contrast(state.buttonText, buttonBackground).toFixed(2)),
        bodyContrast: Number(contrast(state.foreground, state.background).toFixed(2))});
      await page.evaluate(() => window.cftView.dispose());
    }
    await mount(page, 'core23', 'webtrees', 'dark', 1100, 'rtl');
    // Keyboard focus must reveal an off-screen person after zooming, without losing the zoom.
    await page.locator('[data-cft-view="in"]').click({clickCount: 6});
    const second = page.locator('.cft-hit[data-person="P2"]');
    await page.locator('.cft-hit[data-person="P1"]').focus();
    await page.keyboard.press('Tab');
    assert.equal(await second.evaluate(el => el === document.activeElement), true);
    assert.equal(await page.locator('.cft-hit').count(), 2);
    const visible = await second.evaluate(rect => {
      const box = rect.getBoundingClientRect(), chart = document.getElementById('cft-chart').getBoundingClientRect();
      const style = getComputedStyle(rect);
      return {inside: box.left >= chart.left && box.right <= chart.right && box.top >= chart.top && box.bottom <= chart.bottom,
        stroke: style.stroke, vectorEffect: style.vectorEffect, strokeWidth: style.strokeWidth,
        screenStrokeWidth: parseFloat(style.strokeWidth) * Number(document.querySelector('.cft-scene').dataset.scale)};
    });
    assert.equal(visible.inside, true);
    assert.equal(visible.vectorEffect, 'non-scaling-stroke');
    assert.ok(Math.abs(visible.screenStrokeWidth - 3) < 0.01);
    assert.ok(contrast(visible.stroke, 'rgb(255, 255, 255)') >= 3);
    await page.screenshot({path: `${folder}/focus-rtl.png`});
    await page.keyboard.press('Enter');
    const popup = page.locator('.cft-popover');
    await popup.waitFor();
    assert.equal(await popup.getAttribute('role'), 'dialog');
    assert.equal(await popup.getAttribute('aria-modal'), 'false');
    assert.equal(await second.getAttribute('aria-expanded'), 'true');
    // The selection frame remains distinct from the paper, both person colors and the focus frame.
    const selected = await second.evaluate(rect => getComputedStyle(rect).stroke);
    for (const surface of ['rgb(255, 255, 255)', 'rgb(201, 230, 237)', 'rgb(255, 165, 165)']) {
      assert.ok(contrast(selected, surface) >= 3, `Selection contrast on ${surface}`);
    }
    assert.notEqual(selected, visible.stroke);
    assert.ok(await popup.evaluate(el => el.contains(document.activeElement)));
    assert.ok(await popup.evaluate(el => el.scrollWidth <= el.clientWidth + 2));
    await page.keyboard.press('Escape');
    assert.equal(await popup.count(), 0);
    assert.equal(await second.getAttribute('aria-expanded'), 'false');
    assert.equal(await second.evaluate(el => el === document.activeElement), true);
    await page.locator('#cft-export-toggle').click();
    const menu = await page.locator('.cft-export-menu').boundingBox();
    assert.ok(menu.x >= 0 && menu.x + menu.width <= 1101);
    // A constrained viewer in a wide window also wraps the legend at its own container width.
    await page.locator('#cft-legend-toggle').click();
    await page.evaluate(() => document.getElementById('cft-viewer').style.width = '350px');
    assert.ok(await page.locator('#cft-legend').evaluate(el => el.getBoundingClientRect().width <= 350));
    await page.locator('[data-cft-view="fit"]').click();
    const legendDirection = await page.locator('#cft-legend-image svg text').evaluate(el => ({
      direction: getComputedStyle(el).direction, left: el.getBBox().x}));
    assert.equal(legendDirection.direction, 'ltr');
    assert.ok(legendDirection.left >= 0);
    await page.screenshot({path: `${folder}/dark-rtl.png`});
    await page.locator('#settings').click();
    const modal = page.locator('#settings-dialog');
    await modal.waitFor({state: 'visible'});
    assert.equal(await modal.getAttribute('aria-modal'), 'true');
    assert.ok(await modal.evaluate(el => el.contains(document.activeElement)));
    const modalColors = await modal.locator('.modal-content').evaluate(el => ({
      foreground: getComputedStyle(el).color, background: getComputedStyle(el).backgroundColor}));
    assert.ok(contrast(modalColors.foreground, modalColors.background) >= 4.5);
    await page.keyboard.press('Escape');
    await modal.waitFor({state: 'hidden'});
    assert.equal(await page.locator('#settings').evaluate(el => el === document.activeElement), true);
    await page.evaluate(() => window.cftView.dispose());
    await context.close();
    const touch = await browser.newContext({hasTouch: true, isMobile: true, reducedMotion: 'reduce'});
    const mobile = await touch.newPage();
    await mobile.route('**/*', route => route.fulfill({contentType: 'text/html', body: '<!doctype html>'}));
    await mobile.goto('http://cft.test/');
    await mount(mobile, 'core23', 'webtrees', 'light', 360);
    const size = await mobile.locator('[data-cft-view="in"]').boundingBox();
    assert.ok(size.width >= 44 && size.height >= 44);
    const chart = await mobile.locator('#cft-chart').boundingBox();
    const cdp = await touch.newCDPSession(mobile);
    const point = {x: Math.round(chart.x + chart.width / 2), y: Math.round(chart.y + chart.height * 0.8), id: 1};
    const before = await mobile.locator('.cft-scene').getAttribute('data-x');
    await cdp.send('Input.dispatchTouchEvent', {type: 'touchStart', touchPoints: [point]});
    await cdp.send('Input.dispatchTouchEvent', {type: 'touchMove', touchPoints: [{...point, x: point.x + 40}]});
    await cdp.send('Input.dispatchTouchEvent', {type: 'touchEnd', touchPoints: []});
    assert.notEqual(await mobile.locator('.cft-scene').getAttribute('data-x'), before);
    const oldScale = Number(await mobile.locator('.cft-scene').getAttribute('data-scale'));
    await cdp.send('Input.dispatchTouchEvent', {type: 'touchStart', touchPoints: [
      {...point, x: point.x - 20}, {...point, id: 2, x: point.x + 20}]});
    await cdp.send('Input.dispatchTouchEvent', {type: 'touchMove', touchPoints: [
      {...point, x: point.x - 45}, {...point, id: 2, x: point.x + 45}]});
    await cdp.send('Input.dispatchTouchEvent', {type: 'touchEnd', touchPoints: []});
    assert.ok(Number(await mobile.locator('.cft-scene').getAttribute('data-scale')) > oldScale);
    await mobile.locator('[data-cft-view="fit"]').click();
    await mobile.screenshot({path: `${folder}/touch-light.png`});
    fs.writeFileSync(`${folder}/results.json`, JSON.stringify({themes: results, keyboard: visible,
      popupEscapeAndFocusReturn: true, modalThemeAndFocus: true, rtl: true, legendDirection, constrainedLegend: true,
      touchPan: true, touchPinch: true,
      touchButtons: size, renderer: 'synthetic SVG; no new Pyodide/server run'}, null, 2));
    await touch.close();
    console.log('Six standard themes on both cores in light/dark mode, keyboard/dialog/RTL and touch checks passed.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
