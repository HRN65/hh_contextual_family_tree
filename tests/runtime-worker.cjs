// Lifecycle contract without Python downloads; real rendering is checked in browser/worker-reuse.cjs.
const {test} = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const source = fs.readFileSync('resources/js/cft-worker.js', 'utf8');
function fixture({failInitialization = false, failDraw = false} = {}) {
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
  const context = vm.createContext({URL, JSON, Number, performance: {now: () => 1, getEntriesByType: () => []},
    importScripts() { stats.imports++; },
    async loadPyodide() {
      stats.loads++;
      if (failInitialization) { failInitialization = false; throw Error('private trace'); }
      return py;
    },
    async fetch() { stats.fetched++; return {ok: true, text: async () => ''}; },
    self: {location: {origin: 'http://localhost'}, postMessage: value => messages.push(value)}});
  vm.runInContext(source, context);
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
  assert.deepEqual(Object.keys(f.messages.find(m => m.type === 'error')), ['id','type']);
});
test('drawing errors remove request globals and do not break queue', async () => {
  const f = fixture({failDraw: true});
  f.send(1); f.send(2); await f.settle();
  assert.equal(f.stats.loads, 1); assert.equal(f.globals.size, 0);
  assert.deepEqual(f.messages.filter(m => ['error','result'].includes(m.type)).map(m => m.type), ['error','result']);
});
