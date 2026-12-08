const {chromium} = require('playwright');
const esbuild = require('esbuild');
const assert = require('node:assert/strict');

(async () => {
  esbuild.buildSync({entryPoints: ['resources/js/export-document.js'], bundle: true, format: 'iife',
    globalName: 'CftExportDocument', outfile: 'build/issue16-17/export-document-test.js'});
  esbuild.buildSync({entryPoints: ['resources/js/export.js'], bundle: true, format: 'iife',
    globalName: 'CftDownloads', outfile: 'build/issue16-17/export-errors-test.js'});
  const browser = await chromium.launch({channel: 'msedge', headless: true});
  try {
    const page = await browser.newPage();
    await page.setContent('<!doctype html><html><body></body></html>');
    await page.addScriptTag({path: 'build/issue16-17/export-document-test.js'});
    const result = await page.evaluate(() => {
      const source = '<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="742" viewBox="0 0 1200 742">'
        + '<defs><clipPath id="clip1"><rect width="100" height="100"/></clipPath></defs>'
        + '<rect width="100" height="100" clip-path="url(#clip1)"/></svg>';
      const plot = new DOMParser().parseFromString(source, 'image/svg+xml').documentElement;
      const legend = plot.cloneNode(true);
      const before = plot.outerHTML;
      const config = {treeName: '<img src=x onerror=alert(1)> ' + 'W'.repeat(220) + ' 👨‍👩‍👧‍👦',
        tools: {title: 'Contextual family tree', lifespan: 'Lifespan.', conventions: 'Drawing conventions.'}};
      const payload = {request: {family: '../F:1?'}};
      const result = CftExportDocument.exportDocument(plot, legend, payload, config, true, new Date(2026, 11, 8));
      document.body.append(result.svg);
      const ids = [...result.svg.querySelectorAll('[id]')].map(node => node.id);
      const clips = [...result.svg.querySelectorAll('[clip-path]')].map(node => node.getAttribute('clip-path').slice(5, -1));
      const bounds = [...result.svg.children].filter(node => node.localName === 'text').map(node => {
        const box = node.getBBox(); return {x: box.x, right: box.x + box.width, bottom: box.y + box.height};
      });
      return {uniqueIds: new Set(ids).size === ids.length, clipsDefined: clips.every(id => ids.includes(id)),
        safe: result.svg.querySelectorAll('img,script,foreignObject').length === 0,
        escaped: new XMLSerializer().serializeToString(result.svg).includes('&lt;img'),
        emoji: result.svg.textContent.includes('👨‍👩‍👧‍👦'), unchanged: before === plot.outerHTML,
        width: result.width, height: result.height, bounds, name: result.name};
    });
    for (const key of ['uniqueIds', 'clipsDefined', 'safe', 'escaped', 'emoji', 'unchanged']) assert.equal(result[key], true, key);
    assert.ok(result.bounds.every(box => box.x >= 0 && box.right <= result.width && box.bottom <= result.height));
    assert.equal(result.name, 'cft-.._F_1_-2026-12-08');
    console.log('Export composition: unique clip IDs, long Unicode metadata, text safety, bounds and filename passed');
    await page.addScriptTag({path: 'build/issue16-17/export-errors-test.js'});
    const failure = await page.evaluate(async () => {
      document.body.innerHTML = '<button id="cft-export-toggle"></button><p id="cft-export-status"></p>'
        + '<input type="checkbox" id="cft-export-legend"><button data-cft-export="png" data-scale="4"></button>';
      const source = '<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="742"><text x="20" y="20">Safe</text></svg>';
      const plot = new DOMParser().parseFromString(source, 'image/svg+xml').documentElement;
      const active = new Set();
      const create = URL.createObjectURL.bind(URL), revoke = URL.revokeObjectURL.bind(URL);
      URL.createObjectURL = blob => { const url = create(blob); active.add(url); return url; };
      URL.revokeObjectURL = url => { active.delete(url); revoke(url); };
      window.bootstrap = {Dropdown: {getInstance: () => null}};
      const native = HTMLCanvasElement.prototype.toBlob;
      HTMLCanvasElement.prototype.toBlob = callback => callback(null);
      const config = {treeName: 'Synthetic', tools: {title: 'CFT', exporting: 'Working', exportError: 'Failed'}};
      const controls = CftDownloads.attachExport(plot, plot, {request: {family: 'F1'}}, config);
      const wait = () => new Promise(resolve => {
        const observer = new MutationObserver(() => {
          if (document.getElementById('cft-export-status').textContent === 'Failed') {observer.disconnect(); resolve();}
        });
        observer.observe(document.getElementById('cft-export-status'), {childList: true});
      });
      let done = wait();
      document.querySelector('[data-cft-export]').click();
      await done;
      const noUrlsAfterFailure = active.size === 0;
      document.getElementById('cft-export-status').textContent = '';
      plot.setAttribute('width', '10000'); plot.setAttribute('height', '10000');
      done = wait();
      document.querySelector('[data-cft-export]').click();
      await done;
      const bounded = active.size === 0 && !document.querySelector('[data-cft-export]').disabled;
      controls.dispose();
      HTMLCanvasElement.prototype.toBlob = native;
      return {noUrlsAfterFailure, bounded};
    });
    assert.deepEqual(failure, {noUrlsAfterFailure: true, bounded: true});
    console.log('PNG allocation bound and failed canvas encoding release object URLs and keep controls usable');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
