// Focused check: view-local controls and two drawings in one real Pyodide worker.
const {chromium} = require('playwright');
const esbuild = require('esbuild');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const http = require('node:http');
const path = require('node:path');
const root = path.resolve(__dirname, '../..');
const manifest = JSON.parse(fs.readFileSync(path.join(root, 'resources/runtime/manifest.json')));
const people = JSON.parse(fs.readFileSync(path.join(root, 'tests/reference/fixtures/sample-people.json')));
const bundle = esbuild.buildSync({stdin: {contents: [
  "export * from './resources/js/annotations.js';", "export * from './resources/js/svg-validation.js';",
  "export * from './resources/js/export-document.js';",
].join('\n'), resolveDir: root}, bundle: true, format: 'iife', globalName: 'AnnotationTest', write: false}).outputFiles[0].text;

(async () => {
  const server = http.createServer((request, response) => {
    const url = new URL(request.url, 'http://localhost');
    if (url.pathname === '/') { response.end('<!doctype html><script src="/test.js"></script>'); return; }
    if (url.pathname === '/test.js') { response.setHeader('Content-Type', 'application/javascript'); response.end(bundle); return; }
    const name = url.pathname.replace(/^\/runtime\//, '');
    if (!Object.hasOwn(manifest.files, name)) { response.writeHead(404); response.end(); return; }
    response.setHeader('Content-Type', manifest.files[name].mime);
    response.end(fs.readFileSync(path.join(root, 'resources/runtime', name)));
  });
  await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
  let browser;
  try {
    browser = await chromium.launch({channel: 'msedge', headless: true});
    const page = await browser.newPage();
    await page.goto(`http://127.0.0.1:${server.address().port}/`);
    const controls = await page.evaluate(() => {
      const defaults = AnnotationTest.annotationDefaults;
      document.body.innerHTML = '<div id="cft-settings"><fieldset data-cft-annotation-controls>'
        + Object.keys(defaults).map(key => `<input data-cft-annotation-key="${key}">`).join('')
        + '<button data-cft-annotation-action="apply">Apply</button>'
        + '<button data-cft-annotation-action="clear">Clear</button></fieldset>'
        + '<form data-cft-settings-form><input id="profile-draft" name="options[max_age]" value="95">'
        + '<button id="apply-profile" type="submit">Save settings</button></form></div>';
      let redraws = 0;
      let hides = 0;
      window.bootstrap = {Modal: {getInstance: () => ({hide: () => ++hides})}};
      const control = AnnotationTest.attachAnnotations(() => ++redraws);
      const modal = document.getElementById('cft-settings');
      modal.dispatchEvent(new Event('show.bs.modal', {bubbles: true}));
      modal.querySelector('[data-cft-annotation-key="annotation"]').value = 'A <b> & "Q"';
      modal.querySelector('[data-cft-annotation-key="annotation_anchor_x"]').value = '999';
      modal.querySelector('[data-cft-annotation-key="annotation_anchor_y"]').value = '20';
      modal.querySelector('[data-cft-annotation-action="apply"]').click();
      const applied = control.options();
      // Replaced controls during a root change must hydrate from memory, not browser storage.
      modal.querySelector('[data-cft-annotation-key="annotation"]').value = '';
      modal.dispatchEvent(new Event('show.bs.modal', {bubbles: true}));
      const restored = modal.querySelector('[data-cft-annotation-key="annotation"]').value;
      const restoredY = modal.querySelector('[data-cft-annotation-key="annotation_anchor_y"]').value;
      document.getElementById('profile-draft').value = '120';
      modal.querySelector('[data-cft-annotation-action="clear"]').click();
      const cleared = control.options();
      modal.querySelector('[data-cft-annotation-key="annotation"]').value = 'Whole dialog draft';
      modal.querySelector('[data-cft-annotation-key="annotation_anchor_y"]').value = '70';
      document.addEventListener('submit', event => event.preventDefault(), {once: true});
      document.getElementById('apply-profile').click();
      const appliedWithProfile = control.options();
      const submittedKeys = [...new FormData(modal.querySelector('form')).keys()];
      control.dispose();
      const bounded = AnnotationTest.annotationOptions({annotation: '😀'.repeat(2200), annotation_width: -5,
        annotation_font_factor: 'NaN', annotation_anchor_y: -1});
      return {applied, restored, restoredY, cleared, appliedWithProfile, submittedKeys, redraws, hides,
        profileDraft: document.getElementById('profile-draft').value,
        stored: localStorage.length + sessionStorage.length,
        bounded: {...bounded, annotation: [...bounded.annotation].length}};
    });
    assert.equal(controls.applied.annotation, 'A <b> & "Q"');
    assert.equal(controls.applied.annotation_anchor_x, 100);
    assert.equal(controls.restored, controls.applied.annotation);
    assert.equal(controls.cleared.annotation, '');
    assert.equal(controls.applied.annotation_anchor_y, 80);
    assert.equal(controls.restoredY, '20');
    assert.equal(controls.cleared.annotation_anchor_y, 80);
    assert.equal(controls.cleared.annotation_anchor_x, 100);
    assert.equal(controls.hides, 1, 'Clearing the annotation must not close the settings dialog');
    assert.equal(controls.profileDraft, '120');
    assert.equal(controls.appliedWithProfile.annotation, 'Whole dialog draft');
    assert.equal(controls.appliedWithProfile.annotation_anchor_y, 30);
    assert.deepEqual(controls.submittedKeys, ['options[max_age]']);
    assert.equal(controls.redraws, 2);
    assert.equal(controls.stored, 0);
    assert.equal(controls.bounded.annotation, 2000);
    assert.equal(controls.bounded.annotation_width, 10);
    assert.equal(controls.bounded.annotation_font_factor, 1);
    assert.equal(controls.bounded.annotation_anchor_y, 0);
    await page.evaluate(() => { window.worker = new Worker('/runtime/cft-worker.js', {type: 'module'}); });
    const positions = [];
    for (const [id, text, anchor] of [[1, 'A <b> & "Q"\nSecond line', controls.applied.annotation_anchor_y],
      [2, '', 80], [3, 'A <b> & "Q"\nSecond line', 20]]) {
      const result = await page.evaluate(({people, id, text, anchor}) => new Promise((resolve, reject) => {
        const timer = setTimeout(() => reject(Error('Annotation draw timed out')), 30000);
        window.worker.onerror = error => { clearTimeout(timer); reject(Error(error.message)); };
        window.worker.onmessage = ({data}) => {
          if (data.id !== id) return;
          if (data.type === 'error') { clearTimeout(timer); reject(Error(data.detail)); }
          if (data.type !== 'result') return;
          clearTimeout(timer);
          try {
            const chart = AnnotationTest.validateSvg(data, new Set(Object.keys(people.people))).svg;
            const legend = AnnotationTest.validateSvg({svg: data.legend_svg, regions: []}, new Set()).svg;
            const exported = AnnotationTest.exportDocument(chart, legend, {request: {family: 'F1'}},
              {treeName: 'Synthetic', tools: {title: 'Annotation test', lifespan: 'Lifespan', conventions: 'Conventions',
                dateRanges: 'BET 1800 AND 1810: birth >1800, death <1810, union 1805.'}}, true);
            chart.style.position = 'absolute'; chart.style.top = '0'; chart.style.left = '0';
            document.body.append(chart);
            const note = [...chart.querySelectorAll('text')].find(item => item.textContent === 'A <b> & "Q"');
            const noteY = note?.getBoundingClientRect().y ?? null;
            const chartText = chart.textContent;
            chart.remove();
            resolve({text: chartText, exportText: exported.svg.textContent, noteY,
              legend: legend.textContent,
              markup: chart.querySelectorAll('b,script,foreignObject').length});
          } catch (error) { reject(error); }
        };
        window.worker.postMessage({id, base: location.origin + '/runtime/', labels: {
          'Alive or died with no recorded descendants': 'Alive or died with no recorded biological descendants',
          'With partner but no recorded descendants': 'With partner but no recorded biological descendants',
          'With recorded descendants': 'With recorded biological descendants',
        }, payload: {
          schema: 'cft-chart-data/1', people_map: people,
          renderer: {visible_generations: 3, options: {annotation: text, annotation_anchor_x: 50,
            annotation_anchor_y: anchor, annotation_width: 40, annotation_font_factor: 1.2}}}});
      }), {people, id, text, anchor});
      assert.equal(result.markup, 0);
      assert.equal(result.text.includes('A <b> & "Q"'), id !== 2);
      assert.equal(result.exportText.includes('Second line'), id !== 2);
      if (id !== 2) positions.push(result.noteY);
      assert.match(result.legend, /biological descendants/);
      assert.doesNotMatch(result.legend, /\b[nimscga]: /);
      assert.match(result.exportText, /BET 1800 AND 1810/);
    }
    assert.ok(positions.every(Number.isFinite));
    assert.ok(positions[1] > positions[0] + 100, 'Increasing the top-based position must move the text downward');
    console.log('Annotation position, draft preservation, clear, escaping and export passed (3 drawings).');
  } finally {
    if (browser) await browser.close();
    await new Promise(resolve => server.close(resolve));
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
