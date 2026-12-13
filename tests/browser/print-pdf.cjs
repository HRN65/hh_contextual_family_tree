// Actual production print DOM -> Chromium PDF; no server or Pyodide startup.
const {chromium} = require('playwright');
const esbuild = require('esbuild');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const folder = 'build/issue25';
fs.mkdirSync(folder, {recursive: true});
esbuild.buildSync({entryPoints: ['resources/js/export.js'], bundle: true, format: 'iife',
  globalName: 'CftDownloads', outfile: path.join(folder, 'print-test.js')});
(async () => {
  const results = [];
  for (const channel of ['msedge', 'chrome']) {
    const browser = await chromium.launch({channel, headless: true});
    try {
      const page = await browser.newPage();
      await page.setContent('<!doctype html><body><button id="cft-export-toggle"></button>'
        + '<p id="cft-export-status"></p><input type="checkbox" id="cft-export-legend" checked>'
        + '<button data-cft-export="print">Print</button></body>');
      await page.addScriptTag({path: path.join(folder, 'print-test.js')});
      const originalFile = process.env.CFT_PDF_ORIGINAL
        ? path.join('build/issue16-17', channel === 'msedge' ? '18832-legend.svg' : '18833-legend.svg') : null;
      const original = originalFile ? fs.readFileSync(originalFile, 'utf8') : null;
      await page.evaluate(original => {
        document.addEventListener('load', event => {
          if (event.target.matches?.('iframe.cft-print-frame')) {
            event.target.contentWindow.print = () => {
              window.cftPrinted = '<!doctype html>' + event.target.contentDocument.documentElement.outerHTML;
            };
          }
        }, true);
        window.bootstrap = {Dropdown: {getInstance: () => null}};
        const parser = new DOMParser();
        const documentFrom = xml => parser.parseFromString(xml, 'image/svg+xml');
        const source = original && documentFrom(original);
        const plot = source?.querySelector('[data-cft-export-part="plot"]') || documentFrom(
          '<svg xmlns="http://www.w3.org/2000/svg" width="900" height="500" viewBox="0 0 900 500">'
          + '<path d="M10 10H890V490H10Z" fill="#c9e6ed" stroke="#000"/>'
          + '<text x="20" y="35">Änne Beispiel</text><text x="680" y="35">Jürgen Mustermann</text>'
          + '<text x="20" y="480">UNTEN LINKS</text><text x="680" y="480">UNTEN RECHTS</text></svg>'
        ).documentElement;
        const legend = source?.querySelector('[data-cft-export-part="legend"]') || documentFrom(
          '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="500" viewBox="0 0 300 500">'
          + '<rect x="5" y="5" width="290" height="490" fill="#ffa5a5"/>'
          + '<text x="15" y="35">Legende: größer, jünger</text></svg>'
        ).documentElement;
        const config = {treeName: 'Fiktiver Prüfbaum – Großfamilie', tools: {title: 'Kontext-Familienbaum',
          lifespan: 'Lebensspannen und überlieferte Daten.', conventions: 'Zeichen der Originaldarstellung.',
          exporting: 'Working', exportError: 'Failed'}};
        window.cftExports = CftDownloads.attachExport(plot, legend, {request: {family: 'F_TEST'}}, config);
      }, original);
      await page.locator('[data-cft-export="print"]').click();
      await page.waitForFunction(() => Boolean(window.cftPrinted), null, {timeout: 5000});
      const markup = await page.evaluate(() => window.cftPrinted);
      const frame = page.frames().find(frame => frame !== page.mainFrame());
      assert.equal(await frame.locator('[data-cft-export-part="plot"]').count(), 1);
      assert.equal(await frame.locator('[data-cft-export-part="legend"]').count(), 1);
      assert.equal(await frame.locator('button,form,.cft-hit,.cft-popover').count(), 0);
      const printPage = await browser.newPage();
      // Print the exact serialized iframe document rather than a replacement SVG renderer.
      for (const format of ['A4 landscape', 'A5 landscape']) {
        await printPage.setContent(markup);
        if (format === 'A5 landscape') await printPage.addStyleTag({content: '@page {size:A5 landscape}'});
        await printPage.evaluate(() => document.fonts.ready);
        const file = `${channel}-${format.replace(' ', '-')}.pdf`;
        await printPage.pdf({path: path.join(folder, file), preferCSSPageSize: true,
          printBackground: true, displayHeaderFooter: false});
        results.push({channel, version: browser.version(), format, file,
          source: originalFile || 'synthetic',
          requiredText: original ? ['Rosa Focus', 'Legende']
            : ['Änne Beispiel', 'Jürgen Mustermann', 'UNTEN LINKS', 'UNTEN RECHTS', 'größer, jünger'],
          nativeDialog: 'not automated; exact print DOM printed headlessly'});
      }
      await page.evaluate(() => window.cftExports.dispose());
      assert.equal(await page.locator('iframe.cft-print-frame').count(), 0);
      await printPage.close();
    } finally { await browser.close(); }
  }
  fs.writeFileSync(path.join(folder, 'pdf-cases.json'), JSON.stringify(results, null, 2));
  console.log('Four real PDFs generated in Edge/Chrome from the production print document.');
})().catch(error => { console.error(error); process.exitCode = 1; });
