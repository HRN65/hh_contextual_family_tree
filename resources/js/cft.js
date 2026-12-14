import './chart-page.js';
import './settings.js';
import {loadDiagnostics} from './load-diagnostics.js';
import {validateSvg} from './svg-validation.js';
import {mountViewer} from './viewer.js';
import {attachNavigation} from './navigation.js';
import {localUrl} from './person-popover.js';

const element = document.getElementById('cft-config');
if (element) {
  let config = JSON.parse(element.textContent);
  const compact = config.compact === true;
  const status = document.getElementById('cft-status');
  const controls = document.getElementById('cft-load-controls');
  const cancel = document.getElementById('cft-cancel');
  const retry = document.getElementById('cft-retry');
  let serial = 0;
  let worker;
  let workerBase;
  let abort;
  let timer;
  let viewer;
  const diagnostics = loadDiagnostics(status, () => config);
  let focus = false;
  const stop = () => {
    worker?.terminate(); worker = null; workerBase = null;
    abort?.abort(); clearTimeout(timer); diagnostics.freeze();
  };
  const clear = () => {
    abort?.abort(); clearTimeout(timer); diagnostics.freeze();
    if (worker) worker.onmessage = null;
    viewer?.dispose(); viewer = null;
    document.getElementById('cft-chart').replaceChildren();
    for (const button of document.querySelectorAll('[data-cft-view]')) button.disabled = true;
  };
  const report = code => {
    status.textContent = config.messages[code] || config.interaction?.[code] || config.messages.runtimeError;
    status.dataset.state = code;
    diagnostics.report(code);
    retry.hidden = !['cancelled', 'network', 'timeout', 'runtimeError', 'invalid'].includes(code);
    cancel.hidden = ['ready', 'unavailable', 'noRoot'].includes(code) || !retry.hidden;
    controls.hidden = cancel.hidden && retry.hidden;
    if (!['data', 'runtime', 'drawing'].includes(code)) document.getElementById('cft-loading')?.classList.add('d-none');
  };
  const navigation = compact ? {
    navigate: value => { const url = localUrl(value); if (url) location.assign(url); },
    cancel: () => {},
  } : attachNavigation(() => config,
    () => { ++serial; clear(); diagnostics.start('page'); controls.hidden = false; report('data'); },
    next => { config = next; focus = true; start(); },
    () => { document.getElementById('cft-loading')?.classList.add('d-none'); report('network'); });
  const start = async () => {
    const id = ++serial;
    clear();
    document.getElementById('cft-viewer').hidden = !config.hasRoot;
    document.getElementById('cft-chart').hidden = !config.rendererReady;
    document.getElementById('cft-instructions').hidden = !config.rendererReady;
    diagnostics.start();
    if (!config.hasRoot) { report('noRoot'); return; }
    report(config.rendererReady ? 'data' : 'unavailable');
    if (!config.rendererReady) return;
    controls.hidden = false;
    abort = new AbortController();
    timer = setTimeout(() => { if (serial === id) { ++serial; stop(); report('timeout'); } }, 30000);
    let failure = 'network';
    try {
      const url = new URL(config.dataUrl, location.href);
      const base = new URL(config.runtimeBase, location.href);
      if (url.origin !== location.origin || base.origin !== location.origin) throw new Error('invalid');
      const response = await fetch(url, {signal: abort.signal, credentials: 'same-origin', cache: 'no-store'});
      if (id !== serial) return;
      diagnostics.response(response);
      if (!response.ok) throw new Error('network');
      const text = await response.text();
      if (id !== serial) return;
      const payload = JSON.parse(text);
      diagnostics.payload(payload, new TextEncoder().encode(text).length);
      if (payload.schema !== 'cft-chart-data/1' || payload.people_map?.schema !== 'cft-people-map/1'
          || !payload.people_map.people || !payload.request?.family) throw new Error('invalid');
      report('runtime');
      failure = 'runtimeError';
      diagnostics.worker(Boolean(worker && workerBase === base.href));
      // A new runtime version/base requires a new worker; normal navigation does not.
      if (worker && workerBase !== base.href) { worker.terminate(); worker = null; }
      if (!worker) {
        worker = new Worker(base.href + 'cft-worker.js', {type: 'module'});
        workerBase = base.href;
        const current = worker;
        worker.onerror = event => {
          event.preventDefault();
          if (worker === current) { ++serial; stop(); report('runtimeError'); }
        };
      }
      worker.onmessage = ({data}) => {
        if (id !== serial || data.id !== id) return;
        if (data.type === 'progress') { report(data.phase); return; }
        if (data.type === 'error') { stop(); report('runtimeError'); return; }
        if (data.type !== 'result') return;
        try {
          const result = validateSvg(data, new Set(Object.keys(payload.people_map.people)));
          const legend = validateSvg({svg: data.legend_svg, regions: []}, new Set());
          viewer = mountViewer(result.svg, result.regions, payload, config, navigation.navigate, focus, legend.svg);
          focus = false;
          document.getElementById('cft-chart').dispatchEvent(new CustomEvent('cft:rendered', {
            detail: {regions: result.regions, payload, elapsed: data.elapsed, metrics: data.metrics},
          }));
          clearTimeout(timer);
          diagnostics.freeze();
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
  cancel.addEventListener('click', () => { ++serial; navigation.cancel(); stop(); clear(); report('cancelled'); });
  retry.addEventListener('click', () => compact ? start() : navigation.navigate(location.href, {push: false}));
  addEventListener('pagehide', () => { ++serial; stop(); clear(); navigation.cancel(); });
  addEventListener('pageshow', event => {
    if (event.persisted) {
      if (compact) { start(); return; }
      document.getElementById('cft-options').replaceChildren();
      navigation.navigate(location.href, {push: false});
    }
  });
  start();
}
