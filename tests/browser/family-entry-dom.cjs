const {chromium} = require('playwright');
const assert = require('node:assert/strict');

const template = '<template id="cft-family-entry-template"><div id="cft-family-entry">'
  + '<a href="/index.php?route=/tree/example/cft/I2&amp;family=F2" data-cft-family-link>Contextual family tree</a>'
  + '</div></template>';
const heading = '<h2 class="wt-page-title">Family heading</h2>';
const members = '<div class="wt-page-content"><div class="wt-family-members">Original family</div></div>';

(async () => {
  const browser = await chromium.launch({channel: 'msedge', headless: true});
  try {
    const page = await browser.newPage();
    const run = () => page.addScriptTag({path: 'resources/js/family-page.js'});
    await page.setContent(heading + members + template);
    const before = await page.locator('.wt-family-members').evaluate(el => el.outerHTML);
    await run();
    assert.equal(await page.locator('[data-cft-family-link]').count(), 1);
    assert.equal(await page.locator('.wt-page-content > :first-child').getAttribute('id'), 'cft-family-entry');
    assert.equal(await page.locator('.wt-family-members').evaluate(el => el.outerHTML), before);
    assert.equal(await page.locator('.wt-page-title').textContent(), 'Family heading');
    await page.locator('body').evaluate((element, text) => element.insertAdjacentHTML('beforeend', text), template);
    await run();
    assert.equal(await page.locator('#cft-family-entry').count(), 1);
    assert.equal(await page.locator('template').count(), 0);
    for (const body of [heading, members, heading + members + members, heading + heading + members,
      '<h1>Error</h1><p class="alert alert-danger">Not available</p>']) {
      await page.setContent(body + template);
      const text = await page.locator('body').innerText();
      await run();
      assert.equal(await page.locator('[data-cft-family-link]').count(), 0);
      assert.equal(await page.locator('body').innerText(), text);
    }
    console.log('Family entry DOM: correct placement, unchanged content, duplicate protection and unsupported/error layouts passed');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
