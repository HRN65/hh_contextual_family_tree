// Appended to the exact product module worker for isolated contract tests only.
/* global initialize, queue, render */
let contractReady = false;
self.onmessage = ({data}) => {
  queue = queue.then(async () => {
    try {
      const py = await initialize(new URL(data.base), () => {});
      if (!contractReady) {
        const source = await fetch('/contract-python.py');
        if (!source.ok) throw Error('test harness');
        await py.runPythonAsync(await source.text());
        contractReady = true;
      }
      if (data.probe) {
        py.globals.set('_contract_probe', data.probe);
        try {
          const result = JSON.parse(await py.runPythonAsync('contract_probe(_contract_probe)'));
          self.postMessage({id: data.id, type: 'result', ...result});
        } finally { py.globals.delete('_contract_probe'); }
      } else {
        py.globals.set('_contract_raw_options', JSON.stringify(data.options || {}));
        try {
          await py.runPythonAsync('contract_options(json.loads(_contract_raw_options))');
          await render(data);
        } finally { py.globals.delete('_contract_raw_options'); }
      }
    } catch (error) {
      self.postMessage({id: data.id, type: 'contract-error', message: error?.cftDiagnostic || String(error)});
    }
  });
};

self.contractGlobalsClean = async () => {
  const py = await initialize(new URL(location.origin + '/runtime/'), () => {});
  return py.runPythonAsync("'_cft_payload' not in globals() and '_cft_labels' not in globals()");
};
