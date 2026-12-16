import {logRuntimeFailure, runtimePhases, workerFailure} from './runtime-errors.js';

const configElement = document.getElementById('cft-runtime-check-config');
if (configElement) {
  const config = JSON.parse(configElement.textContent);
  const button = document.getElementById('cft-runtime-check');
  const status = document.getElementById('cft-runtime-check-status');
  const rows = document.getElementById('cft-runtime-check-rows');
  let active;
  const check = async () => {
    button.disabled = true;
    rows.replaceChildren();
    status.textContent = config.messages.running;
    const abort = new AbortController();
    let worker;
    let phase = 'worker';
    let ended = false;
    let settle;
    const complete = error => {
      if (ended) return;
      ended = true;
      if (error) {
        const detail = logRuntimeFailure(error);
        status.textContent = `${config.messages.failed} [${detail.phase}]`;
      } else status.textContent = config.messages.ready;
      abort.abort(); worker?.terminate();
      button.disabled = false;
      settle?.();
    };
    active = () => complete({phase, name: 'AbortError', detail: 'Runtime check cancelled'});
    const timeout = setTimeout(() => complete({phase, name: 'TimeoutError', detail: 'Runtime check timed out'}), 30000);
    try {
      const base = new URL(config.base, location.href);
      if (base.origin !== location.origin) throw new Error('Invalid runtime origin');
      for (const name of ['cft-worker.js', 'pyodide.mjs', 'pyodide.asm.wasm', 'python_stdlib.zip']) {
        const values = [name, '', '', '', ''];
        try {
          const response = await fetch(base.href + name, {credentials: 'same-origin', cache: 'no-store', signal: abort.signal});
          values[1] = String(response.status);
          values[2] = response.headers.get('Content-Type') || '—';
          const encoding = response.headers.get('Content-Encoding');
          values[3] = encoding === null ? '—' : encoding || '""';
          values[4] = String((await response.arrayBuffer()).byteLength);
        } catch (error) {
          if (ended) return;
          values[4] = error.name || 'Error';
        }
        const row = document.createElement('tr');
        for (const value of values) {
          const cell = document.createElement('td'); cell.textContent = value; row.append(cell);
        }
        rows.append(row);
        if (ended) return;
      }
      await new Promise(resolve => {
        settle = resolve;
        worker = new Worker(base.href + 'cft-worker.js', {type: 'module'});
        worker.onerror = event => { event.preventDefault(); complete(workerFailure(event, phase)); };
        worker.onmessage = ({data}) => {
          if (ended || data.id !== 1) return;
          if (data.type === 'progress' && runtimePhases.has(data.stage)) {
            phase = data.stage; status.textContent = `${config.messages.running} [${phase}]`;
          }
          if (data.type === 'error') complete(data);
          if (data.type === 'ready') complete();
        };
        // Explicit initialization command: no people, family, labels or arbitrary Python.
        worker.postMessage({id: 1, type: 'check', base: base.href});
      });
    } catch (error) { complete({phase, name: error.name, detail: error.message}); }
    finally { clearTimeout(timeout); active = null; }
  };
  button.addEventListener('click', check);
  addEventListener('pagehide', () => active?.(), {once: true});
}
