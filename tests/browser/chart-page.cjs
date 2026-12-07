const {chromium} = require('playwright');
const fs = require('node:fs');
(async () => {
  const browser = await chromium.launch({channel: 'msedge', headless: true});
  try {
    for (const port of [18832, 18833]) {
      const page = await browser.newPage({viewport: {width: 1440, height: 1100}});
      await page.route('**/favicon.ico', route => route.abort());
      await page.goto(`http://127.0.0.1:${port}/index.php?route=/login`);
      await page.waitForLoadState('networkidle');
      await page.locator('[name=username]').fill('cft-admin');
      await page.locator('[name=password]').fill('Cft-Phase0-Local-Only!');
      await page.locator('form').filter({has: page.locator('[name=password]')}).locator('button[type=submit]').click();
      await page.waitForLoadState('networkidle');
      const response = await page.goto(`http://127.0.0.1:${port}/index.php?route=/tree/cft-test/cft/I_MULTI`);
      await page.waitForLoadState('networkidle');
      if (response.status() !== 200 || !page.url().includes('family=F_MULTI1')) throw new Error('Chart/canonical URL failed: '+page.url());
      if (!(await page.locator('#cft-xref').evaluate(el => Boolean(el.tomselect)))) throw new Error('Core autocomplete not initialized');
      const options = await page.locator('#cft-partner option').allTextContents();
      if (options.length < 3 || !options[0].includes('1920') || !options[1].includes('1926')) throw new Error('Partner order/year failed '+JSON.stringify(options));
      const years = options.map(text => text.match(/— (\d+)/)?.[1] ?? null);
      const firstUndated = years.indexOf(null);
      if (firstUndated >= 0 && years.slice(firstUndated).some(year => year !== null)) throw new Error('Undated partner must sort last');
      const toolbar = await page.locator('[role=toolbar] button').allTextContents();
      if (toolbar.length !== 7 || (await page.locator('[role=toolbar] button:not([disabled])').count()) !== 0) throw new Error('Unexpected toolbar functionality');
      await page.locator('#cft-generations').selectOption('6');
      await Promise.all([page.waitForURL(url => url.searchParams.get('generations') === '6'), page.locator('.wt-page-options button[type=submit]').click()]);
      await page.waitForLoadState('networkidle');
      await Promise.all([page.waitForURL(url => url.searchParams.get('family') === 'F_MULTI2'), page.locator('#cft-partner').selectOption('F_MULTI2')]);
      await page.waitForLoadState('networkidle');
      if (!page.url().includes('generations=6')) throw new Error('Partner switch lost generations');
      fs.mkdirSync('build/screenshots', {recursive:true});
      await page.screenshot({path:`build/screenshots/chart-page-${port}.png`,fullPage:true});
      await page.locator('#cft-xref').evaluate(el => { el.tomselect.clear(); el.tomselect.focus(); });
      await page.locator('.ts-dropdown input:visible').fill('About');
      await page.locator('.ts-dropdown .option[data-value="I_ABT"]').click();
      await Promise.all([page.waitForURL(url => (url.searchParams.get('route') ?? '').endsWith('/cft/I_ABT')),
        page.locator('.wt-page-options button[type=submit]').click()]);
      await page.waitForLoadState('networkidle');
      if (!(await page.locator('body').innerText()).includes('No accessible couple')) throw new Error('Missing no-root hint');
      if ((await page.getByRole('link',{name:'View individual',exact:true}).count()) !== 1) throw new Error('Missing person link');
      await page.goto(`http://127.0.0.1:${port}/index.php?route=/tree/cft-test/cft/I_ROOT`);
      await page.waitForLoadState('networkidle');
      if (!(await page.locator('.wt-chart-contextual-origin').innerText()).includes('Rosa')) throw new Error('Missing origin-family hint');
      console.log(port, 'Chart page, core autocomplete, partner switch, generations, toolbar scaffold, origin/no-root hints passed.');
      await page.close();
    }
  } finally {await browser.close();}
})().catch(error => {console.error(error);process.exitCode=1;});
