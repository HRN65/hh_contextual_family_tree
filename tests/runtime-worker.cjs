// Lifecycle contract without Python downloads; real rendering is checked in browser/worker-reuse.cjs.
const {test} = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const source = fs.readFileSync('resources/js/cft-worker.js', 'utf8');
function fixture({failInitialization = false, failDraw = false, failWasm = false} = {}) {
  const messages = [], globals = new Map(), stats = {loads: 0, imports: 0, fetched: 0, active: 0, peak: 0};
  const py = {FS: {mkdirTree() {}, writeFile() {}}, globals,
    _module: {HEAP8: {buffer: new ArrayBuffer(16)}},
    async runPythonAsync(code) {
      if (!code.startsWith('json.dumps')) return;
      stats.active++; stats.peak = Math.max(stats.peak, stats.active);
      try {
        await new Promise(resolve => setImmediate(resolve));
        if (failDraw) { failDraw = false; throw Error('private trace'); }
        return JSON.stringify({svg: globals.get('_cft_payload'), regions: []});
      } finally { stats.active--; }
    }};
  const context = vm.createContext({URL, JSON, Number, WebAssembly: {async compile(bytes) {
    assert.deepEqual([...bytes], [0,97,115,109,1,0,0,0]);
    if (failWasm) { failWasm = false; throw Error('CSP blocks Wasm'); }
    return {};
  }}, performance: {now: () => 1, getEntriesByType: () => []},
    async loadPyodide() {
      stats.loads++;
      if (failInitialization) { failInitialization = false; throw Error('private trace'); }
      return py;
    },
    async fetch() { stats.fetched++; return {ok: true, text: async () => ''}; },
    self: {location: {origin: 'http://localhost'}, postMessage: value => messages.push(value)}});
  vm.runInContext(source, context, {importModuleDynamically: async specifier => {
    assert.equal(specifier, 'http://localhost/runtime/pyodide.mjs');
    stats.imports++;
    const module = new vm.SyntheticModule(['loadPyodide'], function () {
      this.setExport('loadPyodide', context.loadPyodide);
    }, {context});
    await module.link(() => {});
    await module.evaluate();
    return module;
  }});
  const send = id => context.self.onmessage({data: {id, base: 'http://localhost/runtime/',
    labels: {}, payload: {schema: 'cft-chart-data/1', value: id}}});
  return {send, stats, messages, globals, settle: () => vm.runInContext('queue', context)};
}
test('one initialization, serialized requests, matching IDs and no retained payload globals', async () => {
  const f = fixture();
  for (let id = 1; id <= 10; id++) f.send(id);
  await f.settle();
  assert.equal(f.stats.loads, 1); assert.equal(f.stats.imports, 1); assert.equal(f.stats.fetched, 6);
  assert.equal(f.stats.peak, 1); assert.equal(f.globals.size, 0);
  assert.deepEqual(f.messages.filter(m => m.type === 'result').map(m => m.id), [1,2,3,4,5,6,7,8,9,10]);
  for (const m of f.messages.filter(m => m.type === 'result')) assert.equal(JSON.parse(m.svg).value, m.id);
});
test('initialization rejection is forgotten for retry', async () => {
  const f = fixture({failInitialization: true});
  f.send(1); await f.settle(); f.send(2); await f.settle();
  assert.equal(f.stats.loads, 2);
  assert.deepEqual(f.messages.filter(m => ['error','result'].includes(m.type)).map(m => m.type), ['error','result']);
  const error = f.messages.find(m => m.type === 'error');
  assert.deepEqual(Object.keys(error), ['id','type','phase','name','detail']);
  assert.equal(error.phase, 'pyodide-load');
  assert.equal(error.name, 'Error');
});
test('drawing errors remove request globals and do not break queue', async () => {
  const f = fixture({failDraw: true});
  f.send(1); f.send(2); await f.settle();
  assert.equal(f.stats.loads, 1); assert.equal(f.globals.size, 0);
  assert.deepEqual(f.messages.filter(m => ['error','result'].includes(m.type)).map(m => m.type), ['error','result']);
  const error = f.messages.find(m => m.type === 'error');
  assert.equal(error.phase, 'python-draw');
  assert.equal(error.detail, '');
  assert.ok(!JSON.stringify(error).includes('private trace'));
});

test('blocked Wasm fails before loading Python and permits retry', async () => {
  const f = fixture({failWasm:true});
  f.send(1); await f.settle();
  assert.equal(f.stats.imports,0); assert.equal(f.stats.loads,0);
  assert.deepEqual(f.messages.filter(m=>m.type==='error').map(m=>m.id),[1]);
  f.send(2); await f.settle();
  assert.equal(f.stats.loads,1);
  assert.deepEqual(f.messages.filter(m=>m.type==='result').map(m=>m.id),[2]);
});
