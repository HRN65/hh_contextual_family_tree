// A single real Pyodide worker: seven drawings, no option matrix or full core browser suite.
const {chromium}=require('playwright');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const http=require('node:http');
const path=require('node:path');
const esbuild=require('esbuild');
const root=path.resolve(__dirname,'../..');
const manifest=JSON.parse(fs.readFileSync(path.join(root,'resources/runtime/manifest.json')));
const document=JSON.parse(fs.readFileSync(path.join(root,'tests/reference/fixtures/sample-people.json')));
const validation=esbuild.buildSync({entryPoints:[path.join(root,'resources/js/svg-validation.js')],
 bundle:true,format:'iife',globalName:'Validator',write:false}).outputFiles[0].text;
(async()=>{
 const server=http.createServer((request,response)=>{
  const pathname=new URL(request.url,'http://localhost').pathname;
  if(pathname==='/'){response.end('<!doctype html><script src="/validate.js"></script>');return;}
  if(pathname==='/validate.js'){response.setHeader('Content-Type','application/javascript');response.end(validation);return;}
  const name=pathname.replace(/^\/runtime\//,'');
  if(!Object.hasOwn(manifest.files,name)){response.writeHead(404);response.end();return;}
  response.setHeader('Content-Type',manifest.files[name].mime);
  response.end(fs.readFileSync(path.join(root,'resources/runtime',name)));
 });
 await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve));
 let browser;
 try{
  browser=await chromium.launch({channel:process.env.CFT_BROWSER_CHANNEL||'msedge',headless:true});
  const page=await browser.newPage();
  await page.goto(`http://127.0.0.1:${server.address().port}/`);
  await page.evaluate(()=>{window.cftWorker=new Worker('/runtime/cft-worker.js',{type:'module'});});
  let id=0;
  const draw=async(options={},palette)=>{
   const result=await page.evaluate(({document,options,palette,id})=>new Promise((resolve,reject)=>{
    const timer=setTimeout(()=>reject(Error('Settings draw timeout')),30000);
    window.cftWorker.onerror=e=>{clearTimeout(timer);reject(Error(e.message));};
    window.cftWorker.onmessage=({data})=>{
     if(data.id!==id)return;
     if(data.type==='error'){clearTimeout(timer);reject(Error(data.message));}
     if(data.type==='result'){clearTimeout(timer);resolve(data);}
    };
    window.cftWorker.postMessage({id,base:location.origin+'/runtime/',labels:{},payload:{
     schema:'cft-chart-data/1',people_map:document,tree_name:'Synthetic settings check',
     renderer:{visible_generations:3,options,palette}}});
   }),{document,options,palette,id:++id});
   await page.evaluate(({result,ids})=>{
    Validator.validateSvg(result,new Set(ids));
    Validator.validateSvg({svg:result.legend_svg,regions:[]},new Set());
   },{result,ids:Object.keys(document.people)});
   return result;
  };
  const normalize=svg=>svg.replace(/c[0-9]+_/g,'generated');
  const baseline=await draw();
  for(const options of [{max_age:130},{show_dates:false},{font_factor:1.5},{multiple_marriages:false}]){
   const result=await draw(options);
   assert.ok(normalize(result.svg)!==normalize(baseline.svg),JSON.stringify(options)+' must change the chart');
  }
  const palette={male_color:'#123456',female_color:'#654321',other_color:'#abcdef',unknown_color:'#fedcba'};
  const colored=await draw({use_gramps_colors:true},palette);
  assert.ok(colored.svg.includes('rgb(18,52,86)'));
  assert.ok(colored.legend_svg.includes('rgb(171,205,239)'));
  const restored=await draw();
  assert.equal(normalize(restored.svg),normalize(baseline.svg),'Palette must not leak into later draws');
  console.log('Settings smoke passed: 7 drawings, four individual option changes, four-color palette and reset.');
 }finally{
  if(browser)await browser.close();
  await new Promise(resolve=>server.close(resolve));
 }
})().catch(error=>{console.error(error);process.exitCode=1;});
