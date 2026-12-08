// Actual core routes, ModuleGlobal hook, standard themes and exact-family chart navigation.
const {chromium} = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');

(async () => {
  const browser = await chromium.launch({channel: 'msedge', headless: true});
  const results = [];
  fs.mkdirSync('build/issue19/screenshots', {recursive: true});
  try {
    for (const port of [18832, 18833]) {
      const context = await browser.newContext({viewport: {width: 1440, height: 1000}});
      const page = await context.newPage();
      const errors = [];
      page.on('pageerror', error => errors.push(error.message));
      const base = `http://127.0.0.1:${port}/index.php`;
      const family = id => `${base}?route=/tree/cft-test/family/${id}`;
      await page.goto(`${base}?route=/login`);
      await page.waitForLoadState('networkidle');
      await page.reload();
      await page.waitForLoadState('networkidle');
      await page.locator('[name=username]').fill('cft-admin');
      await page.locator('[name=password]').fill('Cft-Phase0-Local-Only!');
      await page.locator('form').filter({has: page.locator('[name=password]')}).locator('button[type=submit]').click();
      await page.waitForLoadState('networkidle');
      assert.ok((await context.request.post(`${base}?route=/language/de`,
        {headers: {'Accept-Encoding': 'identity'}})).ok());
      const themes = [];
      for (const theme of ['webtrees', 'clouds', 'colors', 'fab', 'minimal', 'xenea']) {
        const selected = await context.request.post(`${base}?route=/theme/${theme}`,
          {headers: {'Accept-Encoding': 'identity'}});
        assert.ok(selected.ok(), theme + ' selection');
        const response = await page.goto(family('F_MULTI2'));
        assert.equal(response.status(), 200);
        await page.locator('[data-cft-family-link]').waitFor();
        assert.equal(await page.locator('[data-cft-family-link]').count(), 1);
        assert.equal(await page.locator('[data-cft-family-link]').textContent(), 'Kontext-Familienbaum');
        assert.equal(await page.locator('[data-cft-family-link]').getAttribute('title'),
          'Diese Familie im Kontext-Familienbaum anzeigen');
        const url = new URL(await page.locator('[data-cft-family-link]').getAttribute('href'));
        assert.equal(url.searchParams.get('family'), 'F_MULTI2');
        assert.equal(url.searchParams.get('generations'), '2');
        assert.equal(await page.locator('.wt-page-content > :first-child').getAttribute('id'), 'cft-family-entry');
        assert.ok(await page.locator('.wt-family-members').isVisible());
        await page.emulateMedia({media: 'print'});
        assert.equal(await page.locator('#cft-family-entry').isHidden(), true);
        await page.emulateMedia({media: 'screen'});
        await page.screenshot({path: `build/issue19/screenshots/${port}-${theme}.png`, fullPage: true});
        await page.locator('[data-cft-family-link]').click();
        await page.waitForURL(url => (url.searchParams.get('route') || '').includes('/cft/'));
        const config = await page.locator('#cft-config').textContent().then(JSON.parse);
        assert.equal(new URL(config.dataUrl).searchParams.get('family'), 'F_MULTI2');
        const data = await (await context.request.get(config.dataUrl)).json();
        assert.equal(data.request.family, 'F_MULTI2');
        assert.equal(data.people_map.root.m, 'I_SPOUSE2');
        assert.equal(await page.locator('[data-cft-family-link]').count(), 0);
        themes.push(theme);
      }
      await context.request.post(`${base}?route=/theme/webtrees`, {headers: {'Accept-Encoding': 'identity'}});
      for (const route of ['/tree/cft-test/individual/I_MULTI', '/tree/cft-test',
        '/tree/cft-test/family/F_MISSING', '/tree/cft-test/family/F_FATHER_ONLY',
        '/tree/cft-test/family/F_MOTHER_ONLY', '/tree/cft-test/search-general']) {
        await page.goto(`${base}?route=${route}`);
        assert.equal(await page.locator('#cft-family-entry,#cft-family-entry-template').count(), 0, route);
        assert.equal(await page.locator('script[src*="family-page.js"]').count(), 0, route);
      }
      assert.deepEqual(errors, []);
      await context.close();
      const guest = await browser.newContext();
      const publicPage = await guest.newPage();
      await publicPage.goto(`${base}?route=/login`);
      await publicPage.waitForLoadState('networkidle');
      await publicPage.reload();
      await publicPage.waitForLoadState('networkidle');
      await publicPage.goto(family('F_MULTI2'));
      await publicPage.locator('[data-cft-family-link]').waitFor();
      for (const id of ['F_PRIVATE', 'F_MISSING', 'F_FATHER_ONLY']) {
        await publicPage.goto(family(id));
        assert.equal(await publicPage.locator('#cft-family-entry,#cft-family-entry-template').count(), 0, id);
      }
      await guest.close();
      results.push({port, themes, exactFamily: 'F_MULTI2', chartPartner: 'I_SPOUSE2',
        guestPrivacy: true, negativeRoutes: true, printHidden: true, errors});
      console.log(port, 'family button, six themes, exact family, guest privacy, other/error pages and print passed');
    }
    fs.writeFileSync('build/issue19/browser-results.json', JSON.stringify(results, null, 2));
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
