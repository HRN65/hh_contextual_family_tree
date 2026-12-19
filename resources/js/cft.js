import './chart-page.js';
import './settings.js';
import {validateSvg} from './svg-validation.js';
import {mountViewer} from './viewer.js';
import {attachNavigation} from './navigation.js';
import {localUrl} from './person-popover.js';
import {runtimePhases, logRuntimeFailure, workerFailure} from './runtime-errors.js';
import {attachAnnotations} from './annotations.js';

const element = document.getElementById('cft-config');
if (element) {
  let config = JSON.parse(element.textContent);
  const compact = config.compact === true;
  if (compact) {
    // The core loads tab HTML via a separate AJAX request. Read a selected family
    // from the actual person-page URL, then let ChartData revalidate that choice.
    const family = new URL(location.href).searchParams.get('cft_family');
    if (family !== null) {
      const url = new URL(config.dataUrl, location.href);
      url.searchParams.set('family', family);
      config.dataUrl = url.href;
    }
  }
  const status = document.getElementById('cft-status');
  const controls = document.getElementById('cft-load-controls');
  const cancel = document.getElementById('cft-cancel');
  const retry = document.getElementById('cft-retry');
  let serial = 0;
  let worker;
  let workerBase;
  let runtimePhase = 'worker';
  let abort;
  let timer;
  let viewer;
  let lastPayload;
  const annotations = compact ? null : attachAnnotations(() => start(true));
  let focus = false;
  const stop = () => {
    worker?.terminate(); worker = null; workerBase = null;
    abort?.abort(); clearTimeout(timer);
  };
  const clear = () => {
    abort?.abort(); clearTimeout(timer);
    if (worker) worker.onmessage = null;
    viewer?.dispose(); viewer = null;
    document.getElementById('cft-chart').replaceChildren();
    for (const button of document.querySelectorAll('[data-cft-view]')) button.disabled = true;
  };
  const report = (code, phase) => {
    status.textContent = config.messages[code] || config.interaction?.[code] || config.messages.runtimeError;
    if (runtimePhases.has(phase)) status.append(document.createTextNode(` [${phase}]`));
    status.dataset.state = code;
    retry.hidden = !['cancelled', 'network', 'timeout', 'runtimeError', 'invalid'].includes(code);
    cancel.hidden = ['ready', 'unavailable', 'noRoot'].includes(code) || !retry.hidden;
    controls.hidden = cancel.hidden && retry.hidden;
    if (!['data', 'runtime', 'drawing'].includes(code)) document.getElementById('cft-loading')?.classList.add('d-none');
  };
  const navigation = compact ? {
    navigate: value => { const url = localUrl(value); if (url) location.assign(url); },
    cancel: () => {},
  } : attachNavigation(() => config,
    () => { ++serial; clear(); controls.hidden = false; report('data'); },
    next => { config = next; focus = true; start(); },
    () => { document.getElementById('cft-loading')?.classList.add('d-none'); report('network'); });
  const start = async (reuseData = false) => {
    const cached = reuseData ? lastPayload : null;
    lastPayload = null;
    const id = ++serial;
    clear();
    document.getElementById('cft-viewer').hidden = !config.hasRoot;
    document.getElementById('cft-chart').hidden = !config.rendererReady;
    document.getElementById('cft-instructions').hidden = !config.rendererReady;
    if (!config.hasRoot) { report('noRoot'); return; }
    report(config.rendererReady ? 'data' : 'unavailable');
    if (!config.rendererReady) return;
    controls.hidden = false;
    abort = new AbortController();
    let failure = 'network';
    timer = setTimeout(() => {
      if (serial !== id) return;
      const error = failure === 'runtimeError'
        ? logRuntimeFailure({phase: runtimePhase, name: 'TimeoutError', detail: 'Runtime startup timed out'}) : null;
      ++serial; stop(); report('timeout', error?.phase);
    }, 30000);
    const failed = value => {
      const error = logRuntimeFailure(value);
      ++serial; stop(); report('runtimeError', error.phase);
    };
    try {
      const url = new URL(config.dataUrl, location.href);
      const base = new URL(config.runtimeBase, location.href);
      if (url.origin !== location.origin || base.origin !== location.origin) throw new Error('invalid');
      let payload = cached;
      if (!payload) {
        const response = await fetch(url, {signal: abort.signal, credentials: 'same-origin', cache: 'no-store'});
        if (!response.ok) throw new Error('network');
        payload = await response.json();
      }
      if (id !== serial) return;
      if (payload.schema !== 'cft-chart-data/1' || payload.people_map?.schema !== 'cft-people-map/1'
          || !payload.people_map.people || !payload.request?.family) throw new Error('invalid');
      if (compact) {
        const link = document.querySelector('[data-cft-full-chart]');
        if (link) {
          const url = new URL(link.href);
          url.searchParams.set('family', payload.request.family);
          link.href = url.href;
        }
      }
      lastPayload = payload;
      report('runtime');
      failure = 'runtimeError';
      // A new runtime version/base requires a new worker; normal navigation does not.
      if (worker && workerBase !== base.href) { worker.terminate(); worker = null; }
      if (!worker) {
        runtimePhase = 'worker';
        worker = new Worker(base.href + 'cft-worker.js', {type: 'module'});
        workerBase = base.href;
        const current = worker;
        worker.onerror = event => {
          event.preventDefault();
          if (worker === current) failed(workerFailure(event, runtimePhase));
        };
      }
      worker.onmessage = ({data}) => {
        if (id !== serial || data.id !== id) return;
        if (data.type === 'progress') {
          if (runtimePhases.has(data.stage)) runtimePhase = data.stage;
          report(data.phase); return;
        }
        if (data.type === 'error') { failed(data); return; }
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
          report('ready');
          for (const warning of new Set(payload.people_map.warnings || [])) {
            const line = document.createElement('span');
            line.className = 'd-block';
            line.textContent = warning;
            status.append(line);
          }
        } catch { stop(); report('invalid'); }
      };
      worker.postMessage({id, base: base.href, labels: config.labels, payload: {
        schema: payload.schema, people_map: payload.people_map, renderer: {...payload.renderer,
          options: {...payload.renderer.options, ...annotations?.options()}},
        tree_name: config.treeName,
      }});
    } catch (error) {
      if (id === serial) {
        if (failure === 'runtimeError') {
          failed({phase: runtimePhase, name: error.name, detail: error.message});
        } else { stop(); report(error.message === 'invalid' ? 'invalid' : failure); }
      }
    }
  };
  cancel.addEventListener('click', () => { ++serial; navigation.cancel(); stop(); clear(); report('cancelled'); });
  retry.addEventListener('click', () => compact ? start() : navigation.navigate(location.href, {push: false}));
  addEventListener('pagehide', () => { ++serial; lastPayload = null; stop(); clear(); navigation.cancel(); });
  addEventListener('pageshow', event => {
    if (event.persisted) {
      if (compact) { start(); return; }
      document.getElementById('cft-options').replaceChildren();
      navigation.navigate(location.href, {push: false});
    }
  });
  start();
}
