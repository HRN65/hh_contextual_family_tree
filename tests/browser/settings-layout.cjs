// Targeted geometry check with real core CSS, no Python runtime or genealogy server.
const {chromium} = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {spawnSync} = require('node:child_process');
const root = path.resolve(__dirname, '../..');

(async () => {
  const browser = await chromium.launch({channel: 'msedge', headless: true});
  try {
    for (const core of ['22', '23']) {
      const directory = process.env['CFT_CORE' + core] || path.join(root, 'build/route-tests/core' + core);
      const php = process.env.CFT_PHP_BINARY || (process.platform === 'win32' ? 'C:/Program Files/PHP/php.exe' : 'php');
      const result = spawnSync(php, ['-d', 'extension=pdo_sqlite', 'tests/support/settings-layout.php'],
        {cwd: root, env: {...process.env, CFT_CORE: directory}, encoding: 'utf8'});
      assert.equal(result.status, 0, result.stdout + result.stderr);
      const page = await browser.newPage();
      await page.route('http://cft.test/**', route => {
        const name = new URL(route.request().url()).pathname;
        const file = name === '/vendor.css' ? path.join(directory, 'public/css/vendor.min.css')
          : name === '/core.css' ? path.join(directory, 'public/css/webtrees.min.css')
          : name === '/module.css' ? path.join(root, 'resources/css/chart.css')
          : path.join(root, 'build/settings-layout-' + core + '.html');
        route.fulfill({contentType: name.endsWith('.css') ? 'text/css' : 'text/html', body: fs.readFileSync(file)});
      });
      await page.goto('http://cft.test/');
      for (const width of [1440, 480]) {
        await page.setViewportSize({width, height: 900});
        const geometry = await page.evaluate(() => {
          const modal = document.getElementById('cft-settings');
          modal.style.display = 'block';
          modal.classList.add('show');
          document.body.classList.add('modal-open');
          document.getElementById('cft-annotation-text').style.height = '240px';
          const note = document.querySelector('[data-cft-annotation-controls]');
          const profile = document.getElementById('cft-user-settings-form');
          const body = modal.querySelector('.modal-body');
          const footer = modal.querySelector('.modal-footer');
          const reset = modal.querySelector('[data-cft-settings-reset]');
          return {noteBottom: note.getBoundingClientRect().bottom, profileTop: profile.getBoundingClientRect().top,
            noteContentBottom: note.lastElementChild.getBoundingClientRect().bottom,
            bodies: modal.querySelectorAll('.modal-body').length, overflow: getComputedStyle(body).overflowY,
            bodyHeight: body.clientHeight, scrollHeight: body.scrollHeight, footerBottom: footer.getBoundingClientRect().bottom,
            resetForm: reset.form?.id, annotationFieldsInForm: !!document.querySelector('form [data-cft-annotation-key]'),
            viewport: innerHeight};
        });
        assert.equal(geometry.bodies, 1);
        assert.ok(geometry.profileTop >= geometry.noteBottom - 1, JSON.stringify(geometry));
        assert.ok(geometry.profileTop >= geometry.noteContentBottom - 1, JSON.stringify(geometry));
        assert.equal(geometry.overflow, 'auto');
        assert.ok(geometry.scrollHeight > geometry.bodyHeight);
        assert.ok(geometry.footerBottom <= geometry.viewport + 1);
        assert.equal(geometry.resetForm, 'cft-user-settings-form');
        assert.equal(geometry.annotationFieldsInForm, false);
      }
      await page.addScriptTag({path: path.join(root, 'resources/js/settings.js')});
      await page.evaluate(() => {
        window.bootstrap = {Modal: {getInstance: () => ({hide() {}})}};
        window.actions = [];
        document.addEventListener('submit', event => {
          event.preventDefault();
          const data = new FormData(event.target);
          window.actions.push({action: data.get('settings_action'),
            annotation: [...data.keys()].some(key => key.includes('annotation'))});
        });
      });
      await page.locator('[data-cft-settings-reset]').click();
      await page.locator('.modal-footer .btn-primary').click();
      assert.deepEqual(await page.evaluate(() => window.actions),
        [{action: 'reset', annotation: false}, {action: 'apply', annotation: false}]);
      await page.close();
    }
    console.log('Settings layout passed: both core styles, desktop/mobile, resized textarea, scrolling and footer forms.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
