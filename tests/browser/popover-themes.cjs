// Six small DOM cases: real JustLight/JustBlack CSS + core Bootstrap, no server or Pyodide.
const {chromium} = require('playwright');
const esbuild = require('esbuild');
const fs = require('node:fs');
const assert = require('node:assert/strict');
const folder = process.env.CFT_THEME_DIR || 'build/issue63';
const css = fs.readFileSync('resources/css/chart.css', 'utf8');
const bundle = esbuild.buildSync({entryPoints: ['resources/js/person-popover.js'], bundle: true,
  format: 'iife', globalName: 'CftPopup', write: false}).outputFiles[0].text;

(async () => {
  const browser = await chromium.launch({channel: 'msedge', headless: true});
  const results = [];
  try {
    for (const core of ['core22', 'core23']) {
      for (const theme of ['justlight', 'justblack', 'justblack-legacy']) {
        const palette = theme.replace('-legacy', '');
        const legacy = theme.endsWith('-legacy');
        const page = await browser.newPage({viewport: {width: 1000, height: 800}, reducedMotion: 'reduce'});
        await page.route('http://cft.test/**', route => route.fulfill({body: '<!doctype html>'}));
        await page.goto('http://cft.test/');
        // JustBlack selects a dark CSS palette without requiring data-bs-theme="dark".
        await page.setContent('<div id="cft-viewer"><div id="cft-chart"><svg width="600" height="500">'
          + '<rect id="anchor" x="250" y="200" width="100" height="50" tabindex="0"/></svg></div></div>');
        await page.evaluate(() => { document.documentElement.dir = 'ltr'; });
        await page.addStyleTag({path: `build/route-tests/${core}/public/css/vendor.min.css`});
        await page.addStyleTag({path: `${folder}/${palette}-2.4.0.min.css`});
        if (legacy) {
          await page.addStyleTag({content: ':root { --bs-body-bg: #fff; --bs-body-color: #ddd; }'
            + 'html[dir] body { background-color: #2e2e2e; color: #ddd; }'});
        }
        // Reproduce the original styling first, then change only the CFT popup color block.
        const original = css.replace(/\.cft-popover \{[\s\S]*?\n\}/,
          '.cft-popover { max-width: min(440px, calc(100vw - 24px)); overflow-wrap: anywhere; }');
        await page.addStyleTag({content: original});
        await page.addScriptTag({path: `build/route-tests/${core}/public/js/vendor.min.js`});
        await page.addScriptTag({content: bundle});
        await page.evaluate(() => {
          window.openPopup = () => CftPopup.showPerson(document.getElementById('anchor'), {
            name: 'Fictional person', url: '/individual/1', root_url: '/chart/1',
            events: [{label: 'Birth', date: '1900', places: [{label: 'Example place', url: '/place/1'}]}],
            notices: ['A parent–child link is challenged.'],
          }, {}, {person: 'View individual', close: 'Close', root: 'Make root'}, () => {});
          window.dialog = window.openPopup();
        });
        const measure = () => page.evaluate(() => {
          const popup = document.querySelector('.cft-popover');
          const color = (element, property) => getComputedStyle(element).getPropertyValue(property);
          const canvas = document.createElement('canvas').getContext('2d');
          const luminance = value => {
            canvas.clearRect(0, 0, 1, 1); canvas.fillStyle = value; canvas.fillRect(0, 0, 1, 1);
            return [...canvas.getImageData(0, 0, 1, 1).data].slice(0, 3).map(v => {
              v /= 255; return v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4;
            }).reduce((sum, v, i) => sum + v * [0.2126, 0.7152, 0.0722][i], 0);
          };
          const contrast = (fg, bg) => {
            const a = luminance(fg), b = luminance(bg);
            return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
          };
          const bg = color(popup, 'background-color');
          const header = popup.querySelector('.popover-header');
          const text = popup.querySelector('.popover-body');
          const title = header.querySelector('a');
          return {bg, pageBg: color(document.body, 'background-color'),
            text: color(text, 'color'), textRatio: contrast(color(text, 'color'), bg),
            headerRatio: contrast(color(header, 'color'), color(header, 'background-color')),
            titleRatio: contrast(color(title, 'color'), color(header, 'background-color')),
            linkRatio: contrast(color(text.querySelector('[data-cft-place]'), 'color'), bg),
            closeRatio: contrast(color(text.querySelector('[data-cft-close]'), 'color'), bg),
            arrowBg: color(popup, '--bs-popover-bg').trim(),
            chartBg: color(document.getElementById('cft-chart'), 'background-color')};
        });
        await page.evaluate(() => {
          document.querySelector('.cft-popover').style.removeProperty('--cft-popover-bg');
          document.querySelector('.cft-popover').style.removeProperty('--cft-popover-color');
        });
        const before = await measure();
        if (legacy) assert.ok(before.textRatio < 4.5, 'Reproduce the reported color mismatch.');
        await page.addStyleTag({content: css});
        await page.evaluate(() => { window.dialog.dispose(); window.dialog = window.openPopup(); });
        const after = await measure();

        for (const key of ['textRatio', 'headerRatio', 'titleRatio', 'linkRatio', 'closeRatio']) {
          assert.ok(after[key] >= 4.5, `${core}/${theme}/${key}: ${after[key]}`);
        }
        assert.equal(after.bg, after.pageBg);
        assert.equal(after.chartBg, 'rgb(255, 255, 255)');
        assert.equal(after.arrowBg, after.bg);
        results.push({core, theme, before, after});
        await page.evaluate(() => window.dialog.dispose());
        await page.close();
      }
    }
    fs.writeFileSync(`${folder}/popover-contrast.json`, JSON.stringify(results, null, 2) + '\n');
    console.log('PASS: six JustLight/JustBlack popup cases; text, header, links and close control >= 4.5:1.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exit(1); });
