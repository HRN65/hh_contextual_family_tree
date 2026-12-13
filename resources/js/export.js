import {exportDocument} from './export-document.js';

export function attachExport(plot, legend, payload, config) {
  const controller = new AbortController();
  const toggle = document.getElementById('cft-export-toggle');
  const status = document.getElementById('cft-export-status');
  const checkbox = document.getElementById('cft-export-legend');
  const urls = new Set();
  const frames = new Set();
  let active = true;
  let busy = false;
  const url = blob => { const result = URL.createObjectURL(blob); urls.add(result); return result; };
  const revoke = value => { URL.revokeObjectURL(value); urls.delete(value); };
  const save = (blob, name) => {
    if (!active) return;
    const anchor = document.createElement('a');
    anchor.href = url(blob); anchor.download = name;
    document.body.append(anchor); anchor.click(); anchor.remove();
    setTimeout(() => revoke(anchor.href), 1000);
  };
  const png = async (result, factor) => {
    const width = Math.ceil(result.width * factor), height = Math.ceil(result.height * factor);
    if (![1, 2, 4].includes(factor) || width * height > 40000000 || Math.max(width, height) > 16384) {
      throw new Error('size');
    }
    const image = new Image();
    const source = url(new Blob([new XMLSerializer().serializeToString(result.svg)], {type: 'image/svg+xml;charset=utf-8'}));
    try {
      await new Promise((resolve, reject) => { image.onload = resolve; image.onerror = reject; image.src = source; });
      if (!active) return;
      const canvas = document.createElement('canvas');
      canvas.width = width; canvas.height = height;
      const context = canvas.getContext('2d');
      if (!context) throw new Error('canvas');
      context.drawImage(image, 0, 0, width, height);
      const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/png'));
      canvas.width = canvas.height = 0;
      if (!blob) throw new Error('png');
      save(blob, result.name + '.png');
    } finally { revoke(source); }
  };
  const print = result => {
    const frame = document.createElement('iframe');
    frame.className = 'cft-print-frame'; frame.title = config.tools.title;
    frame.setAttribute('aria-hidden', 'true'); frame.tabIndex = -1;
    frames.add(frame);
    const remove = () => { frame.remove(); frames.delete(frame); };
    frame.addEventListener('load', () => {
      if (!active) { remove(); return; }
      frame.contentDocument.title = result.name;
      frame.contentDocument.body.append(frame.contentDocument.importNode(result.svg, true));
      frame.contentWindow.addEventListener('afterprint', remove, {once: true});
      frame.contentWindow.focus();
      frame.contentWindow.print();
    }, {once: true});
    // Static HTML only. Genealogy is imported above as a constructed SVG DOM.
    frame.srcdoc = '<!doctype html><html><head><title></title><style>'
      + '@page{size:A4 landscape;margin:10mm}html,body{margin:0;padding:0;width:100%;height:100%}'
      + 'svg{display:block;width:100%;height:100%;break-inside:avoid}'
      + '</style></head><body></body></html>';
    document.body.append(frame);
    setTimeout(remove, 60000);
  };
  const buttons = [...document.querySelectorAll('[data-cft-export]')];
  for (const button of buttons) {
    button.addEventListener('click', async () => {
      if (busy) return;
      busy = true;
      status.textContent = config.tools.exporting;
      for (const item of buttons) item.disabled = true;
      try {
        const result = exportDocument(plot, legend, payload, config, checkbox.checked);
        if (button.dataset.cftExport === 'svg') save(new Blob([new XMLSerializer().serializeToString(result.svg)],
          {type: 'image/svg+xml;charset=utf-8'}), result.name + '.svg');
        else if (button.dataset.cftExport === 'png') await png(result, Number(button.dataset.scale));
        else print(result);
        if (active) status.textContent = '';
      } catch { if (active) status.textContent = config.tools.exportError; }
      finally { busy = false; if (active) for (const item of buttons) item.disabled = false; }
    }, {signal: controller.signal});
  }
  toggle.disabled = false;
  return {dispose: () => {
    active = false; controller.abort(); toggle.disabled = true;
    window.bootstrap.Dropdown.getInstance(toggle)?.hide();
    status.textContent = '';
    for (const value of urls) URL.revokeObjectURL(value);
    for (const frame of frames) frame.remove();
    urls.clear(); frames.clear();
  }};
}
