// Standalone real-Pyodide contract. Run tests/prepare-svg-contract.py first.
const {chromium} = require('playwright');
const esbuild = require('esbuild');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const http = require('node:http');
const crypto = require('node:crypto');
const path = require('node:path');
const root = path.resolve(__dirname, '../..');
const read = name => fs.readFileSync(path.join(root, name));
const contract = JSON.parse(read('tests/runtime/svg-contract.json'));
const manifest = JSON.parse(read('resources/runtime/manifest.json'));
const profiles = JSON.parse(read('build/svg-contract/profiles.json'));
const output = path.join(root, 'build/svg-contract');
let activeCase = 'startup';
const digest = value => crypto.createHash('sha256').update(value).digest('hex');

function assets() {
  assert.equal(manifest.cft_commit, contract.cft_commit);
  assert.equal(manifest.pyodide, contract.pyodide);
  const map = new Map();
  for (const [name, row] of Object.entries(manifest.files)) {
    const bytes = read('resources/runtime/' + name);
    assert.equal(digest(bytes), row.sha256, name);
    if (contract.original_files[name]) assert.equal(row.sha256, contract.original_files[name], name);
    map.set('/runtime/' + name, {bytes, type: row.mime});
  }
  for (const [name, hash] of Object.entries(contract.binding_files)) {
    const bytes = read('build/svg-contract/bindings/' + name);
    assert.equal(digest(bytes), hash, name);
    map.set('/runtime/' + name, {bytes, type: 'text/plain; charset=utf-8'});
  }
  for (const [url, file, type] of [
    ['/contract-worker.js', 'tests/browser/svg-contract-worker.js', 'application/javascript'],
    ['/contract-python.py', 'tests/runtime/svg-contract-python.py', 'text/plain; charset=utf-8'],
  ]) map.set(url, {bytes: url === '/contract-worker.js'
    ? Buffer.concat([read('resources/js/cft-worker.js'), Buffer.from('\n'), read(file)]) : read(file), type});
  const bundle = esbuild.buildSync({stdin: {contents: [
    "export * from './resources/js/svg-validation.js';",
    "export * from './resources/js/svg-ids.js';",
    "export * from './resources/js/export-document.js';",
  ].join('\n'), resolveDir: root}, bundle: true, format: 'iife', globalName: 'CftContract', write: false});
  map.set('/contract.js', {bytes: bundle.outputFiles[0].contents, type: 'application/javascript'});
  return map;
}
function densePeople() {
  const people = {};
  const date = year => ({year, month: 1, day: 1, end_year: null, qualifier: 'exact', sort_value: year * 365});
  for (let i = 1; i <= 510; i++) {
    const id = 'P' + i, spouse = 'P' + (i % 2 ? i + 1 : i - 1);
    const year = 1980 - Math.floor(Math.log2(i + 1) - 1) * 30;
    const father = 2 * i + 1 <= 510 ? 'P' + (2 * i + 1) : '';
    const mother = father ? 'P' + (2 * i + 2) : '';
    people[id] = {id, name: 'Synthetic Person ' + i, name_parts: ['Synthetic', 'Person ' + i, [['', 'Person ' + i, '']]],
      sex: i % 2 ? 'M' : 'F', alive: year > 1950 ? 'Y' : 'N', birth: date(year), death: year > 1950 ? null : date(year + 70),
      life_events: [], father, mother, biological_parent_pairs: father ? [[father, mother]] : [],
      has_biological_descendants: i > 2, marriages: [{spouse, status: 'M', date: date(year + 22), split: null}]};
  }
  return {schema: 'cft-people-map/1', people, root: {h: 'P1', m: 'P2'}, generations: 8, reference_year: 2026};
}
async function securityAndIds(page) {
  return page.evaluate(() => {
    const wrap = content => `<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100">${content}</svg>`;
    const good = wrap('<clipPath id="c1"><path d="M0,0L20,0L20,60Z" clip-rule="evenodd"/></clipPath>'
      + '<g clip-path="url(#c1)"><path d="M0,0L20,20Z" fill-rule="nonzero"/>'
      + '<text text-decoration="underline" xml:space="preserve">&lt;b&gt; &amp; "Stern*" العربية</text></g>');
    const parse = svg => CftContract.validateSvg({svg, regions: []}, new Set()).svg;
    const accepted = parse(good);
    const invalid = [wrap('<a href="javascript:alert(1)"><path/></a>'), wrap('<title>Title</title>'),
      wrap('<script>alert(1)</script>'), wrap('<foreignObject/>'), wrap('<image href="//example.invalid/a"/>'),
      wrap('<image href="https://example.invalid/a"/>'), wrap('<image href="/same-origin.png"/>'),
      wrap('<image href="data:image/png;base64,AAAA"/>'),
      wrap('<image xmlns:xlink="http://www.w3.org/1999/xlink" xlink:href="/same-origin.png"/>'),
      wrap('<a href="/same-origin"><path/></a>'), wrap('<path href="/same-origin"/>'),
      wrap('<text onclick="alert(1)">Test</text>'), wrap('<text unknown="value">Test</text>'),
      good.replace('fill-rule="nonzero"', 'fill-rule="inherit"'),
      good.replace('clip-rule="evenodd"', 'clip-rule="url(#c1)"'),
      good.replace('text-decoration="underline"', 'text-decoration="url(//example.invalid/a)"'),
      wrap('<rect fill-rule="evenodd"/>'), wrap('<path clip-rule="evenodd"/>'), wrap('<g text-decoration="underline"/>'),
      wrap('<g clip-path="url(#missing)"/>'), wrap('<path id="c1"/><g clip-path="url(#c1)"/>'),
      wrap('<clipPath id="c1"><g clip-path="url(#c1)"/></clipPath>'),
      wrap('<path id="duplicate"/><path id="duplicate"/>'), wrap('<path id=""/>'),
      wrap('<path xmlns:fill="urn:foreign" fill:fill="red"/>'),
      wrap('<g clip-path="url(//example.invalid/clip)"/>'),
      wrap('<text style="fill:url(//example.invalid/a)">X</text>'),
      wrap('<path fill="u\\72l(//example.invalid/a)"/>'),
      '<!DOCTYPE svg [<!ENTITY x SYSTEM "file:///etc/passwd">]>' + good,
      good.replace('<svg ', '<svg xmlns:xlink="http://www.w3.org/1999/xlink" '),
    ];
    for (const svg of invalid) {
      let failed = false; try { parse(svg); } catch { failed = true; }
      if (!failed) throw Error('Forbidden SVG accepted: ' + svg);
    }
    let regionRejected = false;
    try { CftContract.validateSvg({svg: good, regions: [{person_id: 'private', kind: 'person', x:0,y:0,width:1,height:1}]}, new Set()); }
    catch { regionRejected = true; }
    if (!regionRejected) throw Error('Unknown hit identifier accepted');
    const before = accepted.outerHTML;
    const copies = ['cft-chart-1', 'cft-legend-1', 'cft-chart-2', 'cft-legend-2']
      .map(prefix => CftContract.prefixSvgIds(accepted, prefix));
    const group = document.createElement('div'); group.append(...copies); document.body.append(group);
    const ids = [...group.querySelectorAll('[id]')].map(n => n.id);
    if (new Set(ids).size !== ids.length) throw Error('Duplicate screen IDs');
    for (const svg of copies) for (const node of svg.querySelectorAll('[clip-path]')) {
      const id = node.getAttribute('clip-path').slice(5,-1);
      if (document.getElementById(id) !== svg.querySelector('[id="' + id + '"]')) throw Error('Wrong screen clip');
    }
    const exported = CftContract.exportDocument(copies[0], copies[1], {request: {family:'test'}},
      {treeName:'Synthetic', tools:{title:'Test',lifespan:'',conventions:''}}, true, new Date(2026,11,11)).svg;
    const exportIds = [...exported.querySelectorAll('[id]')].map(n=>n.id);
    if (new Set(exportIds).size !== exportIds.length) throw Error('Duplicate export IDs');
    for (const node of exported.querySelectorAll('[clip-path]')) {
      const id = node.getAttribute('clip-path').slice(5,-1);
      if (!exportIds.includes(id)) throw Error('Undefined export clip');
    }
    if (before !== accepted.outerHTML) throw Error('Source SVG changed');
    group.remove();
    return {rejected: invalid.length + 1, scoped_svgs: copies.length, export_ids: exportIds.length};
  });
}
(async () => {
  const map = assets(), unexpected = [], external = [], errors = [];
  const server = http.createServer((request, response) => {
    // Deliberately no CSP in this isolated fixture: module loading must not rely
    // on a CSP-blocked importScripts probe. Real-core tests check the production CSP.
    const pathname = new URL(request.url, 'http://localhost').pathname;
    if (pathname === '/') { response.setHeader('Content-Type','text/html'); response.end('<!doctype html><body><script src="/contract.js"></script></body>'); return; }
    if (pathname === '/favicon.ico') { response.writeHead(204); response.end(); return; }
    const asset = map.get(pathname);
    if (!asset) { unexpected.push(pathname); response.writeHead(404); response.end(); return; }
    response.setHeader('Content-Type',asset.type); response.end(asset.bytes);
  });
  await new Promise(resolve => server.listen(0,'127.0.0.1',resolve));
  const origin = `http://127.0.0.1:${server.address().port}`;
  let browser;
  try {
    browser = await chromium.launch({headless:true, ...(process.env.CFT_BROWSER_CHANNEL ? {channel:process.env.CFT_BROWSER_CHANNEL} : {})});
    const context = await browser.newContext();
    await context.route('**/*', route => {
      if (new URL(route.request().url()).origin !== origin) { external.push(route.request().url()); return route.abort(); }
      return route.continue();
    });
    const page = await context.newPage();
    page.on('pageerror', error => errors.push(error.message));
    await page.goto(origin);
    const guard = await securityAndIds(page);
    const workerEvent = page.waitForEvent('worker');
    await page.evaluate(() => { window.worker = new Worker('/contract-worker.js', {type: 'module'}); });
    const worker = await workerEvent;
    let serial = 0;
    const request = data => page.evaluate(({data,id,base}) => new Promise((resolve,reject) => {
      const timeout=setTimeout(()=>reject(Error('SVG contract timeout')),30000);
      window.worker.onerror=e=>{clearTimeout(timeout);reject(Error(e.message));};
      window.worker.onmessage=({data})=>{
        if(data.id!==id || !['result','error','contract-error'].includes(data.type))return;
        clearTimeout(timeout);resolve(data);
      };
      window.worker.postMessage({...data,id,base,labels:{}});
    }), {data,id:++serial,base:origin+'/runtime/'});
    const tagSet = new Set(), attributeSet = new Set();
    const inventory = async (result, people) => {
      assert.equal(result.type,'result',JSON.stringify(result.message || 'Original renderer failed'));
      const found = await page.evaluate(({result,people}) => {
        const plot=CftContract.validateSvg(result,new Set(people)).svg;
        const legend=result.legend_svg ? CftContract.validateSvg({svg:result.legend_svg,regions:[]},new Set()).svg : null;
        const tags=new Set(),attributes=new Set();
        for(const root of [plot,legend].filter(Boolean)) for(const node of [root,...root.querySelectorAll('*')]){
          tags.add(node.localName);for(const a of node.attributes)attributes.add(a.name);
        }
        return {tags:[...tags],attributes:[...attributes],text:plot.textContent};
      }, {result,people});
      for(const tag of found.tags)tagSet.add(tag);
      for(const attr of found.attributes)attributeSet.add(attr);
      return found;
    };
    let rendered=0;
    const payload = (document,g) => ({schema:'cft-chart-data/1',people_map:{...document,generations:g+2},renderer:{visible_generations:g+1},tree_name:'SVG contract'});
    for(const fixture of ['sample-people','cft-test-people']){
      const document=JSON.parse(read(`tests/reference/fixtures/${fixture}.json`));
      for(const g of [2,6])for(const profile of profiles){
        activeCase=`${fixture}/${g}/${profile.name}`;
        const options={...profile.options};if(profile.name==='palette-1')options._scheme=1;
        const result=await request({payload:payload(document,g),options});
        await inventory(result,Object.keys(document.people));rendered++;
      }
    }
    for (const fixture of ['F_ORDER_FIRST', 'F_ORDER_SECOND', 'komplex']) {
      activeCase = 'source-order/' + fixture;
      const document = JSON.parse(read(`tests/runtime/fixtures/source-order/${fixture}.json`));
      const result = await request({payload: payload(document, 2), options: {name_length: 25, box_width_factor: 1.5}});
      await inventory(result, Object.keys(document.people));
      if (fixture === 'F_ORDER_FIRST') {
        const children = result.regions.filter(region => region.kind === 'child');
        assert.deepEqual(children.map(region => region.person_id),
          ['I_ORDER_OLDEST', 'I_ORDER_MIDDLE', 'I_ORDER_YOUNGEST']);
      }
      rendered++;
    }
    for(const profile of [profiles[0],profiles.find(p=>p.name==='all-max')]){
      activeCase='dense-six/'+profile.name;
      const document=densePeople();
      await inventory(await request({payload:payload(document,6),options:profile.options}),Object.keys(document.people));rendered++;
    }
    const hostile = JSON.parse(read('tests/reference/fixtures/sample-people.json'));
    const root=hostile.people[hostile.root.h];
    const child=Object.values(hostile.people).find(p=>p.father===hostile.root.h && p.mother===hostile.root.m);
    assert.ok(child,'Fixture child required');
    root.sex='O'; child.sex='O'; root.name='<b> & "Stern*" العربية';
    root.name_parts=['<b>','& "Stern*" العربية',[['','& "Stern*" العربية','']]];
    child.name='LONG '+ 'العربية'.repeat(160); child.name_parts=['LONG', 'العربية'.repeat(160),[['','العربية'.repeat(160),'']]];
    for(const font_factor of [0.5,2]){
      activeCase='hostile-text/'+font_factor;
      const result=await request({payload:payload(hostile,2),options:{font_factor,name_length:30,
        use_gramps_colors:font_factor===2,_scheme:1,
        annotation:'<b> & "Stern*" العربية / '+ 'Long'.repeat(100)}});
      assert.ok(result.svg.includes(font_factor===2 ? 'rgb(17,34,51)' : 'rgb(252,243,214)'),
        'Other sex uses its distinct paper/module color for real output');
      const found=await inventory(result,Object.keys(hostile.people));
      assert.ok(found.text.includes('<b>') && found.text.includes('&') && found.text.includes('*'));
      rendered++;
    }
    activeCase='anonymous-child';
    const anonymous=JSON.parse(read('tests/reference/fixtures/sample-people.json'));
    anonymous.people['private-synthetic']={id:'private-synthetic',name:'',name_parts:['','',[], ''],
      sex:'U',alive:'U',birth:null,death:null,life_events:[],marriages:[],private:true,
      father:anonymous.root.h,mother:anonymous.root.m,
      biological_parent_pairs:[[anonymous.root.h,anonymous.root.m]],has_biological_descendants:false};
    const masked=await request({payload:payload(anonymous,2),options:{}});
    await inventory(masked,Object.keys(anonymous.people));
    assert.ok(!masked.regions.some(r=>r.person_id==='private-synthetic'));
    const ordinary=structuredClone(anonymous);
    ordinary.people['private-synthetic'].private=false;
    const clickable=await request({payload:payload(ordinary,2),options:{}});
    assert.ok(clickable.regions.some(r=>r.person_id==='private-synthetic' && r.kind==='child'));
    // Masking removes interaction only; the original neutral glyph stays in the chart.
    const drawing=svg=>svg.replace(/c[0-9]+_/g,'generated');
    assert.equal(drawing(masked.svg),drawing(clickable.svg));
    rendered+=2;
    activeCase='unnamed-one-day-infants';
    const infants=JSON.parse(read('tests/runtime/fixtures/unnamed-infants.json'));
    const unnamed=await request({payload:payload(infants,2),options:{}});
    await inventory(unnamed,Object.keys(infants.people));
    for(const id of ['I52_SURNAME','I52_EMPTY','I52_ABSENT','I52_AGE','I52_DEATH_ONLY','I52_UNDATED']) {
      assert.ok(unnamed.regions.some(r=>r.person_id===id && r.kind==='child'));
      infants.people[id].name='Given Example';
      infants.people[id].name_parts=['Given','Example',[['','Example','']], ''];
    }
    const named=await request({payload:payload(infants,2),options:{}});
    assert.equal(drawing(unnamed.svg),drawing(named.svg),'Child names do not affect the visible infant glyphs');
    const withoutAge=structuredClone(infants);
    delete withoutAge.people.I52_AGE.death_age;
    const unclassified=await request({payload:payload(withoutAge,2),options:{}});
    assert.notEqual(drawing(named.svg),drawing(unclassified.svg),'Recorded age changes the unknown glyph to early death');
    assert.equal(unclassified.regions.filter(r=>r.kind==='child').length,6,
      'Death-only and undated-death children are drawn even without birth or age');
    rendered+=3;
    const familyRoles=[];
    for (const [hSex,mSex] of [['O','F'],['M','O'],['O','O'],['F','M']]) {
      activeCase=`family-roles/${hSex}/${mSex}`;
      const document=JSON.parse(read('tests/reference/fixtures/sample-people.json'));
      document.people[document.root.h].sex=hSex;
      document.people[document.root.m].sex=mSex;
      const child=Object.values(document.people).find(p=>p.father===document.root.h && p.mother===document.root.m);
      assert.ok(child);child.sex='O';
      const result=await request({payload:payload(document,2),options:{}});
      await inventory(result,Object.keys(document.people));
      const left=result.regions.find(r=>r.person_id===document.root.h && r.kind==='person');
      const right=result.regions.find(r=>r.person_id===document.root.m && r.kind==='person');
      assert.ok(left && right && left.x+left.width/2 < right.x+right.width/2,
        'Family HUSB/WIFE roles determine positions, not sex');
      assert.ok(result.regions.some(r=>r.person_id===child.id && r.kind==='child'));
      assert.ok(result.svg.includes('rgb(252,243,214)'));
      familyRoles.push({hSex,mSex,childSex:'O',left:left.person_id,right:right.person_id});
      rendered++;
    }
    // New source vocabulary requires review even if the generic guard could accept it.
    assert.deepEqual([...tagSet].sort(),contract.rendered_tags);
    assert.deepEqual([...attributeSet].sort(),contract.rendered_attributes);
    const direct=[];
    for(const probe of ['fill-rule','clip-rule','text-decoration','escaped-text','quoted-font','vertical-clip','horizontal-clip']){
      activeCase='probe/'+probe;
      const result=await request({probe});const found=await inventory(result,[]);
      if(probe==='escaped-text')assert.ok(found.text.includes('<b> & "Stern*"'));
      direct.push(probe);
    }
    const link=await request({probe:'link'});assert.equal(link.type,'result');
    const rejectedLink=await page.evaluate(svg=>{try{CftContract.validateSvg({svg,regions:[]},new Set());return false;}catch{return true;}},link.svg);
    assert.equal(rejectedLink,true);
    await worker.evaluate(() => self.contractGlobalsClean()).then(clean => assert.equal(clean, true));
    await page.evaluate(()=>window.worker.terminate());
    assert.deepEqual(external,[]);assert.deepEqual(unexpected,[]);assert.deepEqual(errors,[]);
    const report={worker_type:'module',csp:'none (explicit loader regression)',schema:contract.schema,cft_commit:contract.cft_commit,binding_commit:contract.binding_commit,
      browser:browser.version(),rendered_pairs:rendered,option_profiles:profiles.length,family_roles:familyRoles,direct_probes:direct,
      guards:guard,rendered_tags:contract.rendered_tags,rendered_attributes:contract.rendered_attributes,
      external_requests:external,unexpected_requests:unexpected};
    fs.writeFileSync(path.join(output,'result.json'),JSON.stringify(report,null,2));
    console.log(JSON.stringify(report,null,2));
  }finally{
    if(browser)await browser.close();
    await new Promise(resolve=>server.close(resolve));
  }
})().catch(error=>{console.error('SVG contract case:',activeCase);console.error(error);process.exitCode=1;});
