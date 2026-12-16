// Only fixed pinned local Python modules run here. Messages never supply executable source.
let initialization;
let runtimeBase;
let queue = Promise.resolve();

const diagnostic = (error, phase, source = '') => {
  const python = phase === 'python-init' || phase === 'python-draw';
  const type = python ? error?.type || error?.name : error?.name;
  const name = typeof type === 'string' && /^[A-Za-z][A-Za-z0-9_.]{0,79}$/.test(type) ? type : 'Error';
  const detail = python ? '' : [source, String(error?.message || '').slice(0, 1000)]
    .filter(Boolean).join('; ');
  return {phase, name, detail};
};

const initialize = (base, progress) => {
  if (initialization && runtimeBase !== base.href) throw new Error('invalid');
  if (!initialization) {
    runtimeBase = base.href;
    initialization = (async () => {
      let phase = 'wasm';
      let source = '';
      const step = value => { phase = value; progress('runtime', phase); };
      try {
        step('wasm');
        await WebAssembly.compile(new Uint8Array([0, 97, 115, 109, 1, 0, 0, 0]));
        step('pyodide-import');
        const {loadPyodide} = await import(base.href + 'pyodide.mjs');
        step('pyodide-load');
        const py = await loadPyodide({indexURL: base.href, packageBaseUrl: base.href,
          stdout: () => {}, stderr: () => {}});
        step('sources');
        py.FS.mkdirTree('/cft/gi/repository');
        py.FS.mkdirTree('/cft/cairo');
        py.FS.writeFile('/cft/gi/__init__.py', '');
        py.FS.writeFile('/cft/gi/repository/__init__.py', '');
        for (const name of ['cft_preprocessing.py', 'cft_cairo_renderer.py', 'adapter.py',
          'cairo/__init__.py', 'gi/repository/Pango.py', 'gi/repository/PangoCairo.py']) {
          source = `${name}; HTTP pending`;
          const response = await fetch(base.href + name, {credentials: 'same-origin'});
          source = `${name}; HTTP ${response.status}`;
          if (!response.ok) throw new Error('Runtime source request failed');
          py.FS.writeFile('/cft/' + name, await response.text());
        }
        step('python-init');
        await py.runPythonAsync("import sys,json;sys.path.insert(0,'/cft');from adapter import draw");
        return py;
      } catch (error) {
        // Never forward a Python message/traceback, even while importing the adapter.
        throw {cftDiagnostic: diagnostic(error, phase, phase === 'sources' ? source : '')};
      }
    })().catch(error => {
      initialization = null;
      runtimeBase = null;
      throw error;
    });
  }
  return initialization;
};

const render = async data => {
  const id = data.id;
  let phase = 'worker';
  try {
    const base = new URL(data.base);
    const checking = data.type === 'check';
    if (!Number.isSafeInteger(id) || base.origin !== self.location.origin
        || (!checking && data.payload?.schema !== 'cft-chart-data/1')) throw new Error('invalid');
    const progress = (value, stage) => { phase = stage; self.postMessage({id, type: 'progress', phase: value, stage}); };
    const began = performance.now();
    const py = await initialize(base, progress);
    if (checking) {
      self.postMessage({id, type: 'ready', phase: 'python-init'});
      return;
    }
    progress('drawing', 'python-draw');
    let result;
    try {
      py.globals.set('_cft_payload', JSON.stringify(data.payload));
      py.globals.set('_cft_labels', JSON.stringify(data.labels));
      result = JSON.parse(await py.runPythonAsync(
        'json.dumps(draw(json.loads(_cft_payload),json.loads(_cft_labels)))'));
    } finally {
      py.globals.delete('_cft_payload');
      py.globals.delete('_cft_labels');
    }
    self.postMessage({id, type: 'result', ...result, elapsed: performance.now() - began,
      metrics: {wasmHeap: py._module.HEAP8.buffer.byteLength,
        resources: performance.getEntriesByType('resource').map(entry => ({
          name: entry.name, encoded: entry.encodedBodySize, decoded: entry.decodedBodySize,
          transfer: entry.transferSize, duration: entry.duration,
        }))}});
  } catch (error) {
    self.postMessage({id, type: 'error', ...(error?.cftDiagnostic || diagnostic(error, phase))});
  }
};

// runPythonAsync must never overlap, including navigation during initialization.
self.onmessage = ({data}) => { queue = queue.then(() => render(data)); };
