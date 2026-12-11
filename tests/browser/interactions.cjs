// Requires the explicitly marked local test renderer, never a production installation.
const {chromium} = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');

const ready = async page => {
  await page.waitForFunction(() => ['ready', 'invalid', 'runtimeError', 'network'].includes(
    document.getElementById('cft-status')?.dataset.state), null, {timeout: 35000});
  assert.equal(await page.locator('#cft-status').getAttribute('data-state'), 'ready');
};
const hit = (page, xref) => page.locator(`.cft-hit[data-person="${xref}"][tabindex="0"]`).first();
const scale = page => page.locator('.cft-scene').getAttribute('data-scale').then(Number);
async function login(page, port) {
  await page.goto(`http://127.0.0.1:${port}/index.php?route=/login`);
  await page.waitForLoadState('networkidle');
  await page.reload();
  await page.waitForLoadState('networkidle');
  if (await page.locator('[name=username]').count() === 0) {
    console.log('Login diagnostic', port, page.url(), await page.title(), (await page.locator('body').innerText()).slice(0, 400));
    throw new Error('Expected local test login form');
  }
  await page.locator('[name=username]').fill('cft-admin');
  await page.locator('[name=password]').fill('Cft-Phase0-Local-Only!');
  await page.locator('form').filter({has: page.locator('[name=password]')}).locator('button[type=submit]').click();
  await page.waitForLoadState('networkidle');
}
async function chart(page, port, xref = 'I_MULTI', family = 'F_MULTI1') {
  page.on('response', response => {
    if (response.status() >= 400 && response.url().includes('cft-runtime')) {
      console.log('Interaction runtime HTTP diagnostic', port, response.status(), response.url());
    }
  });
  await page.goto(`http://127.0.0.1:${port}/index.php?route=/tree/cft-test/cft/${xref}&generations=2&family=${family}`);
  try { await ready(page); } catch (error) {
    console.log('Interaction chart diagnostic', port, page.url(), await page.locator('#cft-status').textContent());
    throw error;
  }
}

(async () => {
  const browser = await chromium.launch({channel: 'msedge', headless: true});
  const results = [];
  try {
    for (const port of [18832, 18833]) {
      const context = await browser.newContext({viewport: {width: 1440, height: 1100}});
      const page = await context.newPage();
      const errors = [];
      page.on('pageerror', error => errors.push(error.message));
      await login(page, port);
      await chart(page, port);
      await page.evaluate(() => { window.cftNavigationToken = 'same-document'; });
      const original = await page.locator('.cft-scene > svg:not(.cft-hit-overlay)').evaluate(el => el.outerHTML);
      await hit(page, 'I_MULTI').click();
      await page.locator('.cft-popover [data-cft-make-root]').waitFor();
      assert.equal(await page.locator('.cft-popover [data-cft-root-family] option').count(),
        await page.locator('#cft-partner option').count());
      assert.ok(await page.locator('.cft-popover a').count() >= 3);
      await page.keyboard.press('Escape');
      assert.equal(await page.locator('.cft-popover').count(), 0);
      assert.equal(await hit(page, 'I_MULTI').evaluate(el => el === document.activeElement), true);
      await page.keyboard.press('Enter');
      await page.locator('.cft-popover [data-cft-close]').click();
      assert.equal(await page.locator('.cft-popover').count(), 0);

      const initialScale = await scale(page);
      await page.locator('[data-cft-view="in"]').click();
      assert.ok(Math.abs((await scale(page)) / initialScale - 1.25) < 1e-8);
      assert.equal(await page.locator('.cft-scene > svg:not(.cft-hit-overlay)').evaluate(el => el.outerHTML), original);
      await hit(page, 'I_MULTI').click();
      await page.locator('.cft-popover').waitFor();
      await page.locator('#cft-chart').click({position: {x: 4, y: 4}});
      assert.equal(await page.locator('.cft-popover').count(), 0);
      await page.locator('#cft-chart').focus();
      await page.keyboard.press('0');
      assert.ok(Math.abs((await scale(page)) - initialScale) < 1e-8);
      await page.keyboard.press('ArrowRight');
      const offset = await page.locator('.cft-scene').getAttribute('data-x').then(Number);
      await page.keyboard.press('+');
      assert.ok((await scale(page)) > initialScale);
      await page.keyboard.press('0');
      assert.notEqual(await page.locator('.cft-scene').getAttribute('data-x').then(Number), offset);
      const bounds = await page.locator('#cft-chart').boundingBox();
      await page.mouse.move(bounds.x + bounds.width / 2, bounds.y + bounds.height / 2);
      await page.mouse.wheel(0, -100);
      await page.waitForFunction(value => Number(document.querySelector('.cft-scene').dataset.scale) > value, initialScale);
      await page.locator('[data-cft-view="fit"]').click();
      await page.mouse.move(bounds.x + 5, bounds.y + 5);
      await page.mouse.down();
      await page.mouse.move(bounds.x + 55, bounds.y + 35, {steps: 3});
      await page.mouse.up();
      assert.notEqual(await page.locator('.cft-scene').getAttribute('data-x').then(Number), offset);
      await page.locator('[data-cft-view="fit"]').click();

      await hit(page, 'I_MULTI').focus();
      await page.keyboard.press('Shift+Enter');
      await page.locator('[data-cft-root-family]').selectOption('F_MULTI2');
      await page.locator('[data-cft-make-root]').click();
      await page.waitForURL(url => url.searchParams.get('family') === 'F_MULTI2');
      await ready(page);
      assert.equal(await page.evaluate(() => window.cftNavigationToken), 'same-document');
      assert.equal(await page.locator('#cft-partner').inputValue(), 'F_MULTI2');
      assert.equal(await page.locator('.cft-popover').count(), 0);
      await page.goBack();
      await page.waitForURL(url => url.searchParams.get('family') === 'F_MULTI1');
      await ready(page);
      assert.equal(await page.locator('#cft-partner').inputValue(), 'F_MULTI1');
      await hit(page, 'I_SPOUSE1').dblclick();
      await page.locator('[data-cft-root-family]').selectOption('F_MULTI1');
      await page.locator('[data-cft-make-root]').click();
      await page.waitForURL(url => url.searchParams.get('route').endsWith('/I_SPOUSE1'));
      await ready(page);
      assert.equal(await page.locator('.cft-popover').count(), 0);
      assert.equal(await page.evaluate(() => document.activeElement.dataset.person), 'I_SPOUSE1');
      await page.locator('#cft-generations').selectOption('3');
      await page.locator('.wt-page-options button[type=submit]').click();
      await page.waitForURL(url => url.searchParams.get('generations') === '3');
      await ready(page);
      assert.equal(await page.evaluate(() => window.cftNavigationToken), 'same-document');
      // The replaced person selector is a functioning core TomSelect, not dead markup.
      assert.ok(await page.locator('#cft-xref').evaluate(el => Boolean(el.tomselect)));
      await page.locator('[data-cft-view="fullscreen"]').click();
      assert.equal(await page.evaluate(() => document.fullscreenElement?.id), 'cft-viewer');
      await page.locator('[data-cft-view="fullscreen"]').click();
      assert.equal(await page.evaluate(() => document.fullscreenElement), null);
      await page.setViewportSize({width: 900, height: 900});
      await page.locator('[data-cft-view="fit"]').click();
      await hit(page, 'I_SPOUSE1').click();
      await page.locator('.cft-popover').waitFor();
      const popup = await page.locator('.cft-popover').boundingBox();
      assert.ok(popup.x >= 0 && popup.x + popup.width <= 901);
      fs.mkdirSync('build/issue38/screenshots', {recursive: true});
      await page.screenshot({path: `build/issue38/screenshots/interaction-${port}.png`, fullPage: true});
      assert.deepEqual(errors, []);
      results.push({port, mouse: true, keyboard: true, history: true, fullscreen: true, resize: true});
      await context.close();

      const touch = await browser.newContext({hasTouch: true, viewport: {width: 1000, height: 1000}});
      const mobile = await touch.newPage();
      await login(mobile, port);
      await chart(mobile, port, 'I_ROOT', 'F_ROOT');
      const child = mobile.locator('.cft-hit[data-kind="child"]').first();
      assert.ok(await child.count());
      await child.tap();
      await mobile.locator('.cft-popover').waitFor();
      await mobile.locator('[data-cft-close]').tap();
      const cd = await touch.newCDPSession(mobile);
      const box = await mobile.locator('#cft-chart').boundingBox();
      const points = distance => [{x: box.x + box.width / 2 - distance, y: box.y + box.height / 2},
        {x: box.x + box.width / 2 + distance, y: box.y + box.height / 2}];
      const before = await scale(mobile);
      await cd.send('Input.dispatchTouchEvent', {type: 'touchStart', touchPoints: points(50)});
      await cd.send('Input.dispatchTouchEvent', {type: 'touchMove', touchPoints: points(100)});
      await cd.send('Input.dispatchTouchEvent', {type: 'touchEnd', touchPoints: []});
      assert.ok((await scale(mobile)) > before * 1.5);
      await mobile.locator('[data-cft-view="fit"]').tap();
      results[results.length - 1].touch = true;
      await touch.close();
      console.log(port, 'popover, root/partner/history, keyboard, viewport, fullscreen and touch passed');
    }
    fs.writeFileSync('build/issue38/browser-results.json', JSON.stringify(results, null, 2));
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
