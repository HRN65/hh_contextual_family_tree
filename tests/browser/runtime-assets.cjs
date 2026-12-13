const http = require('node:http');
const fs = require('node:fs');
const zlib = require('node:zlib');
const crypto = require('node:crypto');
const assert = require('node:assert/strict');
const manifest = JSON.parse(fs.readFileSync('resources/runtime/manifest.json'));
const get = (url, headers) => new Promise((resolve, reject) => {
  http.get(url, {headers}, response => {
    const chunks = [];
    response.on('data', chunk => chunks.push(chunk));
    response.on('end', () => resolve({status:response.statusCode,headers:response.headers,body:Buffer.concat(chunks)}));
  }).on('error', reject);
});
(async () => {
  const results = [];
  for (const port of [18832,18833]) {
    let checked = 0;
    for (let round=0; round<3; round++) for (const name of ['adapter.py','pyodide.asm.wasm']) {
      for (const encoding of ['identity','gzip','br']) {
        const url = `http://127.0.0.1:${port}/index.php?route=%2Fcft-runtime&v=${manifest.version}&file=/${name}`;
        const response = await get(url, {'Accept-Encoding':encoding,'User-Agent':'CFT-local-test'});
        if (response.status>=500) {
          fs.mkdirSync('build/issue50',{recursive:true});
          fs.writeFileSync(`build/issue50/asset-error-${port}-${checked}.html`,response.body);
        }
        assert.equal(response.status,200,`${port}/${name}/${encoding}`);
        assert.equal(response.headers['content-encoding']||'identity',encoding);
        const raw = encoding==='br'?zlib.brotliDecompressSync(response.body)
          : encoding==='gzip'?zlib.gunzipSync(response.body):response.body;
        assert.equal(crypto.createHash('sha256').update(raw).digest('hex'),manifest.files[name].sha256);
        checked++;
      }
    }
    results.push({port,asset_requests:checked,errors:0});
    console.log(port,checked,'asset requests with verified identity/gzip/Brotli bytes passed');
  }
  fs.mkdirSync('build/issue50',{recursive:true});
  fs.writeFileSync('build/issue50/asset-series.json',JSON.stringify(results,null,2));
})().catch(error=>{console.error(error);process.exitCode=1;});
