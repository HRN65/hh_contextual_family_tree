import './chart-page.js';
import {validateSvg} from './svg-validation.js';

const element = document.getElementById('cft-config');
if (element) {
  const config = JSON.parse(element.textContent);
  const status = document.getElementById('cft-status');
  const controls = document.getElementById('cft-load-controls');
  const cancel = document.getElementById('cft-cancel');
  const retry = document.getElementById('cft-retry');
  let serial = 0;
  let worker;
  let abort;
  let timer;
  const stop = () => { worker?.terminate(); abort?.abort(); clearTimeout(timer); };
  const report = code => {
    status.textContent = config.messages[code] || config.messages.runtimeError;
    status.dataset.state = code;
    retry.hidden = !['cancelled', 'network', 'timeout', 'runtimeError', 'invalid'].includes(code);
    cancel.hidden = ['ready', 'unavailable'].includes(code) || !retry.hidden;
  };
  const start = async () => {
    const id = ++serial;
    stop();
    report(config.rendererReady ? 'data' : 'unavailable');
    if (!config.rendererReady) return;
    controls.hidden = false;
    document.getElementById('cft-chart').replaceChildren();
    abort = new AbortController();
    timer = setTimeout(() => { if (serial === id) { ++serial; stop(); report('timeout'); } }, 30000);
    let failure = 'network';
    try {
      const url = new URL(config.dataUrl, location.href);
      const base = new URL(config.runtimeBase, location.href);
      if (url.origin !== location.origin || base.origin !== location.origin) throw new Error('invalid');
      const response = await fetch(url, {signal: abort.signal, credentials: 'same-origin', cache: 'no-store'});
      if (!response.ok) throw new Error('network');
      const payload = await response.json();
      if (id !== serial) return;
      if (payload.schema !== 'cft-chart-data/1' || payload.people_map?.schema !== 'cft-people-map/1'
          || !payload.people_map.people || !payload.request?.family) throw new Error('invalid');
      report('runtime');
      failure = 'runtimeError';
      worker = new Worker(base.href + 'cft-worker.js');
      worker.onerror = event => { event.preventDefault(); if (id === serial) { stop(); report('runtimeError'); } };
      worker.onmessage = ({data}) => {
        if (id !== serial || data.id !== id) return;
        if (data.type === 'progress') { report(data.phase); return; }
        if (data.type === 'error') { stop(); report('runtimeError'); return; }
        if (data.type !== 'result') return;
        try {
          const result = validateSvg(data, new Set(Object.keys(payload.people_map.people)));
          document.getElementById('cft-chart').replaceChildren(result.svg);
          // #38/#15 attach interaction/viewport behavior to this checked result.
          document.getElementById('cft-chart').dispatchEvent(new CustomEvent('cft:rendered', {
            detail: {regions: result.regions, payload, elapsed: data.elapsed, metrics: data.metrics},
          }));
          clearTimeout(timer);
          worker.terminate();
          report('ready');
        } catch { stop(); report('invalid'); }
      };
      worker.postMessage({id, base: base.href, labels: config.labels, payload: {
        schema: payload.schema, people_map: payload.people_map, renderer: payload.renderer,
        tree_name: config.treeName,
      }});
    } catch (error) {
      if (id === serial) { stop(); report(error.message === 'invalid' ? 'invalid' : failure); }
    }
  };
  cancel.addEventListener('click', () => { ++serial; stop(); report('cancelled'); });
  retry.addEventListener('click', start);
  addEventListener('pagehide', () => { ++serial; stop(); });
  start();
}
