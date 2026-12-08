// Both original renderer inputs, with deliberate UI-only masked/missing details and hostile text.
const {chromium} = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');

(async () => {
  const browser = await chromium.launch({channel: 'msedge', headless: true});
  try {
    for (const port of [18832, 18833]) {
      for (const fixture of ['sample-people', 'cft-test-people']) {
        const context = await browser.newContext({viewport: {width: 1440, height: 1100}});
        const page = await context.newPage();
        await page.goto(`http://127.0.0.1:${port}/index.php?route=/login`);
        await page.waitForLoadState('networkidle');
        await page.reload();
        await page.waitForLoadState('networkidle');
        const people = JSON.parse(fs.readFileSync(`tests/reference/fixtures/${fixture}.json`, 'utf8'));
        const persons = Object.fromEntries(Object.values(people.people).map(person => [person.id, {
          xref: person.id, name: '<img src=x onerror=alert(1)> & ' + person.name, interactive: true,
          url: `/index.php?route=/tree/cft-test/individual/${person.id}`, edit_url: null, root_url: null,
          families: [], events: [{label: '<b>Birth</b>', date: '1890',
            place: {label: '<Town>', full_name: 'Town, Country', url: 'javascript:alert(1)'}}],
        }]));
        const root = people.root.h;
        if (fixture === 'sample-people') persons[root].interactive = false;
        else delete persons[root];
        const payload = {schema: 'cft-chart-data/1', people_map: people,
          request: {xref: root, family: 'synthetic', generations: 2},
          renderer: {visible_generations: 3}, persons, families: {}};
        await page.route(url => (url.searchParams.get('route') || '').includes('/cft-data/'),
          route => route.fulfill({json: payload}));
        await page.goto(`http://127.0.0.1:${port}/index.php?route=/tree/cft-test/cft/I_MULTI&generations=2&family=F_MULTI1`);
        await page.waitForFunction(() => document.getElementById('cft-status')?.dataset.state === 'ready',
          null, {timeout: 35000});
        assert.equal(await page.locator(`.cft-hit[data-person="${root}"]`).count(), 0);
        const visible = page.locator('.cft-hit[tabindex="0"]').first();
        await visible.focus();
        await page.keyboard.press('Enter');
        const popup = page.locator('.cft-popover');
        await popup.waitFor();
        assert.ok((await popup.textContent()).includes('<img src=x onerror=alert(1)>'));
        assert.equal(await popup.locator('img,b,script').count(), 0);
        assert.equal(await popup.locator('a[href^="javascript:"]').count(), 0);
        assert.equal(await popup.locator('[data-cft-make-root]').count(), 0);
        // Only the visible person's page link; no synthesized edit/root permissions.
        assert.equal(await popup.locator('.cft-person-details a').count(), 1);
        await page.keyboard.press('Escape');
        await page.locator('[data-cft-view="in"]').click();
        await visible.focus();
        await page.keyboard.press('Enter');
        await popup.waitFor();
        assert.equal(await page.locator('.cft-hit-overlay .cft-hit').count() > 0, true);
        assert.equal(await page.locator('.cft-scene > svg:not(.cft-hit-overlay) .cft-hit').count(), 0);
        await context.close();
        console.log(port, fixture, 'actual renderer, masked/missing details, text/URL safety, keyboard and zoom passed');
      }
    }
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
