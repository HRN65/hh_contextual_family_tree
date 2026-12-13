const {chromium} = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {execFileSync} = require('node:child_process');

// Only the freshly created, synthetic sites in build/2260-sites are changed.
function preference(core, value) {
  const directory = path.resolve('build/2260-sites', core);
  assert.ok(fs.existsSync(path.join(directory, '.cft-test-install')));
  return execFileSync('python', ['-c', `
import sqlite3,sys
with sqlite3.connect(sys.argv[1]) as db:
 row=db.execute("select setting_value from wt_gedcom_setting where gedcom_id=1 and setting_name='SHOW_PRIVATE_RELATIONSHIPS'").fetchone()
 print(row[0] if row else 'absent')
 if sys.argv[2]=='absent':
  db.execute("delete from wt_gedcom_setting where gedcom_id=1 and setting_name='SHOW_PRIVATE_RELATIONSHIPS'")
 else:
  db.execute("insert or replace into wt_gedcom_setting values (1,'SHOW_PRIVATE_RELATIONSHIPS',?)",(sys.argv[2],))
`, path.join(directory,'data/cft-phase0.sqlite'), value], {encoding:'utf8'}).trim();
}
(async () => {
  const browser = await chromium.launch({channel:'msedge',headless:true});
  const results=[];
  try {
    for (const [core,port] of [['core22',18832],['core23',18833]]) {
      const original=preference(core,'0');
      try {
        for (const setting of ['0','1']) {
          preference(core,setting);
          for (const role of ['guest','admin']) {
            const context=await browser.newContext();
            const page=await context.newPage();
            await page.addInitScript(() => document.addEventListener('cft:rendered', e => {
              window.cftResult=e.detail;
            },true));
            const base=`http://127.0.0.1:${port}/index.php?route=`;
            if(role==='admin') {
              await page.goto(base+'/login');await page.waitForLoadState('networkidle');
              await page.reload();await page.waitForLoadState('networkidle');
              await page.locator('[name=username]').fill('cft-admin');
              await page.locator('[name=password]').fill('Cft-Phase0-Local-Only!');
              await page.locator('form').filter({has:page.locator('[name=password]')})
                .locator('button[type=submit]').click();await page.waitForLoadState('networkidle');
            }
            const chart=async (xref,extra='') => {
              await page.goto(base+`/tree/cft-test/cft/${xref}&generations=2`+extra);
              await page.waitForFunction(()=>window.cftResult, null,{timeout:35000});
              return page.evaluate(()=>window.cftResult);
            };
            const data=await chart('I_PRIV_PARENT_M');
            const people=data.payload.people_map.people;
            const anonymous=Object.values(people).filter(p=>p.private);
            const expected=role==='guest' && setting==='1' ? 1:0;
            assert.equal(anonymous.length,expected,`${core}/${role}/${setting}`);
            assert.equal(Boolean(people.I_PRIVATE),role==='admin');
            for(const child of anonymous) {
              assert.ok(!data.regions.some(r=>r.person_id===child.id));
              assert.ok(!data.payload.persons[child.id]);
              assert.equal(child.name,'');assert.equal(child.sex,'U');assert.equal(child.birth,null);
            }
            if(role==='guest')assert.ok(!JSON.stringify(data.payload).includes('I_PRIVATE'));
            if(role==='admin' && setting==='1') {
              const named=await chart('I_ROOT');
              for(const person of Object.values(named.payload.people_map.people))assert.ok(!person.name.includes('*'));
              assert.equal(named.payload.people_map.people.I_FATHER.name_parts[3],'Karl');
              assert.ok((await page.locator('#cft-chart').textContent()).includes('Karl'));
              await chart('I_MULTI','&family=F_MULTI1');
              for(const family of ['F_ANUL_DATED','F_DIV_UNDATED']) {
                await page.evaluate(()=>{window.cftResult=null;});
                await page.locator('#cft-partner').selectOption(family);
                await page.locator('form').filter({has:page.locator('#cft-partner')})
                  .locator('button[type=submit]').click();
                await page.waitForFunction(()=>window.cftResult,null,{timeout:35000});
                assert.equal(await page.evaluate(()=>window.cftResult.payload.request.family),family);
                assert.ok((await page.locator('#cft-partner option:checked').textContent()).includes(' + '));
              }
              await page.goBack();
              await page.waitForFunction(()=>window.cftResult?.payload.request.family==='F_ANUL_DATED');
              await page.goForward();
              await page.waitForFunction(()=>window.cftResult?.payload.request.family==='F_DIV_UNDATED');
            }
            results.push({core,role,setting,anonymous:anonymous.length});
            console.log(core,role,setting,'passed');
            await context.close();
          }
        }
      } finally { preference(core,original); }
    }
  } finally { await browser.close(); }
  fs.mkdirSync('build/2260-results',{recursive:true});
  fs.writeFileSync('build/2260-results/reader-features.json',JSON.stringify(results,null,2));
  console.log(JSON.stringify(results,null,2));
})().catch(error=>{console.error(error);process.exitCode=1;});
