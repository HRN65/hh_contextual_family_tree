import {localUrl} from './person-popover.js';

// Fetch the server's canonical page/options on navigation, then its separately checked data.
// History stores only URLs; back/forward always rechecks permissions, never a genealogy snapshot.
export function attachNavigation(getConfig, begin, load, failed) {
  const controller = new AbortController();
  let pending;
  let deadline;
  let serial = 0;
  const navigate = async (value, {push = true, body} = {}) => {
    const url = localUrl(value);
    if (!url) return;
    const id = ++serial;
    pending?.abort();
    clearTimeout(deadline);
    pending = new AbortController();
    const request = pending;
    const timeout = setTimeout(() => { if (id === serial) { ++serial; request.abort(); failed(); } }, 30000);
    deadline = timeout;
    begin();
    try {
      const response = await fetch(url, {method: body ? 'POST' : 'GET', body,
        signal: request.signal, credentials: 'same-origin', cache: 'no-store',
        headers: {Accept: 'text/html'}});
      if (!response.ok || !localUrl(response.url)) throw new Error('network');
      const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
      if (id !== serial) return;
      clearTimeout(timeout);
      const config = JSON.parse(doc.getElementById('cft-config')?.textContent || 'null');
      const options = doc.getElementById('cft-options');
      if (!config || !options || !localUrl(config.dataUrl)) throw new Error('invalid');
      // Dispose TomSelect before replacing its DOM and listeners.
      for (const select of document.querySelectorAll('#cft-options select')) select.tomselect?.destroy();
      document.getElementById('cft-options').replaceWith(document.importNode(options, true));
      for (const select of document.querySelectorAll('#cft-options .tom-select')) {
        window.webtrees?.initializeTomSelect(select);
      }
      document.title = doc.title;
      document.getElementById('cft-loading')?.classList.add('d-none');
      document.getElementById('cft-config').textContent = JSON.stringify(config);
      if (push && response.url !== location.href) history.pushState(null, '', response.url);
      load(config);
    } catch (error) {
      clearTimeout(timeout);
      if (id === serial && error.name !== 'AbortError') failed();
    }
  };
  document.addEventListener('submit', event => {
    const form = event.target.closest('[data-cft-options]');
    if (!form || !getConfig().rendererReady) return;
    event.preventDefault();
    navigate(form.action, {body: new FormData(form)});
  }, {signal: controller.signal});
  addEventListener('popstate', () => {
    if (getConfig().rendererReady) navigate(location.href, {push: false});
  }, {signal: controller.signal});
  const cancel = () => { ++serial; pending?.abort(); clearTimeout(deadline); };
  return {navigate, cancel, dispose: () => { cancel(); controller.abort(); }};
}
