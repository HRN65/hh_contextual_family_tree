// A single CSS transform moves original SVG and sibling hit overlay together.
export function attachViewport(chart, scene, width, height, labels) {
  const controller = new AbortController();
  const options = {signal: controller.signal};
  const viewer = document.getElementById('cft-viewer');
  let scale = 1;
  let x = 0;
  let y = 0;
  let fitted = true;
  let gesture;
  let suppressClick = false;
  const pointers = new Map();
  const changed = () => scene.dispatchEvent(new Event('cft:viewport'));
  const draw = () => {
    scene.style.transform = `translate(${x}px, ${y}px) scale(${scale})`;
    scene.dataset.scale = scale;
    scene.style.setProperty('--cft-scale', scale);
    scene.dataset.x = x;
    scene.dataset.y = y;
    changed();
  };
  const fit = () => {
    scale = Math.min((chart.clientWidth - 24) / width, (chart.clientHeight - 24) / height);
    scale = Math.max(0.01, scale);
    x = (chart.clientWidth - width * scale) / 2;
    y = (chart.clientHeight - height * scale) / 2;
    fitted = true;
    draw();
  };
  const zoom = (factor, px = chart.clientWidth / 2, py = chart.clientHeight / 2) => {
    const next = Math.max(0.02, Math.min(20, scale * factor));
    x = px - (px - x) * next / scale;
    y = py - (py - y) * next / scale;
    scale = next;
    fitted = false;
    draw();
  };
  const fullscreen = async () => {
    try {
      if (document.fullscreenElement === viewer) await document.exitFullscreen();
      else if (viewer.requestFullscreen) await viewer.requestFullscreen();
      else throw new Error('unavailable');
    } catch { document.getElementById('cft-status').textContent = labels.fullscreenError; }
  };
  const actions = {in: () => zoom(1.25), out: () => zoom(0.8), fit, fullscreen};
  for (const button of viewer.querySelectorAll('[data-cft-view]')) {
    button.disabled = false;
    button.addEventListener('click', () => actions[button.dataset.cftView](), options);
  }
  chart.addEventListener('wheel', event => {
    event.preventDefault();
    const box = chart.getBoundingClientRect();
    const delta = event.deltaY * (event.deltaMode === 1 ? 16 : event.deltaMode === 2 ? chart.clientHeight : 1);
    zoom(Math.exp(-Math.max(-200, Math.min(200, delta)) * 0.003), event.clientX - box.left, event.clientY - box.top);
  }, {...options, passive: false});
  chart.addEventListener('keydown', event => {
    if (event.ctrlKey || event.altKey || event.metaKey || event.target.closest('input,select,textarea,.popover')) return;
    if (['+', '=', '-', '−', '0', 'f', 'F', 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown'].includes(event.key)) {
      event.preventDefault();
      if (['+', '='].includes(event.key)) zoom(1.25);
      else if (['-', '−'].includes(event.key)) zoom(0.8);
      else if (event.key === '0') fit();
      else if (event.key.toLowerCase() === 'f') {
        if (viewer.querySelector('[data-cft-view="fullscreen"]')) fullscreen();
      }
      else {
        x += event.key === 'ArrowLeft' ? -40 : event.key === 'ArrowRight' ? 40 : 0;
        y += event.key === 'ArrowUp' ? -40 : event.key === 'ArrowDown' ? 40 : 0;
        fitted = false;
        draw();
      }
    }
  }, options);
  chart.addEventListener('focusin', event => {
    const target = event.target.closest('.cft-hit');
    // Reveal persons reached by keyboard; a pressed pointer must not move the chart underneath itself.
    if (!target || pointers.size) return;
    const box = target.getBBox();
    const reveal = (offset, start, extent, available) => {
      const lower = offset + start * scale;
      const upper = lower + extent * scale;
      if (extent * scale > available - 24) return (available - extent * scale) / 2 - start * scale;
      if (lower < 12) return offset + 12 - lower;
      if (upper > available - 12) return offset + available - 12 - upper;
      return offset;
    };
    const nextX = reveal(x, box.x, box.width, chart.clientWidth);
    const nextY = reveal(y, box.y, box.height, chart.clientHeight);
    if (nextX !== x || nextY !== y) {
      x = nextX; y = nextY; fitted = false; draw();
    }
  }, options);
  const position = event => {
    const box = chart.getBoundingClientRect();
    return {x: event.clientX - box.left, y: event.clientY - box.top};
  };
  const startGesture = () => {
    const [a, b] = [...pointers.values()];
    gesture = {x, y, scale, a, centre: b ? {x: (a.x + b.x) / 2, y: (a.y + b.y) / 2} : a,
      distance: b ? Math.hypot(a.x - b.x, a.y - b.y) : 0};
  };
  chart.addEventListener('pointerdown', event => {
    if (event.button !== 0) return;
    if (pointers.size === 0) suppressClick = false;
    pointers.set(event.pointerId, position(event));
    // Capturing a mouse now would redirect a plain click away from its person; wait for a real drag.
    if (event.pointerType === 'touch') (event.target.closest('.cft-hit') || chart).setPointerCapture(event.pointerId);
    startGesture();
  }, options);
  chart.addEventListener('pointermove', event => {
    if (!pointers.has(event.pointerId)) return;
    pointers.set(event.pointerId, position(event));
    const [a, b] = [...pointers.values()];
    const centre = b ? {x: (a.x + b.x) / 2, y: (a.y + b.y) / 2} : a;
    const factor = b && gesture.distance > 0 ? Math.hypot(a.x - b.x, a.y - b.y) / gesture.distance : 1;
    if (factor === 1 && Math.hypot(centre.x - gesture.centre.x, centre.y - gesture.centre.y) < 4) return;
    scale = Math.max(0.02, Math.min(20, gesture.scale * factor));
    x = centre.x - (gesture.centre.x - gesture.x) * scale / gesture.scale;
    y = centre.y - (gesture.centre.y - gesture.y) * scale / gesture.scale;
    fitted = false;
    if (!suppressClick) {
      if (event.pointerType !== 'touch') chart.setPointerCapture(event.pointerId);
      chart.classList.add('cft-dragging');
    }
    suppressClick = true;
    draw();
  }, options);
  const release = event => {
    if (!pointers.delete(event.pointerId)) return;
    if (pointers.size) startGesture();
    else { gesture = null; chart.classList.remove('cft-dragging'); }
  };
  // A mouse that is not captured yet may be released outside the chart.
  for (const name of ['pointerup', 'pointercancel', 'lostpointercapture']) window.addEventListener(name, release, options);
  chart.addEventListener('click', event => {
    if (suppressClick) { event.preventDefault(); event.stopImmediatePropagation(); suppressClick = false; }
  }, {...options, capture: true});
  const observer = new ResizeObserver(() => { if (fitted) fit(); else changed(); });
  observer.observe(chart);
  document.addEventListener('fullscreenchange', () => {
    const button = viewer.querySelector('[data-cft-view="fullscreen"]');
    button?.setAttribute('aria-pressed', document.fullscreenElement === viewer ? 'true' : 'false');
    requestAnimationFrame(fit);
  }, options);
  fit();
  return {fit, dispose: () => {
    controller.abort(); observer.disconnect();
    for (const button of viewer.querySelectorAll('[data-cft-view]')) button.disabled = true;
  }};
}
