// Only fixed pinned local Python modules run here. Messages never supply executable source.
let initialization;
let runtimeBase;
let queue = Promise.resolve();

const initialize = base => {
  if (initialization && runtimeBase !== base.href) throw new Error('invalid');
  if (!initialization) {
    runtimeBase = base.href;
    initialization = (async () => {
      // Fail promptly when Wasm is unavailable or forbidden by the worker CSP.
      // The fixed empty module contains no data or executable payload from a request.
      await WebAssembly.compile(new Uint8Array([0, 97, 115, 109, 1, 0, 0, 0]));
      const {loadPyodide} = await import(base.href + 'pyodide.mjs');
      const py = await loadPyodide({indexURL: base.href, packageBaseUrl: base.href,
        stdout: () => {}, stderr: () => {}});
      py.FS.mkdirTree('/cft/gi/repository');
      py.FS.mkdirTree('/cft/cairo');
      py.FS.writeFile('/cft/gi/__init__.py', '');
      py.FS.writeFile('/cft/gi/repository/__init__.py', '');
      for (const name of ['cft_preprocessing.py', 'cft_cairo_renderer.py', 'adapter.py',
        'cairo/__init__.py', 'gi/repository/Pango.py', 'gi/repository/PangoCairo.py']) {
        const response = await fetch(base.href + name, {credentials: 'same-origin'});
        if (!response.ok) throw new Error('runtime');
        py.FS.writeFile('/cft/' + name, await response.text());
      }
      await py.runPythonAsync("import sys,json;sys.path.insert(0,'/cft');from adapter import draw");
      return py;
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
  try {
    const base = new URL(data.base);
    if (!Number.isSafeInteger(id) || base.origin !== self.location.origin
        || data.payload?.schema !== 'cft-chart-data/1') throw new Error('invalid');
    const progress = phase => self.postMessage({id, type: 'progress', phase});
    const began = performance.now();
    progress('runtime');
    const py = await initialize(base);
    progress('drawing');
    let result;
    try {
      py.globals.set('_cft_payload', JSON.stringify(data.payload));
      py.globals.set('_cft_labels', JSON.stringify(data.labels));
      result = JSON.parse(await py.runPythonAsync(
        'json.dumps(draw(json.loads(_cft_payload),json.loads(_cft_labels)))'));
    } finally {
      // Keep modules, not the last genealogy/labels, between requests.
      py.globals.delete('_cft_payload');
      py.globals.delete('_cft_labels');
    }
    self.postMessage({id, type: 'result', ...result, elapsed: performance.now() - began,
      metrics: {wasmHeap: py._module.HEAP8.buffer.byteLength,
        resources: performance.getEntriesByType('resource').map(entry => ({
          name: entry.name, encoded: entry.encodedBodySize, decoded: entry.decodedBodySize,
          transfer: entry.transferSize, duration: entry.duration,
        }))}});
  } catch {
    // No Python trace, input genealogy or internal URLs are reflected into the page.
    self.postMessage({id, type: 'error'});
  }
};

// runPythonAsync must never overlap, including navigation during initialization.
self.onmessage = ({data}) => { queue = queue.then(() => render(data)); };
